<?php
/**
 * Backup berupa data murni (JSON per baris, gzip), bukan perintah SQL. Restore hanya memasukkan
 * nilai ke tabel yang dikenal, sehingga berkas backup dari luar tidak bisa menyisipkan perintah.
 */
class Backup
{
    /** Urutan mengikuti foreign key. */
    private const DATA = ['roles', 'users', 'settings', 'employees', 'co_lines', 'import_batches', 'calls', 'ip_blocks', 'tariff_rules', 'tariff_areas', 'tariff_sli', 'holidays', 'co_status_log', 'speed_dials', 'trash', 'trash_rows'];
    private const LOGS = ['audit_logs', 'anomalies', 'sessions', 'login_attempts'];    // restore: digabung, tidak pernah dihapus

    public const NAME = '/^smdr-\d{8}-\d{6}-(auto|manual|prarestore|unggah)-[a-f0-9]{8}\.json\.gz$/D';

    public static function dir(): string { return STORAGE . '/backups'; }

    public static function create(string $kind, string $by): array
    {
        if (!Db::lock('backup', 2)) throw new ApiError('Backup lain sedang berjalan.', 409);
        try {
            @set_time_limit(600);
            $name = 'smdr-' . date('Ymd-His') . "-$kind-" . bin2hex(random_bytes(4)) . '.json.gz';
            $path = self::dir() . "/$name";
            $gz = @gzopen("$path.tmp", 'wb6');
            if (!$gz) throw new ApiError('Folder storage/backups tidak dapat ditulis.', 500);
            $h = hash_init('sha256');
            $put = function (string $l) use ($gz, $h) { hash_update($h, $l); if (gzwrite($gz, $l) !== strlen($l)) throw new ApiError('Disk penuh saat menulis backup.', 500); };
            $counts = [];
            Db::pdo()->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            Db::tx(function () use ($put, &$counts, $kind, $by) {
                foreach (array_merge(self::DATA, self::LOGS) as $t) $counts[$t] = (int) Db::val("SELECT COUNT(*) FROM `$t`");
                $put(jenc(['app' => 'smdr-pabx', 'format' => 1, 'version' => APP_VERSION, 'created_at' => now(), 'kind' => $kind, 'by' => $by, 'counts' => $counts]) . "\n");
                foreach (array_merge(self::DATA, self::LOGS) as $t) {
                    $pk = ['settings' => '`key`', 'sessions' => 'sid'][$t] ?? 'id';
                    $last = null;
                    while (true) {      // baca bertahap agar memori tetap kecil
                        $rows = Db::all("SELECT * FROM `$t`" . ($last !== null ? " WHERE $pk > ?" : '') . " ORDER BY $pk LIMIT " . ($t === 'trash_rows' ? 20 : 1000), $last !== null ? [$last] : []);
                        if (!$rows) break;
                        foreach ($rows as $r) $put(jenc([$t, $r]) . "\n");
                        $last = end($rows)[trim($pk, '`')];
                    }
                }
            });
            gzwrite($gz, jenc(['end' => true, 'sha256' => hash_final($h)]) . "\n");
            gzclose($gz);
            self::inspect("$path.tmp");     // pastikan berkas benar-benar terbaca kembali
            rename("$path.tmp", $path);
            $mirror = (string) cfg('backup_mirror', '');
            if ($mirror !== '') @copy($path, rtrim($mirror, '/\\') . "/$name");
            return ['name' => $name, 'size' => filesize($path), 'rows' => array_sum($counts), 'mirror' => $mirror !== '' ? is_file(rtrim($mirror, '/\\') . "/$name") : null];
        } finally {
            if (isset($path) && is_file("$path.tmp")) @unlink("$path.tmp");
            Db::unlock('backup');
        }
    }

    public static function path(string $name): string
    {
        if (!preg_match(self::NAME, $name) || !is_file($p = self::dir() . "/$name")) throw new ApiError('Berkas backup tidak ditemukan.', 404);
        return $p;
    }

