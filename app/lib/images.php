<?php
declare(strict_types=1);

const IMG_MAX = 1600;
const IMG_SM = 480;

/**
 * Salva imagem a partir de bytes: valida, reprocessa (remove qualquer código escondido),
 * redimensiona e cria miniatura. Retorna o caminho relativo dentro de /uploads.
 */
function save_image_bytes(string $bytes, string $relPath): ?string
{
    if (strlen($bytes) < 100 || strlen($bytes) > 20 * 1024 * 1024) return null;
    $info = @getimagesizefromstring($bytes);
    $avif = defined('IMAGETYPE_AVIF') ? IMAGETYPE_AVIF : -1;
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP, $avif], true)) {
        // alguns PHP não reconhecem AVIF: confere a assinatura do arquivo
        if (substr($bytes, 4, 8) !== 'ftypavif' && substr($bytes, 4, 8) !== 'ftypavis') return null;
        $info = [0, 0, $avif];
    }
    if ($info[0] * $info[1] > 40_000_000) return null;

    $src = @imagecreatefromstring($bytes);
    if (!$src && $info[2] === $avif && function_exists('imagecreatefromavif')) {
        $tmp = tempnam(sys_get_temp_dir(), 'avif');
        file_put_contents($tmp, $bytes);
        $src = @imagecreatefromavif($tmp);
        @unlink($tmp);
    }
    $base = preg_replace('/\.[a-z0-9]+$/i', '', $relPath);
    if (!$src) {
        // o servidor não converte AVIF: guarda o arquivo como está (os navegadores atuais exibem AVIF)
        if ($info[2] !== $avif) return null;
        $relPath = $base . '.avif';
        $abs = UPLOAD_DIR . '/' . $relPath;
        if (!is_dir(dirname($abs))) mkdir(dirname($abs), 0755, true);
        file_put_contents($abs, $bytes);
        return $relPath;
    }

    $alpha = in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true);
    $isPng = $alpha; // mantém transparência (logos)
    $ext = function_exists('imagewebp') ? '.webp' : ($alpha ? '.png' : '.jpg');
    $relPath = $base . $ext;
    $abs = UPLOAD_DIR . '/' . $relPath;
    if (!is_dir(dirname($abs))) mkdir(dirname($abs), 0755, true);

    if (!imageistruecolor($src)) imagepalettetotruecolor($src);
    if ($info[2] === IMAGETYPE_JPEG) $src = fix_orientation($src, $bytes);
    write_resized($src, $abs, IMG_MAX, $isPng);
    write_resized($src, preg_replace('/(\.[a-z]+)$/', '-sm$1', $abs), IMG_SM, $isPng);
    imagedestroy($src);
    return $relPath;
}

/** Fotos de celular: gira conforme a orientação gravada pela câmera */
function fix_orientation(GdImage $src, string $bytes): GdImage
{
    if (!function_exists('exif_read_data')) return $src;
    $exif = @exif_read_data('data://image/jpeg;base64,' . base64_encode($bytes));
    $o = (int)($exif['Orientation'] ?? 1);
    $deg = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
    if ($deg === 0) return $src;
    $r = imagerotate($src, $deg, 0);
    if ($r) { imagedestroy($src); return $r; }
    return $src;
}

function write_resized(GdImage $src, string $dest, int $maxW, bool $png): void
{
    $w = imagesx($src); $h = imagesy($src);
    if ($w > $maxW) { $nh = (int)round($h * $maxW / $w); $nw = $maxW; } else { $nw = $w; $nh = $h; }
    $dst = imagecreatetruecolor($nw, $nh);
    if ($png) {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
    } else {
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    }
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    if (str_ends_with($dest, '.webp')) imagewebp($dst, $dest, 80);
    elseif ($png) imagepng($dst, $dest, 7);
    else imagejpeg($dst, $dest, 82);
    imagedestroy($dst);
}

/** Recebe upload do painel ($_FILES['campo']) */
function save_uploaded_image(array $file, string $prefix = ''): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) return null;
    $bytes = (string)file_get_contents($file['tmp_name']);
    $name = date('Y/m/') . ($prefix ? $prefix . '-' : '') . bin2hex(random_bytes(6));
    return save_image_bytes($bytes, $name);
}
