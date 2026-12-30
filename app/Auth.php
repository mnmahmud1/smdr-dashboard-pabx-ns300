<?php
class Auth
{
    public static ?array $user = null;
    public static ?array $session = null;
    public static array $perms = [];
    private const ACCESS_TTL = 600;   // JWT berlaku 10 menit, diperpanjang memakai refresh token
    private const REUSE_GRACE = 60;

    // ---------- Penguncian login ----------
    private static function lockKeys(): array
    {
        $max = (int) Db::setting('login_max_attempts');
        $dev = Security::device();
        $ip = Security::ip();
        $k = [];
        if ($d = Security::deviceId()) $k["dev:$d"] = [$max, "Browser {$dev['browser']} di {$dev['os']} ($ip)"];
        // Lapisan cadangan bila penyerang menghapus cookie: IP + jenis browser, lalu IP.
        $k['ua:' . substr(hash('sha256', $ip . '|' . Security::ua()), 0, 32)] = [$d ? $max * 3 : $max, "{$dev['browser']} dari IP $ip"];
        $k["ip:$ip"] = [$max * 6, "Semua browser dari IP $ip"];
        return $k;
    }

    public static function lockInfo(): array
    {
        $keys = self::lockKeys();
        $rows = Db::all('SELECT * FROM login_locks WHERE lock_key IN (' . Db::in($keys) . ')', array_keys($keys));
        $until = 0; $left = (int) Db::setting('login_max_attempts'); $fails = 0;
        foreach ($rows as $r) {
            if ($r['locked_until'] && ($t = strtotime($r['locked_until'])) > time()) $until = max($until, $t);
            if (strtotime($r['last_fail_at']) < time() - 86400) continue;
            $left = min($left, $keys[$r['lock_key']][0] - (int) $r['fails']);
            $fails = max($fails, str_starts_with($r['lock_key'], 'ip:') ? 0 : (int) $r['fails']);
        }
        return ['locked_for' => max(0, $until - time()), 'left' => max(0, $left), 'fails' => $fails, 'max' => (int) Db::setting('login_max_attempts')];
    }

    private static function registerFail(string $username): array
    {
        $lockedNow = false;
        foreach (self::lockKeys() as $key => [$max, $label]) {
            $r = Db::row('SELECT * FROM login_locks WHERE lock_key=?', [$key]);
            $stale = $r && strtotime($r['last_fail_at']) < time() - 86400;
            $fails = $r && !$stale ? $r['fails'] + 1 : 1;
            $count = $r && !$stale ? (int) $r['lock_count'] : 0;
            $until = null;
            if ($fails >= $max) {
                $count++;
                $min = min(1440, (int) Db::setting('login_lock_minutes') * 2 ** min($count - 1, 10));   // makin lama tiap terkunci lagi
                $until = date('Y-m-d H:i:s', time() + $min * 60);
                $fails = 0;
                $lockedNow = true;
                Anomaly::raise('brute_force', $count > 1 ? 'critical' : 'high', 'Login dikunci karena salah berulang kali', "$label dikunci $min menit setelah $max kali gagal. Username terakhir: $username. Penguncian ke-$count.", $username);
                Audit::log('LOCK', 'auth', "Login dikunci $min menit: $label", null, null, null, $username);
            }
            Db::q('REPLACE INTO login_locks (lock_key,label,fails,lock_count,locked_until,last_fail_at) VALUES (?,?,?,?,?,?)', [$key, mb_substr($label, 0, 200), $fails, $count, $until, now()]);
        }
        return self::lockInfo() + ['just_locked' => $lockedNow];
    }

    private static function attempt(string $username, bool $ok, ?string $reason, ?int $no = null): void
    {
        $d = Security::device();
        Db::insert('login_attempts', ['username' => mb_substr($username, 0, 60), 'ip' => Security::ip(), 'device_id' => Security::deviceId(), 'ua' => Security::ua(), 'browser' => $d['browser'], 'os' => $d['os'], 'device_type' => $d['type'],
            'location' => Security::location(Security::ip(), true), 'success' => $ok, 'reason' => $reason, 'attempt_no' => $no, 'created_at' => now()]);
    }

