<?php
/** Identitas klien, JWT, pembatasan laju, dan pemblokiran IP. */
class Security
{
    private static ?string $ip = null;

    public static function ip(): string
    {
        if (self::$ip) return self::$ip;
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        // Header proxy hanya dipercaya bila koneksi memang datang dari proxy yang didaftarkan.
        if (in_array($ip, (array) cfg('trusted_proxies', []), true)) {
            $fwd = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '';
            if (!$fwd && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
                $parts = array_map('trim', explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']));
                $fwd = end($parts);
            }
            if (filter_var($fwd, FILTER_VALIDATE_IP)) $ip = $fwd;
        }
        return self::$ip = $ip;
    }

    public static function isLocalServer(): bool
    {
        if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) return false;
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_FORWARDED'] as $h) if (!empty($_SERVER[$h])) return false;
        return true;
    }

    public static function https(): bool
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') return true;
        return in_array($_SERVER['REMOTE_ADDR'] ?? '', (array) cfg('trusted_proxies', []), true) && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }

    public static function ua(): string { return mb_substr(mb_scrub($_SERVER['HTTP_USER_AGENT'] ?? '-'), 0, 400); }

    public static function device(?string $ua = null): array
    {
        $ua ??= self::ua();
        $br = 'Tidak dikenal';
        foreach (['Edge' => 'Edg(?:A|iOS)?', 'Opera' => 'OPR', 'Samsung Internet' => 'SamsungBrowser', 'Firefox' => 'Firefox|FxiOS', 'Chrome' => 'Chrome|CriOS', 'Safari' => 'Version'] as $n => $re) {
            if (preg_match("~(?:$re)/([\d]+)~", $ua, $m)) { $br = "$n {$m[1]}"; break; }
        }
        if ($br === 'Tidak dikenal' && preg_match('~^(curl|python-requests|Wget|sqlmap|Nikto|PostmanRuntime|Go-http-client)[/ ]?([\d.]*)~i', $ua, $m)) $br = trim("$m[1] $m[2]");
        $os = 'Tidak dikenal';
        if (preg_match('~Windows NT ([\d.]+)~', $ua, $m)) $os = 'Windows ' . (['10.0' => '10/11', '6.3' => '8.1', '6.2' => '8', '6.1' => '7'][$m[1]] ?? $m[1]);
        elseif (preg_match('~Android ([\d.]+)~', $ua, $m)) $os = "Android $m[1]";
        elseif (preg_match('~(?:iPhone|CPU) OS ([\d_]+)~', $ua, $m)) $os = 'iOS ' . str_replace('_', '.', $m[1]);
        elseif (str_contains($ua, 'Mac OS X')) $os = 'macOS';
        elseif (str_contains($ua, 'Linux')) $os = 'Linux';
        $type = preg_match('~iPad|Tablet~i', $ua) ? 'Tablet' : (preg_match('~Mobi|iPhone~i', $ua) ? 'Ponsel' : (str_contains($ua, 'Android') ? 'Tablet' : ($os === 'Tidak dikenal' ? 'Bot/skrip' : 'Komputer')));
        return ['browser' => mb_substr($br, 0, 60), 'os' => mb_substr($os, 0, 60), 'type' => $type, 'label' => mb_substr("$br · $os · $type", 0, 150)];
    }

    /** Lokasi: label jaringan internal, "LAN", atau hasil geolokasi untuk IP publik (dengan cache). */
    public static function location(string $ip, bool $lookup = false): string
    {
        foreach (preg_split('/\R/', (string) Db::setting('network_labels')) as $l) {
            if (preg_match('/^\s*([\da-fA-F.:]+\/\d+)\s*=\s*(.+?)\s*$/', $l, $m) && self::inCidr($ip, $m[1])) return mb_substr($m[2], 0, 200);
        }
        if (in_array($ip, ['127.0.0.1', '::1'], true)) return 'Server ini (localhost)';
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return 'Jaringan lokal (LAN)';
        $c = Db::row('SELECT location, fetched_at FROM ip_geo WHERE ip=?', [$ip]);
        if ($c && ($c['location'] !== 'Internet (lokasi tidak diketahui)' || strtotime($c['fetched_at']) > time() - 3600)) return $c['location'];
        if (!$lookup || Db::setting('geo_lookup') !== '1' || !function_exists('curl_init')) return 'Internet';
        $loc = 'Internet (lokasi tidak diketahui)';
        $ch = curl_init('https://ipwho.is/' . rawurlencode($ip) . '?fields=success,city,region,country,connection.isp');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 3, CURLOPT_CONNECTTIMEOUT => 2]);
        $j = json_decode((string) curl_exec($ch), true);
        if (!empty($j['success'])) $loc = implode(', ', array_filter([$j['city'] ?? '', $j['region'] ?? '', $j['country'] ?? ''])) . (!empty($j['connection']['isp']) ? " ({$j['connection']['isp']})" : '');
        Db::q('REPLACE INTO ip_geo VALUES (?,?,?)', [$ip, mb_substr($loc, 0, 200), now()]);
        return mb_substr($loc, 0, 200);
    }

    public static function inCidr(string $ip, string $cidr): bool
    {
        [$net, $bits] = explode('/', $cidr) + [1 => '32'];
        $a = @inet_pton($ip); $b = @inet_pton($net); $bits = (int) $bits;
        if (!$a || !$b || strlen($a) !== strlen($b) || $bits > strlen($a) * 8) return false;
        $bytes = intdiv($bits, 8); $rem = $bits % 8;
        if (substr($a, 0, $bytes) !== substr($b, 0, $bytes)) return false;
        if (!$rem) return true;
        $mask = (0xff << (8 - $rem)) & 0xff;
        return (ord($a[$bytes]) & $mask) === (ord($b[$bytes]) & $mask);
    }

    // ---------- JWT (HS256) ----------
    private static function b64(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
    private static function unb64(string $s): string { return (string) base64_decode(strtr($s, '-_', '+/'), true); }

    public static function jwt(array $claims): string
    {
        $h = self::b64('{"alg":"HS256","typ":"JWT"}');
        $p = self::b64(jenc($claims));
        return "$h.$p." . self::b64(hash_hmac('sha256', "$h.$p", app_secret(), true));
    }

    /** @return array{0:string,1:?array} status: ok | expired | invalid */
    public static function jwtVerify(string $t): array
    {
        $x = explode('.', $t);
        if (count($x) !== 3) return ['invalid', null];
        [$h, $p, $s] = $x;
        // Algoritma dikunci; header "alg" dari klien tidak pernah menentukan cara verifikasi.
        if (!hash_equals(self::b64(hash_hmac('sha256', "$h.$p", app_secret(), true)), $s)) return ['invalid', null];
        if ((json_decode(self::unb64($h), true)['alg'] ?? '') !== 'HS256') return ['invalid', null];
        $c = json_decode(self::unb64($p), true);
        if (!is_array($c) || ($c['iss'] ?? '') !== 'smdr-pabx' || empty($c['sid'])) return ['invalid', null];
        return [($c['exp'] ?? 0) > time() ? 'ok' : 'expired', $c];
    }

    public static function mac(string $what): string { return hash_hmac('sha256', $what, app_secret()); }

    public static function cookiePath(): string
    {
        $d = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        return rtrim($d, '/') . '/';
    }
    public static function cookie(string $n, string $v, int $exp): void
    {
        setcookie($n, $v, ['expires' => $exp, 'path' => self::cookiePath(), 'secure' => self::https(), 'httponly' => true, 'samesite' => 'Strict']);
        if ($v === '') unset($_COOKIE[$n]); else $_COOKIE[$n] = $v;
    }

    /** ID browser bertanda tangan: dasar penguncian per-browser. */
    public static function deviceId(bool $create = false): ?string
    {
        $c = $_COOKIE['smdr_did'] ?? '';
        if (is_string($c) && preg_match('/^([a-f0-9]{32})\.([a-f0-9]{24})$/', $c, $m) && hash_equals(substr(self::mac("did:$m[1]"), 0, 24), $m[2])) return $m[1];
        if (!$create) return null;
        $id = bin2hex(random_bytes(16));
        self::cookie('smdr_did', $id . '.' . substr(self::mac("did:$id"), 0, 24), time() + 400 * 86400);
        return $id;
    }

    public static function headers(): void
    {
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
        if (self::https()) header('Strict-Transport-Security: max-age=31536000');
    }

    // ---------- Pembatasan laju & blokir ----------
    public static function hit(string $kind, int $window): int
    {
        $b = intdiv(time(), $window);
        Db::q('INSERT INTO rate_hits (ip,bucket,kind,hits) VALUES (?,?,?,1) ON DUPLICATE KEY UPDATE hits=hits+1', [self::ip(), $b, $kind]);
        return (int) Db::val('SELECT hits FROM rate_hits WHERE ip=? AND bucket=? AND kind=?', [self::ip(), $b, $kind]);
    }

    public static function guard(): void
    {
        $b = Db::row('SELECT reason, blocked_until FROM ip_blocks WHERE ip=? AND (blocked_until IS NULL OR blocked_until > ?)', [self::ip(), now()]);
        if ($b) throw new ApiError('Akses dari alamat IP Anda diblokir. Hubungi administrator.', 403, 'blocked');
        $n = self::hit('req', 60);
        if ($n > 600) {
            if ($n === 601) Anomaly::raise('banjir_permintaan', 'high', 'Permintaan berlebihan dari satu IP', "Lebih dari 600 permintaan dalam satu menit.");
            throw new ApiError('Terlalu banyak permintaan. Coba lagi sebentar.', 429, 'rate');
        }
        if (random_int(1, 300) === 1) Db::q("DELETE FROM rate_hits WHERE (kind='req' AND bucket < ?) OR (kind<>'req' AND bucket < ?)", [intdiv(time(), 60) - 10, intdiv(time(), 600) - 10]);
    }

    public static function autoBlock(string $reason, int $minutes = 60): void
    {
        // localhost tidak pernah diblokir otomatis, supaya administrator di server tidak terkunci.
        if (in_array(self::ip(), ['127.0.0.1', '::1'], true)) return;
        Db::q('INSERT INTO ip_blocks (ip,reason,blocked_until,created_at,updated_at,updated_by) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE reason=VALUES(reason), blocked_until=IF(blocked_until IS NULL,NULL,GREATEST(blocked_until,VALUES(blocked_until))), updated_at=VALUES(updated_at)',
            [self::ip(), $reason, date('Y-m-d H:i:s', time() + $minutes * 60), now(), now(), 'otomatis']);
    }

    private const ATTACK = '~(\bunion\b.{0,20}\bselect\b|information_schema|\bsleep\s*\(|\bbenchmark\s*\(|[\'"]\s*(or|and)\s+[\'"\d]|;\s*(drop|delete|insert|update|alter)\s|<\s*script|javascript:|on(error|load)\s*=|\.\./|\.\.\\\\|/etc/passwd|<\?php|\$\{jndi)~i';
    public static function scanInput(array $vals): void
    {
        foreach ($vals as $k => $v) {
            if (is_array($v)) { self::scanInput($v); continue; }
            if (is_string($v) && $v !== '' && strlen($v) < 20000 && preg_match(self::ATTACK, $v)) {
                Anomaly::raise('pola_serangan', 'high', 'Pola serangan pada input (SQL injection / XSS / traversal)', 'Parameter "' . mb_substr((string) $k, 0, 40) . '": ' . mb_substr($v, 0, 300));
                if (self::hit('attack', 600) >= 10) self::autoBlock('Otomatis: pola serangan berulang');
                return;
            }
        }
    }
}
