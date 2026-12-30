<?php
declare(strict_types=1);

const APP_VERSION = '2.3.2';
if (PHP_VERSION_ID < 70400) {
    http_response_code(500);
    exit('Aplikasi ini memerlukan PHP 7.4 atau lebih baru.');
}
define('ROOT', dirname(__DIR__));
define('STORAGE', ROOT . '/storage');
foreach (['backups', 'logs', 'trash'] as $d) if (!is_dir(STORAGE . "/$d")) @mkdir(STORAGE . "/$d", 0775, true);      // folder kosong tidak ikut di Git

foreach (['pdo_mysql', 'mbstring', 'json', 'zlib', 'openssl'] as $ext) {
    if (!extension_loaded($ext)) {
        http_response_code(500);
        exit("Ekstensi PHP '$ext' belum aktif. Aktifkan di php.ini lalu restart Apache.");
    }
}

$GLOBALS['config'] = require ROOT . (is_file(ROOT . '/config.php') ? '/config.php' : '/config.example.php');
date_default_timezone_set($GLOBALS['config']['timezone'] ?? 'Asia/Jakarta');
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE . '/logs/php-error.log');

class ApiError extends RuntimeException
{
    public int $status;
    public string $slug;
    public array $extra;
    public function __construct(string $msg, int $status = 400, string $slug = 'error', array $extra = [])
    {
        parent::__construct($msg);
        $this->status = $status;
        $this->slug = $slug;
        $this->extra = $extra;
    }
}

foreach (['Db', 'Schema', 'Security', 'Auth', 'Audit', 'Anomaly', 'Parser', 'TariffData', 'Tariff', 'Marks', 'Trash', 'Table', 'Calls', 'Stats', 'Backup', 'Xlsx', 'Handlers'] as $c) {
    require __DIR__ . "/$c.php";
}

if (!function_exists('str_starts_with')) {      // PHP 7.4
    function str_starts_with(string $h, string $n): bool { return strncmp($h, $n, strlen($n)) === 0; }
    function str_contains(string $h, string $n): bool { return $n === '' || strpos($h, $n) !== false; }
}

/** Pengganti "?? throw" agar tetap berjalan di PHP 7.4. */
function or_fail($v, ApiError $e)
{
    if (!$v) throw $e;
    return $v;
}

function cfg(string $k, $default = null)
{
    $v = $GLOBALS['config'];
    foreach (explode('.', $k) as $p) {
        if (!is_array($v) || !array_key_exists($p, $v)) return $default;
        $v = $v[$p];
    }
    return $v;
}

function now(): string { return date('Y-m-d H:i:s'); }

function jenc($v): string
{
    return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
}

/** Rahasia aplikasi (penanda tangan JWT), dibuat sekali secara acak. */
function app_secret(): string
{
    static $s = null;
    if ($s) return $s;
    $f = STORAGE . '/secret.php';
    if (!is_file($f)) {
        $tmp = "<?php return '" . bin2hex(random_bytes(48)) . "';\n";
        $h = @fopen($f, 'x');               // 'x' = gagal bila sudah ada, aman dari balapan
        if ($h) { fwrite($h, $tmp); fclose($h); @chmod($f, 0600); }
        else usleep(200000);
    }
    $s = is_file($f) ? (string) require $f : '';
    if (strlen($s) < 64) throw new ApiError('Folder storage tidak dapat ditulis. Beri izin tulis untuk Apache.', 500, 'storage');
    return $s;
}
