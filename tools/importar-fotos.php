<?php
/*
 * Traz as fotos do site antigo para o site novo (só as que ainda estão vazias).
 * Cada foto é baixada, conferida e regravada do zero (save_image_bytes), então
 * nenhum código escondido em imagem passa para o site novo.
 *   sudo -u dms php /var/www/dms/tools/importar-fotos.php https://dmscalibracao.com.br
 */
if (PHP_SAPI !== 'cli') exit("Use pelo terminal.\n");
require dirname(__DIR__) . '/app/bootstrap.php';
$base = rtrim($argv[1] ?? 'https://dmscalibracao.com.br', '/');
$c = json_decode((string)file_get_contents(ROOT_DIR . '/install/conteudo.json'), true) ?: [];

$cache = [];
$get = function (?string $old, string $folder) use ($base, &$cache): ?string {
    if (!$old) return null;
    if (array_key_exists($old, $cache)) return $cache[$old];
    $local = ROOT_DIR . '/install/imagens/' . $old;
    $bytes = is_file($local) ? (string)file_get_contents($local) : '';
    if ($bytes === '') {
        $ch = curl_init($base . '/' . str_replace(' ', '%20', $old));
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 30,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (importador DMS)', CURLOPT_MAXFILESIZE => 15 * 1024 * 1024]);
        $bytes = (string)curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $type = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);
        if ($code !== 200 || !str_starts_with($type, 'image/')) { echo "  não achei: $old (HTTP $code)\n"; return $cache[$old] = null; }
    }
    $p = save_image_bytes($bytes, $folder . '/' . slugify(pathinfo($old, PATHINFO_FILENAME), 60));
    echo $p ? "  ok: $old\n" : "  recusada (não é imagem válida): $old\n";
    return $cache[$old] = $p;
};

$n = 0;
echo "Serviços e produtos:\n";
foreach ($c['items'] ?? [] as $it) {
    $row = db_one('SELECT id, image, image2 FROM items WHERE kind = ? AND slug = ?', [$it['kind'], $it['slug']]);
    if (!$row) continue;
    foreach (['image', 'image2'] as $k) {
        if (!empty($row[$k]) || empty($it[$k])) continue;
        if ($p = $get($it[$k], $it['kind'])) { db_update('items', [$k => $p], 'id = ?', [(int)$row['id']]); $n++; }
    }
}
echo "Slides:\n";
foreach ($c['blocks'] ?? [] as $b) {
    if (empty($b['image'])) continue;
    $row = db_one('SELECT id, image FROM blocks WHERE kind = ? AND title = ?', [$b['kind'], $b['title']]);
    if ($row && empty($row['image']) && ($p = $get($b['image'], $b['kind']))) { db_update('blocks', ['image' => $p], 'id = ?', [(int)$row['id']]); $n++; }
}
echo "Páginas:\n";
foreach ($c['pages'] ?? [] as $pg) {
    if (empty($pg['image'])) continue;
    $row = db_one('SELECT id, image FROM pages WHERE slug = ?', [$pg['slug']]);
    if ($row && empty($row['image']) && ($p = $get($pg['image'], 'pagina'))) { db_update('pages', ['image' => $p], 'id = ?', [(int)$row['id']]); $n++; }
}
echo "Logo e ícone:\n";
foreach ($c['setting_images'] ?? [] as $k => $old) {
    if (setting($k, '') !== '') continue;
    if ($p = $get($old, 'site')) { set_setting($k, $p); $n++; }
}
echo "\nPronto: $n imagens colocadas no site.\n";
