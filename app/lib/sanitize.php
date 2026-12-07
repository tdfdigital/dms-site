<?php
declare(strict_types=1);

/**
 * Limpa o HTML das matérias: mantém só tags de texto seguras,
 * remove scripts, estilos, eventos (onclick...) e links de spam.
 */
function clean_html(string $html): string
{
    $html = trim($html);
    if ($html === '') return '';

    $allowed = [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'h2' => [], 'h3' => [], 'h4' => [], 'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [],
        'a' => ['href', 'title', 'target'], 'img' => ['src', 'alt', 'width', 'height'],
        'figure' => [], 'figcaption' => [], 'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'td' => ['colspan', 'rowspan'], 'th' => ['colspan', 'rowspan'],
        'iframe' => ['src', 'width', 'height', 'allowfullscreen', 'title'], 'hr' => [], 'sub' => [], 'sup' => [],
    ];
    $dropWithContent = ['script', 'style', 'noscript', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'math', 'template', 'link', 'meta'];

    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
    libxml_clear_errors();
    $root = $doc->getElementById('__root');
    if (!$root) return '';

    $walk = function (DOMNode $node) use (&$walk, $allowed, $dropWithContent, $doc) {
        for ($child = $node->firstChild; $child; $child = $next) {
            $next = $child->nextSibling;
            if ($child instanceof DOMComment) { $node->removeChild($child); continue; }
            if (!$child instanceof DOMElement) continue;
            $tag = strtolower($child->nodeName);

            if (in_array($tag, $dropWithContent, true)) { $node->removeChild($child); continue; }

            // <div> do editor vira parágrafo quando só tem texto dentro
            if ($tag === 'div' && !$child->getElementsByTagName('p')->length && !$child->getElementsByTagName('div')->length
                && !$child->getElementsByTagName('figure')->length && !$child->getElementsByTagName('ul')->length && !$child->getElementsByTagName('blockquote')->length) {
                $p = $doc->createElement('p');
                while ($child->firstChild) $p->appendChild($child->firstChild);
                $node->replaceChild($p, $child);
                $child = $p; $tag = 'p';
            }

            if (!isset($allowed[$tag])) {
                // desembrulha (div, span, section...) mantendo o conteúdo
                $walk($child);
                while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
                $node->removeChild($child);
                continue;
            }

            // atributos
            foreach (iterator_to_array($child->attributes) as $attr) {
                if (!in_array(strtolower($attr->name), $allowed[$tag], true)) $child->removeAttribute($attr->name);
            }

            if ($tag === 'a') {
                $href = trim($child->getAttribute('href'));
                if ($href === '' || !safe_url($href) || is_spam_url($href)) {
                    while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
                    $node->removeChild($child);
                    continue;
                }
                if (preg_match('~^https?://~i', $href) && !is_own_url($href)) {
                    $child->setAttribute('target', '_blank');
                    $child->setAttribute('rel', 'noopener nofollow');
                } else {
                    $child->removeAttribute('target');
                }
            }
            if ($tag === 'img') {
                $src = trim($child->getAttribute('src'));
                if ($src === '' || !safe_url($src)) { $node->removeChild($child); continue; }
                $child->setAttribute('loading', 'lazy');
            }
            if ($tag === 'iframe') {
                $src = trim($child->getAttribute('src'));
                if (!preg_match('~^https://(www\.)?(youtube\.com|youtube-nocookie\.com|player\.vimeo\.com|www\.instagram\.com|www\.facebook\.com|open\.spotify\.com|www\.google\.com/maps)/~i', $src)) {
                    $node->removeChild($child); continue;
                }
                $child->setAttribute('loading', 'lazy');
                $child->setAttribute('allowfullscreen', '');
            }
            $walk($child);
        }
    };
    $walk($root);

    $out = '';
    foreach ($root->childNodes as $n) $out .= $doc->saveHTML($n);
    // remove parágrafos vazios
    $out = preg_replace('~<p>(\s|&nbsp;|\xc2\xa0|<br\s*/?>)*</p>~iu', '', $out) ?? $out;
    return trim($out);
}

function safe_url(string $url): bool
{
    $u = strtolower(preg_replace('/[\x00-\x20]+/', '', $url) ?? '');
    if (str_starts_with($u, 'javascript:') || str_starts_with($u, 'data:') || str_starts_with($u, 'vbscript:')) return false;
    return (bool)preg_match('~^(https?://|/|#|mailto:|tel:)~', $u) || !preg_match('~^[a-z][a-z0-9+.-]*:~', $u);
}

function is_spam_url(string $url): bool
{
    $host = strtolower((string)parse_url($url, PHP_URL_HOST));
    if ($host === '') return false;
    return (bool)preg_match('/casino|kasino|casin|bet[0-9a-z-]*\.|slot|poker|viagra|cialis|loan|porn|xxx|escort|testmordahead/', $host);
}

function is_own_url(string $url): bool
{
    $host = strtolower((string)parse_url($url, PHP_URL_HOST));
    $own = strtolower((string)parse_url((string)cfg('site_url', ''), PHP_URL_HOST));
    $old = strtolower((string)parse_url((string)'https://dmscalibracao.com.br', PHP_URL_HOST));
    return $host !== '' && ($host === $own || $host === $old || $host === 'www.' . $own);
}
