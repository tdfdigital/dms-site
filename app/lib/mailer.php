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
    try {
        smtp_send($host, (int)setting('smtp_port', '587'), $user, (string)setting('smtp_pass', ''), $user, $fromName, $to, $subj, $text, $replyTo);
        return true;
    } catch (Throwable $e) {
        log_line('mail.log', 'falha para ' . $to . ': ' . $e->getMessage());
        return false;
    }
}

function smtp_send(string $host, int $port, string $user, string $pass, string $from, string $fromName, string $to, string $subj, string $text, ?string $replyTo): void
{
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
    $remote = ($port === 465 ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $s = @stream_socket_client($remote, $errno, $errstr, 20, STREAM_CLIENT_CONNECT, $ctx);
    if (!$s) throw new RuntimeException("conexão: $errstr");
    stream_set_timeout($s, 20);
    $read = function () use ($s): string {
        $out = '';
        while (($line = fgets($s, 1024)) !== false) { $out .= $line; if (strlen($line) < 4 || $line[3] === ' ') break; }
        return $out;
    };
    $cmd = function (string $c, array $ok) use ($s, $read): string {
        fwrite($s, $c . "\r\n");
        $r = $read();
        if (!in_array((int)substr($r, 0, 3), $ok, true)) throw new RuntimeException(trim(preg_replace('/AUTH.*/', 'AUTH ...', $c) ?? '') . ' → ' . trim($r));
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
    $cmd(base64_encode($user), [334]);
    $cmd(base64_encode($pass), [235]);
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