    public static function meta(string $path): ?array
    {
        $g = @gzopen($path, 'rb');
        $m = $g ? json_decode((string) gzgets($g, 100000), true) : null;
        if ($g) gzclose($g);
        return is_array($m) && ($m['app'] ?? '') === 'smdr-pabx' ? $m : null;
    }

    public static function list(): array
    {
        $o = [];
        foreach (glob(self::dir() . '/smdr-*.json.gz') ?: [] as $f) {
            $m = self::meta($f);
            $n = basename($f);
            preg_match('/^smdr-\d{8}-\d{6}-(\w+)-/', $n, $k);
            $o[] = ['name' => $n, 'size' => filesize($f), 'kind' => $k[1] ?? '?', 'created_at' => $m['created_at'] ?? date('Y-m-d H:i:s', filemtime($f)), 'stored_at' => date('Y-m-d H:i:s', filemtime($f)), 'by' => $m['by'] ?? null, 'calls' => $m['counts']['calls'] ?? null, 'rows' => $m ? array_sum($m['counts']) : null, 'valid' => (bool) $m];
        }
        usort($o, fn($a, $b) => strcmp($b['name'], $a['name']));
        return $o;
    }

    /** Periksa seluruh berkas (format, jumlah baris, checksum) tanpa menyentuh database. */
    public static function inspect(string $path): array
    {
        $bad = fn($w) => new ApiError("Berkas backup tidak valid: $w.", 422, 'backup');
        $g = @gzopen($path, 'rb');
        if (!$g) throw $bad('tidak dapat dibuka');
        try {
            $first = (string) gzgets($g);
            $m = json_decode($first, true);
            if (!is_array($m) || ($m['app'] ?? '') !== 'smdr-pabx' || ($m['format'] ?? 0) !== 1) throw $bad('bukan backup SMDR PABX');
            $h = hash_init('sha256'); hash_update($h, $first);
            $seen = []; $end = null; $ok = array_merge(self::DATA, self::LOGS);
            while (($l = gzgets($g)) !== false) {
                $r = json_decode($l, true);
                if (is_array($r) && isset($r['end'])) { $end = $r; break; }
                if (!is_array($r) || !isset($r[0], $r[1]) || !in_array($r[0], $ok, true) || !is_array($r[1])) throw $bad('isi rusak');
                hash_update($h, $l);
                $seen[$r[0]] = ($seen[$r[0]] ?? 0) + 1;
            }
            if (!$end) throw $bad('berkas terpotong');
            if (!hash_equals((string) ($end['sha256'] ?? ''), hash_final($h))) throw $bad('checksum tidak cocok');
            foreach ($m['counts'] as $t => $n) if (($seen[$t] ?? 0) !== $n) throw $bad("jumlah baris $t tidak cocok");
            return $m;
        } finally {
            gzclose($g);
        }
    }