    public static function login(string $username, string $password, array $info): array
    {
        $username = mb_strtolower(trim($username));
        if ($username === '' || $password === '') throw new ApiError('Username dan password wajib diisi.', 422);
        if (strlen($password) > 200 || mb_strlen($username) > 60) throw new ApiError('Username atau password salah.', 401);
        Security::scanInput(['username' => $username]);
        // Percobaan dari satu IP diproses bergiliran agar permintaan paralel tidak melewati batas.
        $lk = 'login:' . substr(hash('sha256', Security::ip()), 0, 20);
        if (!Db::lock($lk, 10)) throw new ApiError('Server sibuk, coba lagi.', 429);
        try {
            $l = self::lockInfo();
            if ($l['locked_for'] > 0) {
                self::attempt($username, false, 'Ditolak: sedang terkunci');
                throw new ApiError('Login sedang dikunci karena terlalu banyak percobaan gagal.', 423, 'locked', $l);
            }
            $u = Db::row('SELECT * FROM users WHERE username=?', [$username]);
            // Hash tiruan menyamakan waktu respons untuk username yang tidak ada.
            $ok = password_verify($password, $u['password_hash'] ?? '$2y$12$YlNcsLkXo/IVcwmhk0.gYe6D8tcDr1MV9K4Ip7RmTGECCO3qXI2Fe') && $u;
            if (!$ok || !$u['is_active']) {
                $l = self::registerFail($username);
                self::attempt($username, false, !$u ? 'Username tidak terdaftar' : (!$ok ? 'Password salah' : 'Akun nonaktif'), $l['fails'] ?: $l['max']);
                Audit::log('LOGIN_FAILED', 'auth', "Login gagal untuk \"$username\"", null, null, null, $username);
                Anomaly::checkFailed($username);
                if ($l['locked_for'] > 0) throw new ApiError('Terlalu banyak percobaan gagal. Login di browser ini dikunci sementara.', 423, 'locked', $l);
                throw new ApiError('Username atau password salah.', 401, 'credentials', $l);
            }
        } finally {
            Db::unlock($lk);
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_BCRYPT, ['cost' => 12])) Db::update('users', ['password_hash' => self::hash($password)], 'id=?', [$u['id']]);
        $keys = array_filter(array_keys(self::lockKeys()), fn($k) => !str_starts_with($k, 'ip:'));
        Db::q('DELETE FROM login_locks WHERE lock_key IN (' . Db::in($keys) . ')', array_values($keys));
        self::attempt($username, true, null);
        $did = Security::deviceId(true);
        Anomaly::checkLogin($u, $did);

