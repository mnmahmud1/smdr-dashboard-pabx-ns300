<?php
require __DIR__ . '/app/bootstrap.php';

function respond(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo jenc($data);
    exit;
}

try {
    Security::headers();
    $route = is_string($_GET['r'] ?? null) ? $_GET['r'] : '';
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, ['GET', 'POST'], true)) throw new ApiError('Metode tidak didukung.', 405);

    $in = $_GET;
    if ($method === 'POST') {
        if (!in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin', ['same-origin'], true)) throw new ApiError('Permintaan lintas situs ditolak.', 403, 'csrf');
        if (str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data')) $in = $_POST;
        else {
            $in = json_decode((string) file_get_contents('php://input'), true);
            if (!is_array($in)) throw new ApiError('Isi permintaan tidak valid (atau melebihi batas ukuran server).', 400);
        }
    }

    $installed = Schema::installed();
    if ($route === 'setup.run') {
        if ($method !== 'POST') throw new ApiError('Metode tidak didukung.', 405);
        if ($installed) throw new ApiError('Aplikasi sudah terpasang.', 403);
        if (!Security::isLocalServer()) throw new ApiError('Instalasi hanya dapat dilakukan dari komputer server lewat http://localhost.', 403);
        $u = mb_strtolower(trim((string) ($in['username'] ?? ''))); $n = trim((string) ($in['name'] ?? '')); $p = (string) ($in['password'] ?? '');
        $f = [];
        if (!preg_match('/^[a-z0-9._-]{3,60}$/', $u)) $f['username'] = 'Huruf kecil, angka, titik, minus; minimal 3 karakter';
        if ($n === '' || mb_strlen($n) > 100) $f['name'] = 'Nama wajib diisi';
        if ($f) throw new ApiError(reset($f), 422, 'validation', ['fields' => $f]);
        Auth::checkPassword($p, $u);
        if (!is_writable(STORAGE . '/backups') || !is_writable(STORAGE . '/logs')) throw new ApiError('Folder storage tidak dapat ditulis oleh Apache.', 500);
        app_secret();
        Schema::create();
        Db::tx(function () use ($u, $n, $p) {
            if (Db::val('SELECT COUNT(*) FROM users FOR UPDATE')) throw new ApiError('Aplikasi sudah terpasang.', 403);
            Db::insert('users', ['username' => $u, 'name' => $n, 'password_hash' => Auth::hash($p), 'role_id' => Db::val('SELECT id FROM roles WHERE is_super=1'), 'is_active' => 1, 'password_changed_at' => now(), 'created_at' => now(), 'updated_at' => now(), 'updated_by' => 'instalasi']);
        });
        Security::deviceId(true);
        Audit::log('CREATE', 'users', "Instalasi aplikasi, akun Super Admin \"$u\" dibuat", null, null, null, $u);
        respond(['ok' => true, 'data' => []]);
    }
    if (!$installed) {
        respond(['ok' => true, 'data' => ['installed' => false, 'local' => Security::isLocalServer()]]);
    }

    Schema::migrate();
    Security::guard();
    $scan = $_GET; unset($scan['r']);
    Security::scanInput($scan);

    if ($route === 'auth.status') {
        Security::deviceId(true);
        $ok = Auth::resume();
        respond(['ok' => true, 'data' => ['installed' => true, 'company' => Db::setting('company_name'), 'lock' => $ok ? null : Auth::lockInfo(), 'me' => $ok ? Auth::me() : null]]);
    }
    if ($route === 'auth.login') {
        if ($method !== 'POST') throw new ApiError('Metode tidak didukung.', 405);
        respond(['ok' => true, 'data' => Auth::login((string) (is_scalar($in['username'] ?? '') ? $in['username'] : ''), (string) (is_scalar($in['password'] ?? '') ? $in['password'] : ''), is_array($in['device'] ?? null) ? $in['device'] : [])]);
    }

    if (!Auth::resume()) throw new ApiError('Sesi berakhir. Silakan masuk kembali.', 401, 'unauthenticated');
    $def = Handlers::routes()[$route] ?? null;
    if (!$def) {
        if (Security::hit('404', 600) >= 10) Anomaly::raise('pemindaian', 'medium', 'Pemindaian alamat API', 'Lebih dari 10 rute tidak dikenal. Terakhir: ' . mb_substr($route, 0, 80));
        throw new ApiError('Alamat tidak ditemukan.', 404);
    }
    if ($def[0] !== $method) throw new ApiError('Metode tidak didukung.', 405);
    if ($method === 'POST' && !hash_equals(Auth::csrf(), (string) ($_SERVER['HTTP_X_CSRF'] ?? ''))) {
        Anomaly::raise('csrf', 'high', 'Permintaan tanpa token CSRF yang benar', "Rute: $route");
        throw new ApiError('Token keamanan tidak cocok. Muat ulang halaman.', 403, 'csrf');
    }
    if (Auth::$user['must_change_password'] && !in_array($route, ['auth.me', 'auth.password', 'auth.logout'], true)) throw new ApiError('Ganti password Anda terlebih dahulu.', 403, 'must_change_password');
    if ($def[1]) Auth::need($def[1]);
    $fn = $def[2];
    respond(['ok' => true, 'data' => isset($def[3]) ? Handlers::$fn($in, $def[3]) : Handlers::$fn($in)]);
} catch (ApiError $e) {
    respond(['ok' => false, 'error' => $e->getMessage(), 'code' => $e->slug] + $e->extra, $e->status);
} catch (Throwable $e) {
    $ref = strtoupper(bin2hex(random_bytes(3)));
    error_log("[$ref] " . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    respond(['ok' => false, 'error' => "Terjadi kesalahan pada server (kode $ref). Rinciannya ada di storage/logs/php-error.log.", 'code' => 'server'], 500);
}