    public static function restore(string $path): array
    {
        @set_time_limit(900);
        $m = self::inspect($path);
        if (empty($m['counts']['users'])) throw new ApiError('Backup tidak memuat pengguna, restore dibatalkan.', 422);
        if (!Db::lock('import', 10)) throw new ApiError('Impor sedang berjalan. Coba lagi.', 409);
        try {
            $safety = self::create('prarestore', Auth::$user['username'] ?? 'sistem');
            $cols = [];
            foreach (array_merge(self::DATA, self::LOGS) as $t) $cols[$t] = array_flip(array_column(Db::all("SHOW COLUMNS FROM `$t`"), 'Field'));
            Db::tx(function () use ($path, $cols) {
                foreach (array_reverse(self::DATA) as $t) Db::q("DELETE FROM `$t`");
                $g = gzopen($path, 'rb'); gzgets($g);
                $buf = []; $size = 0; $cur = null; $keys = null;
                $flush = function () use (&$buf, &$size, &$cur, &$keys) {
                    if (!$buf) return;
                    $log = in_array($cur, self::LOGS, true);
                    $c = '`' . implode('`,`', $keys) . '`';
                    Db::q(($log ? 'INSERT IGNORE' : 'INSERT') . " INTO `$cur` ($c) VALUES " . implode(',', array_fill(0, count($buf), '(' . Db::in($keys) . ')')), array_merge(...$buf));
                    $buf = []; $size = 0;
                };
                while (($l = gzgets($g)) !== false) {
                    $r = json_decode($l, true);
                    if (isset($r['end'])) break;
                    [$t, $row] = $r;
                    $row = array_intersect_key($row, $cols[$t]);
                    if ($t === 'login_attempts') continue;                                        // hanya arsip; tidak punya kunci unik untuk digabung
                    if (in_array($t, ['audit_logs', 'anomalies'], true)) unset($row['id']);       // digabung berdasarkan uid
                    if ($t === 'sessions' && empty($row['revoked_at'])) { $row['revoked_at'] = now(); $row['revoke_reason'] = 'Dipulihkan dari backup'; }
                    $k = array_keys($row);
                    if ($t !== $cur || $k !== $keys || count($buf) >= 200 || $size + strlen($l) > 400000) { $flush(); $cur = $t; $keys = $k; }
                    $buf[] = array_values($row); $size += strlen($l);     // jaga di bawah max_allowed_packet 1 MB bawaan XAMPP
                }
                $flush();
                gzclose($g);
                if (!Db::val('SELECT COUNT(*) FROM users u JOIN roles r ON r.id=u.role_id WHERE r.is_super=1 AND u.is_active=1')) throw new ApiError('Backup tidak memuat Super Admin aktif, restore dibatalkan.', 422);
            });
            Db::resetSettings();
            Schema::migrate();       // backup versi lama: lengkapi tarif dan hitung ulang biaya
            Trash::reconcile();
            return ['meta' => $m, 'safety' => $safety['name']];
        } finally {
            Db::unlock('import');
        }
    }

    public static function auto(): ?array
    {
        if (Db::setting('backup_auto') !== '1') return null;
        $today = 'smdr-' . date('Ymd') . '-';
        foreach (glob(self::dir() . "/$today*-auto-*.json.gz") ?: [] as $_) return null;
        $r = self::create('auto', 'otomatis');
        Audit::log('BACKUP', 'backup', "Backup harian otomatis: {$r['name']} ({$r['rows']} baris)", null, null, null, 'otomatis');
        $limit = time() - 86400 * (int) Db::setting('backup_keep_days');
        foreach (glob(self::dir() . '/smdr-*-auto-*.json.gz') ?: [] as $f) if (filemtime($f) < $limit) @unlink($f);
        return $r;
    }

    /** Ekspor .sql (hanya untuk phpMyAdmin/arsip; aplikasi tidak pernah menjalankan berkas SQL). */
    public static function sql(): void
    {
        @set_time_limit(600);
        header('Content-Type: application/sql; charset=utf-8');
        header('Cache-Control: no-store');
        header('Content-Disposition: attachment; filename="smdr-' . date('Ymd-His') . '.sql"');
        echo "-- SMDR PABX v2, " . now() . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n";
        foreach (array_merge(self::DATA, self::LOGS) as $t) {
            echo "\nDROP TABLE IF EXISTS `$t`;\n" . Db::row("SHOW CREATE TABLE `$t`")['Create Table'] . ";\n";
            $st = Db::q("SELECT * FROM `$t`");
            while ($r = $st->fetch()) echo "INSERT INTO `$t` VALUES (" . implode(',', array_map(fn($v) => $v === null ? 'NULL' : Db::pdo()->quote((string) $v), $r)) . ");\n";
        }
        echo "SET FOREIGN_KEY_CHECKS=1;\n";
        exit;
    }
}