        $sid = bin2hex(random_bytes(16));
        $rt = bin2hex(random_bytes(32));
        $d = Security::device();
        $exp = time() + (int) Db::setting('session_max_hours') * 3600;
        $clean = [];
        foreach (['screen', 'timezone', 'language', 'platform', 'model', 'cores', 'memory', 'touch', 'arch', 'gpu'] as $k) if (isset($info[$k]) && is_scalar($info[$k])) $clean[$k] = mb_substr((string) $info[$k], 0, 120);
        Db::insert('sessions', ['sid' => $sid, 'user_id' => $u['id'], 'username' => $u['username'], 'refresh_hash' => hash('sha256', $rt), 'device_id' => $did, 'ip' => Security::ip(), 'last_ip' => Security::ip(), 'ua' => Security::ua(),
            'browser' => $d['browser'], 'os' => $d['os'], 'device_type' => $d['type'], 'device_info' => jenc($clean), 'location' => Security::location(Security::ip(), true), 'created_at' => now(), 'last_seen_at' => now(), 'expires_at' => date('Y-m-d H:i:s', $exp)]);
        Db::update('users', ['last_login_at' => now(), 'last_login_ip' => Security::ip()], 'id=?', [$u['id']]);
        self::load($sid);
        self::issue($sid, $u['id'], $exp);
        Security::cookie('smdr_rt', "$sid.$rt", $exp);
        Audit::log('LOGIN', 'auth', "Login berhasil dari {$d['label']}");
        return self::me();
    }

    public static function hash(string $p): string { return password_hash($p, PASSWORD_BCRYPT, ['cost' => 12]); }

    private static function issue(string $sid, int $uid, int $exp): void
    {
        $e = min($exp, time() + self::ACCESS_TTL);
        Security::cookie('smdr_at', Security::jwt(['iss' => 'smdr-pabx', 'sub' => $uid, 'sid' => $sid, 'jti' => bin2hex(random_bytes(8)), 'iat' => time(), 'exp' => $e]), $e);
    }

    private static function load(string $sid): bool
    {
        $s = Db::row('SELECT * FROM sessions WHERE sid=?', [$sid]);
        if (!$s || $s['revoked_at'] || strtotime($s['expires_at']) <= time()) return false;
        if (strtotime($s['last_seen_at']) < time() - 60 * (int) Db::setting('session_idle_minutes')) {
            self::revoke($sid, 'Tidak aktif terlalu lama');
            return false;
        }
        $u = Db::row('SELECT u.*, r.name role_name, r.permissions, r.is_super FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? AND u.is_active=1', [$s['user_id']]);
        if (!$u) return false;
        self::$session = $s;
        self::$user = $u;
        self::$perms = [];
        if ($u['is_super']) foreach (Schema::MODULES as $m => [, $a]) self::$perms[$m] = $a;
        else self::$perms = json_decode($u['permissions'], true) ?: [];
        return true;
    }

    /** Pulihkan sesi dari cookie JWT; false bila belum login. */
    public static function resume(): bool
    {
        $at = is_string($_COOKIE['smdr_at'] ?? null) ? $_COOKIE['smdr_at'] : '';
        $ok = false;
        if ($at !== '') {
            [$st, $c] = Security::jwtVerify($at);
            if ($st === 'invalid') {
                Anomaly::raise('jwt_palsu', 'high', 'Token JWT tidak sah atau telah diubah', 'Tanda tangan token tidak cocok dengan kunci server.');
                self::clear();
                return false;
            }
            if ($st === 'ok') {
                if (!self::load($c['sid'])) { self::clear(); return false; }
                $ok = true;
            }
        }
        if (!$ok && !self::refresh()) return false;

        $s = self::$session;
        if (!hash_equals((string) $s['ua'], Security::ua())) {
            Anomaly::raise('pembajakan_sesi', 'critical', 'Sesi dipakai dari browser yang berbeda', "Browser awal: {$s['browser']} / {$s['os']}. Browser sekarang: " . Security::device()['label'] . '. Sesi langsung dihentikan.');
            self::revoke($s['sid'], 'Terindikasi pembajakan sesi');
            self::clear();
            self::$user = self::$session = null;
            return false;
        }
        if ($s['last_ip'] !== Security::ip()) {
            Anomaly::raise('ip_berubah', 'low', 'Alamat IP berubah di tengah sesi', "Dari {$s['last_ip']} ke " . Security::ip());
            Db::update('sessions', ['last_ip' => Security::ip(), 'location' => Security::location(Security::ip(), true)], 'sid=?', [$s['sid']]);
        }
        // Permintaan latar belakang tidak memperpanjang sesi.
        if (empty($_SERVER['HTTP_X_BACKGROUND']) && strtotime($s['last_seen_at']) < time() - 20) Db::update('sessions', ['last_seen_at' => now()], 'sid=?', [$s['sid']]);
        return true;
    }

    private static function refresh(): bool
    {
        $c = is_string($_COOKIE['smdr_rt'] ?? null) ? $_COOKIE['smdr_rt'] : '';
        if (!preg_match('/^([a-f0-9]{32})\.([a-f0-9]{64})$/', $c, $m)) return false;
        [, $sid, $rt] = $m;
        $h = hash('sha256', $rt);
        if (!self::load($sid)) { self::clear(); return false; }
        $s = self::$session;
        $exp = strtotime($s['expires_at']);
        if (hash_equals($s['refresh_hash'], $h)) {
            $new = bin2hex(random_bytes(32));
            if (Db::q('UPDATE sessions SET prev_refresh_hash=refresh_hash, refresh_hash=?, rotated_at=? WHERE sid=? AND refresh_hash=?', [hash('sha256', $new), now(), $sid, $h])->rowCount()) Security::cookie('smdr_rt', "$sid.$new", $exp);
            self::issue($sid, (int) $s['user_id'], $exp);
            return true;
        }
        if ($s['prev_refresh_hash'] && hash_equals($s['prev_refresh_hash'], $h)) {
            if (strtotime((string) $s['rotated_at']) >= time() - self::REUSE_GRACE) { self::issue($sid, (int) $s['user_id'], $exp); return true; }
            Anomaly::raise('token_dipakai_ulang', 'critical', 'Refresh token lama dipakai ulang', 'Kemungkinan cookie dicuri. Sesi langsung dihentikan.');
            self::revoke($sid, 'Refresh token dipakai ulang');
        } else {
            Anomaly::raise('jwt_palsu', 'high', 'Refresh token tidak sah', 'Token tidak cocok dengan sesi.');
        }
        self::$user = self::$session = null;
        self::clear();
        return false;
    }

    public static function revoke(string $sid, string $why): void
    {
        Db::q('UPDATE sessions SET revoked_at=?, revoke_reason=? WHERE sid=? AND revoked_at IS NULL', [now(), $why, $sid]);
    }
    public static function revokeUser(int $uid, string $why, ?string $except = null): void
    {
        Db::q('UPDATE sessions SET revoked_at=?, revoke_reason=? WHERE user_id=? AND revoked_at IS NULL AND sid<>?', [now(), $why, $uid, $except ?? '']);
    }
    public static function clear(): void
    {
        Security::cookie('smdr_at', '', 1);
        Security::cookie('smdr_rt', '', 1);
    }

    public static function csrf(): string { return substr(Security::mac('csrf:' . self::$session['sid']), 0, 40); }

    public static function can(string $m, string $a): bool { return in_array($a, self::$perms[$m] ?? [], true); }

    public static function need(string $perm): void
    {
        [$m, $a] = explode('.', $perm);
        if (self::can($m, $a)) return;
        Audit::log('DENIED', $m, "Akses ditolak: $perm");
        if (Security::hit('denied', 600) >= 5) Anomaly::raise('akses_ilegal', 'high', 'Berulang kali mencoba membuka menu tanpa izin', "Terakhir: $perm");
        throw new ApiError('Anda tidak memiliki hak akses untuk tindakan ini.', 403, 'forbidden');
    }

    /** Konfirmasi password untuk tindakan berisiko; ikut dihitung dalam penguncian. */
    public static function confirm(string $password): void
    {
        $l = self::lockInfo();
        if ($l['locked_for'] > 0) throw new ApiError('Terlalu banyak password salah. Coba lagi dalam ' . ceil($l['locked_for'] / 60) . ' menit.', 423);
        if (!password_verify($password, self::$user['password_hash'])) {
            self::registerFail(self::$user['username']);
            throw new ApiError('Password Anda salah.', 422, 'password', ['fields' => ['confirm_password' => 'Password salah']]);
        }
    }

    public static function checkPassword(string $p, string $username = ''): void
    {
        $e = null;
        if (mb_strlen($p) < 10) $e = 'Password minimal 10 karakter.';
        elseif (strlen($p) > 72) $e = 'Password maksimal 72 karakter.';
        elseif (!preg_match('/\p{L}/u', $p) || !preg_match('/\d/', $p)) $e = 'Password harus memuat huruf dan angka.';
        elseif ($username !== '' && str_contains(mb_strtolower($p), mb_strtolower($username))) $e = 'Password tidak boleh memuat username.';
        elseif (preg_match('/^(password|admin|qwerty|12345678|jakarta)/i', $p)) $e = 'Password terlalu mudah ditebak.';
        if ($e) throw new ApiError($e, 422, 'validation', ['fields' => ['password' => $e]]);
    }

    public static function me(): array
    {
        $u = self::$user;
        return ['user' => ['id' => $u['id'], 'username' => $u['username'], 'name' => $u['name'], 'role' => $u['role_name'], 'is_super' => (bool) $u['is_super'], 'must_change_password' => (bool) $u['must_change_password']],
            'perms' => (object) self::$perms, 'csrf' => self::csrf(), 'company' => Db::setting('company_name'), 'site' => Db::setting('site_name'), 'version' => APP_VERSION];
    }
}
