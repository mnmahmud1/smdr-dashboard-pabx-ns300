<?php
class Audit
{
    private const HIDE = ['password_hash', 'refresh_hash', 'prev_refresh_hash', 'raw_text', 'row_hash', 'row_seq'];

    public static function uid(): string { return bin2hex(random_bytes(12)); }

    public static function log(string $action, string $module, string $desc, $recordId = null, ?array $old = null, ?array $new = null, ?string $username = null): void
    {
        if ($old !== null && $new !== null) {       // simpan hanya kolom yang berubah
            $o = $n = [];
            foreach ($new as $k => $v) {
                if (in_array($k, ['updated_at', 'updated_by'], true)) continue;
                if ((string) ($old[$k] ?? '') !== (string) ($v ?? '')) { $o[$k] = $old[$k] ?? null; $n[$k] = $v; }
            }
            [$old, $new] = [$o, $n];
        }
        foreach ([&$old, &$new] as &$a) {
            if ($a) foreach (self::HIDE as $h) if (array_key_exists($h, $a)) { if ($h === 'password_hash') $a[$h] = '(disembunyikan)'; else unset($a[$h]); }
        }
        unset($a);
        $u = Auth::$user;
        $ip = Security::ip();
        Db::insert('audit_logs', [
            'uid' => self::uid(), 'user_id' => $u['id'] ?? null, 'username' => $username ?? $u['username'] ?? 'sistem',
            'action' => $action, 'module' => $module, 'record_id' => $recordId === null ? null : (string) $recordId,
            'description' => mb_substr($desc, 0, 500),
            'old_values' => $old ? jenc($old) : null, 'new_values' => $new ? jenc($new) : null,
            'ip' => $ip, 'location' => Security::location($ip), 'device' => PHP_SAPI === 'cli' ? 'CLI' : Security::device()['label'],
            'sid' => Auth::$session['sid'] ?? null, 'nav' => self::nav(), 'created_at' => now(),
        ]);
    }

    private static function nav(): ?string
    {
        $n = $_SERVER['HTTP_X_NAV'] ?? '';
        return preg_match('/^[\w-]{6,40}$/', $n) ? $n : null;
    }

    /** Catat pembukaan halaman satu kali per kunjungan (bukan per klik halaman tabel). */
    public static function read(string $module, string $label): void
    {
        $nav = self::nav();
        if ($nav && Db::val("SELECT 1 FROM audit_logs WHERE sid=? AND module=? AND nav=? AND action='READ' AND record_id IS NULL LIMIT 1", [Auth::$session['sid'], $module, $nav])) return;
        self::log('READ', $module, "Membuka halaman $label");
    }
}
