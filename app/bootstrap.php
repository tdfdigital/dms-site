<?php
declare(strict_types=1);

define('APP_DIR', __DIR__);
define('ROOT_DIR', dirname(__DIR__));
define('PUBLIC_DIR', ROOT_DIR . '/public');
define('UPLOAD_DIR', PUBLIC_DIR . '/uploads');
define('STORAGE_DIR', ROOT_DIR . '/storage');

date_default_timezone_set('America/Sao_Paulo');
mb_internal_encoding('UTF-8');

$cfgFile = APP_DIR . '/config.php';
$GLOBALS['CONFIG'] = is_file($cfgFile) ? (require $cfgFile) : null;

ini_set('display_errors', !empty($GLOBALS['CONFIG']['debug']) ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_DIR . '/logs/php-error.log');
error_reporting(E_ALL);

require APP_DIR . '/lib/helpers.php';
require APP_DIR . '/lib/db.php';
require APP_DIR . '/lib/content.php';
require APP_DIR . '/lib/sanitize.php';
require APP_DIR . '/lib/images.php';
require APP_DIR . '/lib/auth.php';
require APP_DIR . '/lib/totp.php';
require APP_DIR . '/lib/mailer.php';
require APP_DIR . '/views/_parts.php';
