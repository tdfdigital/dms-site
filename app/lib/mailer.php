<?php
declare(strict_types=1);

/**
 * Envio de e-mail por SMTP (ex.: a conta de e-mail do domínio na Hostinger).
 * Configurado no painel em Configurações → E-mail de envio.
 * Sem SMTP configurado, tenta a função mail() do servidor.
 */
function send_mail(string $to, string $subject, string $text, ?string $replyTo = null): bool
{
    $host = trim((string)setting('smtp_host', ''));
    $user = trim((string)setting('smtp_user', ''));
    $fromName = (string)setting('site_name', 'Site');
    $subj = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    if ($host === '' || $user === '') {
        if (!function_exists('mail')) return false;
        $h = parse_url((string)cfg('site_url'), PHP_URL_HOST) ?: 'localhost';
        return @mail($to, $subj, $text, "From: site@$h\r\nContent-Type: text/plain; charset=UTF-8\r\n" . ($replyTo ? "Reply-To: $replyTo\r\n" : ''));
    }
    $port = (int)setting('smtp_port', '587');
    $ports = array_values(array_unique([$port, $port === 465 ? 587 : 465]));
    foreach ($ports as $i => $p) {
        try {
            smtp_send($host, $p, $user, (string)setting('smtp_pass', ''), $user, $fromName, $to, $subj, $text, $replyTo);
            if ($i > 0) log_line('mail.log', "enviado pela porta $p (a porta $port falhou)");
            return true;
        } catch (Throwable $e) {
            log_line('mail.log', "falha para $to (porta $p): " . $e->getMessage());
            // usuário/senha recusados: não adianta tentar outra porta
            if (str_contains($e->getMessage(), '→ 535') || str_contains($e->getMessage(), '→ 5')) return false;
        }
    }
    return false;
}

function smtp_send(string $host, int $port, string $user, string $pass, string $from, string $fromName, string $to, string $subj, string $text, ?string $replyTo): void
{
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
    $remote = ($port === 465 ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    while (openssl_error_string() !== false) { /* limpa erros antigos */ }
    $s = @stream_socket_client($remote, $errno, $errstr, 20, STREAM_CLIENT_CONNECT, $ctx);
    if (!$s) {
        $ssl = [];
        while (($m = openssl_error_string()) !== false) $ssl[] = $m;
        $last = error_get_last()['message'] ?? '';
        throw new RuntimeException(trim("conexão com $remote: [$errno] $errstr " . implode(' | ', $ssl) . ' ' . $last));
    }
    stream_set_timeout($s, 20);
    $read = function () use ($s): string {
        $out = '';
        while (($line = fgets($s, 1024)) !== false) { $out .= $line; if (strlen($line) < 4 || $line[3] === ' ') break; }
        return $out;
    };
    // $rotulo: o que aparece no log em caso de erro (nunca o comando com usuário/senha)
    $cmd = function (string $c, array $ok, ?string $rotulo = null) use ($s, $read): string {
        fwrite($s, $c . "\r\n");
        $r = $read();
        if (!in_array((int)substr($r, 0, 3), $ok, true)) {
            $mostra = $rotulo ?? (str_starts_with($c, 'From:') ? 'DATA (mensagem)' : $c);
            throw new RuntimeException($mostra . ' → ' . trim($r));
        }
        return $r;
    };
    $read();
    $me = parse_url((string)cfg('site_url'), PHP_URL_HOST) ?: 'localhost';
    $cmd("EHLO $me", [250]);
    if ($port !== 465) {
        $cmd('STARTTLS', [220]);
        if (!stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('TLS falhou');
        $cmd("EHLO $me", [250]);
    }
    $cmd('AUTH LOGIN', [334]);
    $cmd(base64_encode($user), [334], 'usuário (e-mail)');
    $cmd(base64_encode($pass), [235], 'senha');
    $cmd("MAIL FROM:<$from>", [250]);
    $cmd("RCPT TO:<$to>", [250, 251]);
    $cmd('DATA', [354]);
    $headers = 'From: =?UTF-8?B?' . base64_encode($fromName) . "?= <$from>\r\nTo: <$to>\r\nSubject: $subj\r\n"
        . ($replyTo ? "Reply-To: <$replyTo>\r\n" : '') . 'Date: ' . date('r') . "\r\nMessage-ID: <" . bin2hex(random_bytes(8)) . "@$me>\r\n"
        . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n";
    $body = chunk_split(base64_encode($text));
    $cmd($headers . "\r\n" . $body . "\r\n.", [250]);
    @fwrite($s, "QUIT\r\n");
    fclose($s);
}
