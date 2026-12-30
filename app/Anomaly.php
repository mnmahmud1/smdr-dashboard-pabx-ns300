<?php
class Anomaly
{
    public static function raise(string $type, string $sev, string $title, string $detail = '', ?string $username = null): void
    {
        $ip = Security::ip();
        $username ??= Auth::$user['username'] ?? null;
        $ex = Db::row("SELECT id FROM anomalies WHERE type=? AND ip=? AND username<=>? AND status='baru' AND last_at > ? ORDER BY id DESC LIMIT 1", [$type, $ip, $username, date('Y-m-d H:i:s', time() - 3600)]);
        if ($ex) {
            Db::q('UPDATE anomalies SET hits=hits+1, last_at=?, updated_at=?, detail=? WHERE id=?', [now(), now(), mb_substr($detail, 0, 2000), $ex['id']]);
            return;
        }
        Db::insert('anomalies', ['uid' => Audit::uid(), 'type' => $type, 'severity' => $sev, 'title' => mb_substr($title, 0, 200), 'detail' => mb_substr($detail, 0, 2000), 'ip' => $ip,
            'location' => Security::location($ip), 'username' => $username, 'sid' => Auth::$session['sid'] ?? null, 'device' => Security::device()['label'], 'created_at' => now(), 'last_at' => now(), 'updated_at' => now()]);
    }

    /** Dijalankan setelah login berhasil. */
    public static function checkLogin(array $user, ?string $did): void
    {
        $prev = (int) Db::val('SELECT COUNT(*) FROM sessions WHERE user_id=?', [$user['id']]);
        if ($prev > 0) {
            $known = $did && Db::val('SELECT 1 FROM sessions WHERE user_id=? AND device_id=? LIMIT 1', [$user['id'], $did]);
            if (!$known) self::raise('perangkat_baru', 'medium', 'Login dari browser/perangkat baru', 'Perangkat: ' . Security::device()['label'], $user['username']);
            $ipKnown = Db::val('SELECT 1 FROM sessions WHERE user_id=? AND ip=? LIMIT 1', [$user['id'], Security::ip()]);
            if (!$ipKnown) self::raise('ip_baru', 'low', 'Login dari alamat IP baru', 'Lokasi: ' . Security::location(Security::ip()), $user['username']);
        }
        $t = date('H:i');
        $s = Db::setting('work_start'); $e = Db::setting('work_end');
        $inside = $s <= $e ? ($t >= $s && $t <= $e) : ($t >= $s || $t <= $e);
        if (!$inside) self::raise('luar_jam', 'low', 'Login di luar jam yang wajar', "Pukul $t (jam wajar {$s}–{$e}).", $user['username']);
        $fails = (int) Db::val('SELECT COUNT(*) FROM login_attempts WHERE username=? AND success=0 AND created_at > ?', [$user['username'], date('Y-m-d H:i:s', time() - 3600)]);
        if ($fails >= 5) self::raise('berhasil_setelah_gagal', 'high', 'Login berhasil setelah banyak percobaan gagal', "$fails kali gagal dalam satu jam terakhir. Pastikan pemilik akun yang masuk.", $user['username']);
    }

    public static function checkFailed(string $username): void
    {
        $since = date('Y-m-d H:i:s', time() - 900);
        $n = (int) Db::val('SELECT COUNT(DISTINCT username) FROM login_attempts WHERE ip=? AND success=0 AND created_at > ?', [Security::ip(), $since]);
        if ($n >= 5) self::raise('tebak_username', 'high', 'Satu IP mencoba banyak username', "$n username berbeda dalam 15 menit.", '-');
        $m = Db::row('SELECT COUNT(*) c, COUNT(DISTINCT ip) i FROM login_attempts WHERE username=? AND success=0 AND created_at > ?', [$username, date('Y-m-d H:i:s', time() - 3600)]);
        if ($m['c'] >= 10 && $m['i'] >= 2) self::raise('akun_diserang', 'critical', 'Satu akun diserang dari beberapa IP', "{$m['c']} kali gagal dari {$m['i']} IP dalam satu jam.", $username);
    }
}
