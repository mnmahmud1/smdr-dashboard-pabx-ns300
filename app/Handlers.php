<?php
class Handlers
{
    /** rute => [metode, hak akses|null, fungsi]. null = cukup login. */
    public static function routes(): array
    {
        $r = [
            'auth.logout' => ['POST', null, 'logout'], 'auth.password' => ['POST', null, 'password'], 'auth.me' => ['GET', null, 'me'],
            'system.tick' => ['POST', null, 'tick'], 'lookups' => ['GET', null, 'lookups'],
            'drafts.get' => ['GET', null, 'draftGet'], 'drafts.save' => ['POST', null, 'draftSave'], 'drafts.delete' => ['POST', null, 'draftDelete'],
            'dashboard.data' => ['GET', 'dashboard.read', 'dashboard'],
            'import.open' => ['GET', 'import.read', 'importOpen'], 'import.preview' => ['POST', 'import.create', 'importPreview'], 'import.commit' => ['POST', 'import.create', 'importCommit'],
            'import.legacy' => ['POST', 'import.create', 'importLegacy'], 'import.batches' => ['GET', 'import.read', 'batches'], 'import.raw' => ['GET', 'import.read', 'batchRaw'], 'import.undo' => ['POST', 'import.delete', 'batchUndo'],
            'calls.list' => ['GET', 'calls.read', 'calls'], 'calls.save' => ['POST', 'calls.update', 'callSave'], 'calls.delete' => ['POST', 'calls.delete', 'callDelete'], 'calls.export' => ['GET', 'calls.export', 'callExport'],
            'reports.ext' => ['GET', 'reports.read', 'reportExt'], 'reports.extlist' => ['GET', 'reports.read', 'reportExtList'], 'reports.extexport' => ['GET', 'reports.export', 'reportExtExport'], 'reports.extlistexport' => ['GET', 'reports.export', 'reportExtListExport'],
            'reports.marklist' => ['GET', 'reports.read', 'reportMarkList'], 'reports.marklistexport' => ['GET', 'reports.export', 'reportMarkListExport'], 'reports.mark' => ['GET', 'reports.read', 'reportMark'], 'reports.markexport' => ['GET', 'reports.export', 'reportMarkExport'],
            'tariffs.info' => ['GET', 'tariffs.read', 'tariffInfo'], 'tariffs.check' => ['GET', 'tariffs.read', 'tariffCheck'],
            'lines.status' => ['POST', 'lines.update', 'lineStatus'], 'lines.log' => ['GET', 'lines.read', 'lineLog'],
            'stats.widget' => ['GET', 'stats.read', 'stats'], 'reports.data' => ['GET', 'reports.read', 'report'], 'reports.last' => ['GET', 'reports.read', 'reportLast'],
            'audit.list' => ['GET', 'audit.read', 'audit'], 'audit.export' => ['GET', 'audit.export', 'auditExport'],
            'access.sessions' => ['GET', 'access.read', 'sessions'], 'access.attempts' => ['GET', 'access.read', 'attempts'], 'access.locks' => ['GET', 'access.read', 'locks'], 'access.blocks' => ['GET', 'access.read', 'blocks'],
            'access.revoke' => ['POST', 'access.update', 'sessionRevoke'], 'access.unlock' => ['POST', 'access.update', 'unlock'], 'access.block' => ['POST', 'access.update', 'block'], 'access.unblock' => ['POST', 'access.update', 'unblock'],
            'anomalies.list' => ['GET', 'anomalies.read', 'anomalies'], 'anomalies.save' => ['POST', 'anomalies.update', 'anomalySave'],
            'backup.list' => ['GET', 'backup.read', 'backups'], 'backup.create' => ['POST', 'backup.create', 'backupCreate'], 'backup.download' => ['GET', 'backup.export', 'backupDownload'], 'backup.sql' => ['GET', 'backup.export', 'backupSql'],
            'backup.upload' => ['POST', 'backup.update', 'backupUpload'], 'backup.restore' => ['POST', 'backup.update', 'backupRestore'], 'backup.delete' => ['POST', 'backup.delete', 'backupDelete'],
            'trash.info' => ['GET', 'trash.read', 'trashInfo'], 'trash.list' => ['GET', 'trash.read', 'trashList'], 'trash.view' => ['GET', 'trash.read', 'trashView'], 'trash.restore' => ['POST', 'trash.update', 'trashRestore'], 'trash.purge' => ['POST', 'trash.delete', 'trashPurge'], 'trash.empty' => ['POST', 'trash.delete', 'trashEmpty'],
            'settings.get' => ['GET', 'settings.read', 'settings'], 'settings.save' => ['POST', 'settings.update', 'settingsSave'],
        ];
        foreach (['employees', 'lines', 'speeddial', 'users', 'roles'] as $m) {
            $r["$m.list"] = ['GET', "$m.read", 'crudList', $m];
            $r["$m.save"] = ['POST', null, 'crudSave', $m];      // create/update diperiksa di dalam
            $r["$m.delete"] = ['POST', "$m.delete", 'crudDelete', $m];
            if (in_array('export', Schema::MODULES[$m][1])) $r["$m.export"] = ['GET', "$m.export", 'crudExport', $m];
        }
        foreach (['tariffrules', 'tariffsli', 'areas', 'holidays'] as $m) {
            $r["$m.list"] = ['GET', 'tariffs.read', 'crudList', $m];
            $r["$m.save"] = ['POST', null, 'crudSave', $m];
            if ($m !== 'tariffrules') $r["$m.delete"] = ['POST', 'tariffs.delete', 'crudDelete', $m];
        }
        return $r;
    }

    // ---------- Sesi ----------
    public static function me(): array { return Auth::me(); }
    public static function logout(): array
    {
        Audit::log('LOGOUT', 'auth', 'Logout');
        Auth::revoke(Auth::$session['sid'], 'Logout');
        Auth::clear();
        return [];
    }
    public static function password(array $in): array
    {
        Auth::confirm(self::str($in, 'confirm_password'));
        $p = self::str($in, 'password');
        Auth::checkPassword($p, Auth::$user['username']);
        if (password_verify($p, Auth::$user['password_hash'])) throw new ApiError('Password baru harus berbeda dari yang lama.', 422, 'validation', ['fields' => ['password' => 'Harus berbeda dari password lama']]);
        Db::update('users', ['password_hash' => Auth::hash($p), 'must_change_password' => 0, 'password_changed_at' => now(), 'updated_at' => now(), 'updated_by' => Auth::$user['username']], 'id=?', [Auth::$user['id']]);
        Auth::revokeUser((int) Auth::$user['id'], 'Password diganti', Auth::$session['sid']);
        Audit::log('UPDATE', 'auth', 'Mengganti password sendiri', Auth::$user['id']);
        return [];
    }
    public static function tick(): array
    {
        $b = null; $err = null;
        try { $b = Backup::auto(); } catch (Throwable $e) { error_log('Backup otomatis gagal: ' . $e->getMessage()); $err = 'Backup harian gagal. Periksa ruang disk dan izin folder storage/backups.'; }
        try { Trash::expire(); } catch (Throwable $e) { error_log('Pembersihan Recycle Bin gagal: ' . $e->getMessage()); }
        return ['backup' => $b['name'] ?? null, 'backup_error' => Auth::can('backup', 'read') ? $err : null, 'anomalies' => Auth::can('anomalies', 'read') ? (int) Db::val("SELECT COUNT(*) FROM anomalies WHERE status='baru' AND severity IN ('medium','high','critical')") : 0];
    }
    public static function lookups(): array
    {
        $o = ['co' => array_column(Db::all('SELECT co, name FROM co_lines ORDER BY co'), 'name', 'co'), 'co_down' => array_column(Db::all("SELECT co, status, status_note, status_since, status_eta FROM co_lines WHERE status<>'aktif'"), null, 'co')];
        if (Auth::can('employees', 'read') || Auth::can('calls', 'read')) $o['ext'] = Db::all("SELECT x.ext, GROUP_CONCAT(e.name SEPARATOR ', ') name FROM (SELECT DISTINCT ext FROM calls UNION SELECT DISTINCT ext FROM employees WHERE ext IS NOT NULL) x LEFT JOIN employees e ON e.ext=x.ext AND e.is_active=1 GROUP BY x.ext ORDER BY x.ext");
        if (Auth::can('users', 'read')) $o['roles'] = Db::all('SELECT id, name, is_super FROM roles ORDER BY is_super DESC, name');
        if (Auth::can('employees', 'read')) $o['departments'] = Db::q("SELECT DISTINCT department FROM employees WHERE department IS NOT NULL AND department<>'' ORDER BY department")->fetchAll(PDO::FETCH_COLUMN);
        $o['marks'] = Db::all('SELECT id,label,number,purpose FROM speed_dials ORDER BY label');
        // Saluran yang hampir selalu kosong nomor penelepon: Caller ID tidak sampai ke PABX lewat saluran itu.
        $o['co_nocid'] = array_column(Db::all("SELECT co, COUNT(*) total, SUM(number IS NULL AND label IS NULL) blank FROM calls WHERE direction='in' AND co IS NOT NULL GROUP BY co HAVING total>=3 AND blank>=total*0.8"), null, 'co');
        $o['modules'] = array_map(fn($m) => ['label' => $m[0], 'actions' => $m[1]], Schema::MODULES);
        $o['ext_digits'] = (int) Db::setting('ext_digits');
        return $o;
    }

    // ---------- Draf otomatis ----------
    private static function draftKey(array $in): string
    {
        $k = self::str($in, 'key');
        if (!preg_match('/^[\w:.-]{1,80}$/', $k)) throw new ApiError('Kunci draf tidak valid.', 422);
        return $k;
    }
    public static function draftGet(array $in): array
    {
        $d = Db::row('SELECT payload, updated_at FROM drafts WHERE user_id=? AND form_key=?', [Auth::$user['id'], self::draftKey($in)]);
        return ['draft' => $d ? ['data' => json_decode($d['payload'], true), 'updated_at' => $d['updated_at']] : null];
    }
    public static function draftSave(array $in): array
    {
        $d = $in['data'] ?? null;
        if (!is_array($d)) throw new ApiError('Draf kosong.', 422);
        array_walk($d, function ($v, $k) use (&$d) { if (is_string($k) && stripos($k, 'password') !== false) unset($d[$k]); });
        $j = jenc($d);
        if (strlen($j) > 700000) throw new ApiError('Isian terlalu besar untuk disimpan sebagai draf.', 413, 'draft_too_big');
        Db::q('REPLACE INTO drafts VALUES (?,?,?,?)', [Auth::$user['id'], self::draftKey($in), $j, now()]);
        return ['updated_at' => now()];
    }
    public static function draftDelete(array $in): array
    {
        Db::q('DELETE FROM drafts WHERE user_id=? AND form_key=?', [Auth::$user['id'], self::draftKey($in)]);
        return [];
    }

    // ---------- Dashboard ----------
    public static function dashboard(array $in): array
    {
        $part = self::str($in, 'part');
        $month = date('Y-m-01');
        $last = Db::val('SELECT MAX(call_at) FROM calls');
        if ($last && $last < $month) $month = substr($last, 0, 7) . '-01';     // tampilkan bulan terakhir yang ada datanya
        $rng = ['start' => $month, 'end' => date('Y-m-t', strtotime($month))];
        switch ($part) {
            case 'cards':
                Audit::read('dashboard', 'Dashboard');
                $p = date('Y-m-01', strtotime("$month -1 month"));
                return ['month' => $month, 'now' => Stats::widget('cards', $rng), 'prev' => Stats::widget('cards', ['start' => $p, 'end' => date('Y-m-t', strtotime($p))]), 'prev_month' => $p];
            case 'year': return Stats::widget('year', []);
            case 'recent': return ['rows' => Db::all('SELECT ' . Calls::table()['select'] . ' FROM calls c ORDER BY c.call_at DESC, c.id DESC LIMIT 8')];
            case 'info':
                $o = ['co_down' => Db::all("SELECT co, name, status, status_note, status_since, status_eta FROM co_lines WHERE status<>'aktif' ORDER BY co"), 'last_import' => Db::row("SELECT id, imported, date_from, date_to, created_at, created_by FROM import_batches WHERE status='aktif' ORDER BY id DESC LIMIT 1")];
                if (Auth::can('anomalies', 'read')) $o['anomalies'] = Db::all("SELECT id, severity, title, ip, last_at FROM anomalies WHERE status='baru' ORDER BY last_at DESC LIMIT 4");
                if (Auth::can('backup', 'read')) $o['last_backup'] = Backup::list()[0] ?? false;
                return $o;
        }
        throw new ApiError('Bagian tidak dikenal.', 404);
    }

    // ---------- Impor ----------
    public static function importOpen(): array
    {
        Audit::read('import', 'Impor SMDR');
        $legacy = null;
        try {
            $db = (string) cfg('legacy_db');
            if (preg_match('/^\w+$/', $db)) $legacy = (int) Db::val("SELECT COUNT(*) FROM `$db`.call_history");
        } catch (PDOException $_e) {}
        return ['legacy' => $legacy, 'legacy_db' => cfg('legacy_db')];
    }
    private static function text(array $in): string
    {
        $t = $in['text'] ?? '';
        if (!is_string($t) || trim($t) === '') throw new ApiError('Belum ada data untuk diproses.', 422);
        if (strlen($t) > 8 * 1048576) throw new ApiError('Teks melebihi 8 MB. Bagi menjadi beberapa bagian.', 413);
        return $t;
    }
    public static function importPreview(array $in): array
    {
        $rows = Parser::markDuplicates(Parser::parse(self::text($in)));
        foreach ($rows as &$r) unset($r['row_hash'], $r['row_seq']);
        return ['rows' => $rows];
    }
    /** Pengecekan duplikat dan penyimpanan berada dalam satu kunci, agar dua impor bersamaan tidak menggandakan data. */
    private static function importLocked(callable $fn): array
    {
        if (!Db::lock('import', 15)) throw new ApiError('Impor lain sedang berjalan. Coba lagi sebentar.', 409);
        try { return $fn(); } finally { Db::unlock('import'); }
    }
    public static function importCommit(array $in): array { return self::importLocked(fn() => self::doCommit($in)); }
    public static function importLegacy(array $in): array { return self::importLocked(fn() => self::doLegacy($in)); }
    private static function doCommit(array $in): array
    {
        $text = self::text($in);
        $inc = array_flip(array_filter((array) ($in['include'] ?? []), 'is_int'));
        $exc = array_flip(array_filter((array) ($in['exclude'] ?? []), 'is_int'));
        $all = Parser::markDuplicates(Parser::parse($text));
        $rows = array_values(array_filter($all, fn($r) => isset($r['direction']) && (($r['status'] === 'ok' && !$r['dup'] && !isset($exc[$r['line']])) || isset($inc[$r['line']]))));
        if (!$rows) throw new ApiError('Tidak ada baris baru yang dapat disimpan.', 422);
        if (isset($in['expected']) && (int) $in['expected'] !== count($rows)) throw new ApiError('Data di server berubah sejak preview dibuat. Preview dimuat ulang, silakan periksa kembali.', 409, 'stale');
        $dup = count(array_filter($all, fn($r) => !empty($r['dup']) && !isset($inc[$r['line']])));
        $ign = count(array_filter($all, fn($r) => $r['status'] === 'ignored'));
        $src = in_array($in['source'] ?? '', ['paste', 'file'], true) ? $in['source'] : 'paste';
        $res = Parser::commit($rows, ['source' => $src, 'filename' => mb_substr(self::str($in, 'filename'), 0, 255) ?: null, 'total_lines' => count($all), 'duplicates' => $dup, 'ignored' => $ign, 'skipped' => count($all) - count($rows) - $dup - $ign], strlen($text) < 700000 ? Parser::clean($text) : null);
        Db::q("DELETE FROM drafts WHERE user_id=? AND form_key='import'", [Auth::$user['id']]);
        Audit::log('CREATE', 'import', "Impor SMDR #{$res['batch_id']}: {$res['imported']} panggilan ({$res['date_from']} s.d. {$res['date_to']})", $res['batch_id']);
        return $res;
    }
    private static function doLegacy(array $in): array
    {
        $db = (string) cfg('legacy_db');
        if (!preg_match('/^\w+$/', $db)) throw new ApiError('Nama database lama di config.php tidak valid.', 422);
        try { $src = Db::all("SELECT id,type,date,time,ext,co,dialed_number,ring_time,duration,cd FROM `$db`.call_history ORDER BY id"); }
        catch (PDOException $_e) { throw new ApiError("Database lama \"$db\" tidak ditemukan.", 404); }
        $area = (string) Db::setting('local_area_code');
        $rows = []; $bad = 0;
        foreach ($src as $s) { if ($r = Parser::legacy($s, $area)) $rows[] = $r + ['raw' => null]; else $bad++; }
        $rows = Parser::markDuplicates($rows);
        $new = array_values(array_filter($rows, fn($r) => !$r['dup']));
        $n = fn($d) => count(array_filter($new, fn($r) => $r['direction'] === $d));
        $sum = ['total' => count($src), 'new' => count($new), 'duplicates' => count($rows) - count($new), 'invalid' => $bad, 'internal' => $n('internal'), 'in' => $n('in'), 'out' => $n('out'), 'sample' => array_slice(array_map(function ($r) { unset($r['row_hash'], $r['row_seq']); return $r; }, $new), 0, 10)];
        if (empty($in['commit'])) return $sum;
        if (!$new) throw new ApiError('Semua data lama sudah ada di aplikasi ini.', 422);
        $res = Parser::commit($new, ['source' => 'legacy', 'filename' => "database $db", 'total_lines' => count($src), 'duplicates' => $sum['duplicates'], 'ignored' => 0, 'skipped' => $bad], null);
        Audit::log('CREATE', 'import', "Impor dari aplikasi lama #{$res['batch_id']}: {$res['imported']} panggilan", $res['batch_id']);
        return $res;
    }
    public static function batches(array $in): array
    {
        if (empty($in['quiet'])) Audit::read('import', 'Impor SMDR');
        return Table::page(['select' => 'b.id,b.source,b.filename,b.total_lines,b.imported,b.duplicates,b.ignored,b.skipped,b.date_from,b.date_to,b.status,b.created_by,b.created_at,b.updated_at,b.updated_by,(b.raw_text IS NOT NULL) has_raw,(SELECT COUNT(*) FROM calls c WHERE c.batch_id=b.id) remaining', 'from' => 'import_batches b', 'search' => ['b.filename', 'b.created_by', 'b.id'],
            'sort' => ['id' => 'b.id', 'imported' => 'b.imported', 'date_from' => 'b.date_from', 'created_at' => 'b.created_at'], 'default' => 'b.id DESC', 'filters' => ['source' => 'b.source=?', 'status' => 'b.status=?'] + Table::range('b.created_at')], $in);
    }
    public static function batchRaw(array $in): array
    {
        $b = or_fail(Db::row('SELECT id, filename, raw_text, created_at FROM import_batches WHERE id=?', [(int) ($in['id'] ?? 0)]), new ApiError('Data tidak ditemukan.', 404));
        Audit::log('READ', 'import', "Melihat teks asli impor #{$b['id']}", $b['id']);
        return $b;
    }
    public static function batchUndo(array $in): array
    {
        $id = (int) ($in['id'] ?? 0);
        return Db::tx(function () use ($id) {
            $b = or_fail(Db::row("SELECT * FROM import_batches WHERE id=? AND status='aktif' FOR UPDATE", [$id]), new ApiError('Impor ini tidak ada atau sudah dibatalkan.', 404));
            $bin = null; $last = 0;
            while ($rows = Db::all('SELECT * FROM calls WHERE batch_id=? AND id>? ORDER BY id LIMIT 1000', [$id, $last])) {
                $bin = $bin ?? Trash::open('import', "Impor #$id", ($b['filename'] ?: 'Tempel teks') . ' · ' . date('d/m/Y', strtotime($b['date_from'])) . ' – ' . date('d/m/Y', strtotime($b['date_to'])), $id);
                Trash::add($bin, Trash::twins($rows));
                $last = end($rows)['id'];
            }
            $n = Db::q('DELETE FROM calls WHERE batch_id=?', [$id])->rowCount();
            Db::update('import_batches', ['status' => 'batal', 'updated_at' => now(), 'updated_by' => Auth::$user['username']], 'id=?', [$id]);
            Audit::log('DELETE', 'import', "Membatalkan impor #$id: $n panggilan dihapus", $id, ['imported' => $b['imported'], 'date_from' => $b['date_from'], 'date_to' => $b['date_to']]);
            return ['deleted' => $n];
        });
    }

    // ---------- Panggilan ----------
    public static function calls(array $in): array
    {
        Audit::read('calls', 'Riwayat Panggilan');
        return Table::page(Calls::table(), $in);
    }
    public static function callSave(array $in): array
    {
        $d = self::validate($in, ['direction' => ['Arah', true, 10, ['internal', 'in', 'out']], 'call_at' => ['Waktu', true, 19], 'ext' => ['Ekstensi', true, 10, '/^\d{2,5}$/'], 'co' => ['CO', false, 5, '/^\d{1,2}$/'], 'number' => ['Nomor', false, 60, '/^[0-9A-Za-z*#+\-]+$/'], 'ring_sec' => ['Dering', false, 6, '/^\d+$/'], 'duration_sec' => ['Durasi', false, 6, '/^\d+$/'], 'cd' => ['Status', false, 2, ['TR', 'NA']], 'label' => ['Tanda speed dial', false, 40], 'note' => ['Catatan', false, 255]]);
        $t = DateTime::createFromFormat('Y-m-d H:i:s', str_replace('T', ' ', strlen($d['call_at']) === 16 ? $d['call_at'] . ':00' : $d['call_at']));
        if (!$t) throw self::invalid(['call_at' => 'Waktu tidak valid']);
        $d['call_at'] = $t->format('Y-m-d H:i:s');
        if ($d['direction'] === 'internal') { $d['co'] = $d['ring_sec'] = $d['duration_sec'] = $d['cd'] = null; if (!$d['number']) throw self::invalid(['number' => 'Ekstensi tujuan wajib diisi']); }
        elseif (!$d['co']) throw self::invalid(['co' => 'CO wajib diisi untuk panggilan luar']);
        $d['missed'] = $d['cd'] === 'NA' ? 1 : 0;
        $d['category'] = $d['direction'] === 'out' ? Parser::category((string) $d['number'], (string) Db::setting('local_area_code')) : null;
        $d = Tariff::apply($d);
        if ($d['direction'] === 'internal') $d['label'] = null;
        return Db::tx(function () use ($in, $d) { $r = self::updateRow('calls', 'calls', $in, $d, fn($o) => "Mengubah panggilan {$o['call_at']} ekstensi {$o['ext']}"); Marks::sync(); return $r; });
    }
    public static function callDelete(array $in): array
    {
        $ids = self::ids($in);
        return Db::tx(function () use ($ids) {
            $rows = Db::all('SELECT * FROM calls WHERE id IN (' . Db::in($ids) . ')', $ids);
            foreach (Trash::twins($rows) as $r) Trash::put('calls', $r);
            Db::q('DELETE FROM calls WHERE id IN (' . Db::in($ids) . ')', $ids);
            foreach ($rows as $r) Audit::log('DELETE', 'calls', "Menghapus panggilan {$r['call_at']} ekstensi {$r['ext']}", $r['id'], $r);
            if (count($rows) >= 50) Anomaly::raise('hapus_massal', 'medium', 'Penghapusan data dalam jumlah besar', count($rows) . ' panggilan dihapus sekaligus.');
            return ['deleted' => count($rows)];
        });
    }
    private static function exported(string $m, string $what, array $in): void
    {
        $f = array_filter(array_diff_key($in, ['r' => 1, 'fmt' => 1, 'page' => 1, 'per' => 1]), fn($v) => $v !== '');
        Audit::log('EXPORT', $m, "Mengekspor $what (" . strtoupper(self::str($in, 'fmt') ?: 'csv') . ')', null, null, $f ?: null);
        if (Security::hit('export', 600) >= 15) Anomaly::raise('ekspor_massal', 'medium', 'Ekspor data berulang dalam waktu singkat', 'Lebih dari 15 ekspor dalam 10 menit.');
    }
    public static function callExport(array $in): void
    {
        self::exported('calls', 'riwayat panggilan', $in);
        Table::export(Calls::table(), $in, Calls::exportCols(), 'riwayat-panggilan', self::str($in, 'fmt'));
    }

    // ---------- Analitik ----------
    public static function stats(array $in): array
    {
        Audit::read('stats', 'Statistik');
        return Stats::widget(self::str($in, 'name'), $in);
    }
    public static function reportLast(): array { return ['last' => Db::val('SELECT MAX(call_at) FROM calls')]; }
    public static function report(array $in): array
    {
        Audit::read('reports', 'Laporan');
        $s = Table::date(self::str($in, 'start')); $e = Table::date(self::str($in, 'end'));
        if (!$s || !$e || $s > $e) throw new ApiError('Pilih rentang tanggal yang benar.', 422);
        $rng = ['start' => $s, 'end' => $e];
        $o = ['start' => $s, 'end' => $e, 'printed_at' => now(), 'ppn' => (int) Db::setting('tariff_ppn')];
        foreach (['cards', 'trend', 'topext', 'outcost', 'inext', 'dest', 'callers', 'co', 'category'] as $w) $o[$w] = Stats::widget($w, $rng);
        if (($in['detail'] ?? '1') === '1') {
            $o['rows'] = Db::all('SELECT ' . Calls::table()['select'] . " FROM calls c WHERE c.call_at BETWEEN ? AND ? ORDER BY c.call_at, c.id LIMIT 5000", ["$s 00:00:00", "$e 23:59:59"]);
        }
        return $o;
    }

    // ---------- Laporan per ekstensi ----------
    private static function period(array $in): array
    {
        $s = Table::date(self::str($in, 'start')); $e = Table::date(self::str($in, 'end'));
        if (!$s || !$e || $s > $e) throw new ApiError('Pilih rentang tanggal yang benar.', 422);
        return [$s, $e];
    }
    private static function extTable(string $s, string $e): array
    {
        $p = ["$s 00:00:00", "$e 23:59:59"];
        $sub = "SELECT z.ext, SUM(z.i_out) internal_out, SUM(z.i_in) internal_in, SUM(z.o) `out`, SUM(z.o_sec) out_sec, SUM(z.c) cost, SUM(z.a) `in`, SUM(z.a_sec) in_sec, SUM(z.m) missed, COUNT(*) total, MAX(z.at) last_at FROM (
            SELECT ext, direction='internal' i_out, 0 i_in, direction='out' o, IF(direction='out',COALESCE(duration_sec,0),0) o_sec, cost c, (direction='in' AND missed=0) a, IF(direction='in',COALESCE(duration_sec,0),0) a_sec, missed m, call_at at FROM calls WHERE call_at BETWEEN ? AND ?
            UNION ALL SELECT number, 0,1,0,0,0,0,0,0, call_at FROM calls WHERE direction='internal' AND number IS NOT NULL AND number<>ext AND call_at BETWEEN ? AND ?) z GROUP BY z.ext";
        return ['select' => "t.*,(SELECT GROUP_CONCAT(e.name SEPARATOR ', ') FROM employees e WHERE e.ext=t.ext AND e.is_active=1) name,(SELECT MAX(e.department) FROM employees e WHERE e.ext=t.ext AND e.is_active=1) department", 'from' => "($sub) t", 'params' => array_merge($p, $p),
            'search' => ['t.ext', "(SELECT GROUP_CONCAT(e.name,' ',COALESCE(e.department,'')) FROM employees e WHERE e.ext=t.ext)"], 'sort' => array_combine($k = ['ext', 'total', 'internal_out', 'internal_in', 'out', 'out_sec', 'in', 'missed', 'cost', 'last_at'], array_map(fn($x) => "t.`$x`", $k)), 'default' => 't.ext', 'filters' => []];
    }
    public static function reportExtList(array $in): array
    {
        Audit::read('reports', 'Laporan per Ekstensi');
        [$s, $e] = self::period($in);
        return Table::page(self::extTable($s, $e), $in);
    }
    public static function reportExtListExport(array $in): void
    {
        [$s, $e] = self::period($in);
        self::exported('reports', "rekap per ekstensi $s s.d. $e", $in);
        $i = fn($v) => (int) $v;
        Table::export(self::extTable($s, $e), $in, ['ext' => ['Ekstensi'], 'name' => ['Nama'], 'department' => ['Departemen'], 'total' => ['Total riwayat', $i], 'internal_out' => ['Internal keluar', $i], 'internal_in' => ['Internal masuk', $i], 'out' => ['Telepon keluar', $i], 'out_sec' => ['Durasi keluar (detik)', $i], 'in' => ['Telepon masuk dijawab', $i], 'in_sec' => ['Durasi masuk (detik)', $i], 'missed' => ['Tak terjawab', $i], 'cost' => ['Estimasi biaya (Rp)', fn($v) => round((float) $v, 2)], 'last_at' => ['Panggilan terakhir']], 'rekap-ekstensi', self::str($in, 'fmt'));
    }
    private static function extOf(array $in): string
    {
        $x = self::str($in, 'ext');
        if (!preg_match('/^\d{2,5}$/', $x)) throw new ApiError('Nomor ekstensi tidak valid.', 422);
        return $x;
    }
    public static function reportExt(array $in): array
    {
        [$s, $e] = self::period($in);
        $x = self::extOf($in);
        if (!empty($in['log'])) Audit::log('READ', 'reports', "Membuka laporan ekstensi $x, $s s.d. $e", $x);
        $r = ["$s 00:00:00", "$e 23:59:59"];
        $inv = "c.call_at BETWEEN ? AND ? AND (c.ext=? OR (c.direction='internal' AND c.number=?))";
        $p = array_merge($r, [$x, $x]);
        $o = ['ext' => $x, 'start' => $s, 'end' => $e, 'printed_at' => now(), 'ppn' => (int) Db::setting('tariff_ppn'), 'employees' => Db::all('SELECT name,nik,department,position,location FROM employees WHERE ext=? AND is_active=1 ORDER BY name', [$x])];
        $o['cards'] = Db::row("SELECT COUNT(*) total, COALESCE(SUM(c.direction='internal' AND c.ext=?),0) internal_out, COALESCE(SUM(c.direction='internal' AND c.ext<>?),0) internal_in, COALESCE(SUM(c.direction='out'),0) `out`, COALESCE(SUM(IF(c.direction='out',c.duration_sec,0)),0) out_sec, COALESCE(SUM(c.direction='in' AND c.missed=0),0) `in`, COALESCE(SUM(IF(c.direction='in',c.duration_sec,0)),0) in_sec, COALESCE(SUM(c.cd='TR' AND c.direction='in'),0) transfer, COALESCE(SUM(c.missed),0) missed, COALESCE(SUM(c.cost),0) cost, MAX(c.duration_sec) longest FROM calls c WHERE $inv", array_merge([$x, $x], $p));
        $o['trend'] = Stats::fill(Db::all("SELECT DATE(c.call_at) k, SUM(c.direction='internal') internal, SUM(c.direction='in') `in`, SUM(c.direction='out') `out` FROM calls c WHERE $inv GROUP BY k", $p), $s, $e);
        $w = "c.call_at BETWEEN ? AND ? AND c.ext=?"; $q = array_merge($r, [$x]);
        $o['dest'] = Db::all("SELECT c.number label, MAX(c.category) category, COUNT(*) total, SUM(c.duration_sec) sec, SUM(c.cost) cost FROM calls c WHERE $w AND c.direction='out' GROUP BY c.number ORDER BY cost DESC, total DESC LIMIT 10", $q);
        $o['callers'] = Db::all("SELECT COALESCE(s.number,c.number,c.label) label, MAX(s.label) mark, COUNT(*) total, SUM(c.missed) missed, SUM(c.duration_sec) sec FROM calls c LEFT JOIN speed_dials s ON s.id=c.mark_id WHERE $w AND c.direction='in' GROUP BY COALESCE(s.number,c.number,c.label) ORDER BY total DESC, sec DESC LIMIT 10", $q);
        $o['category'] = Db::all("SELECT c.category, COUNT(*) total, SUM(c.duration_sec) sec, SUM(c.cost) cost FROM calls c WHERE $w AND c.direction='out' GROUP BY c.category ORDER BY cost DESC", $q);
        $o['peers'] = Db::all("SELECT z.peer, SUM(z.o) made, SUM(1-z.o) received, COUNT(*) total,(SELECT GROUP_CONCAT(e.name SEPARATOR ', ') FROM employees e WHERE e.ext=z.peer AND e.is_active=1) name FROM (SELECT IF(c.ext=?,c.number,c.ext) peer, c.ext=? o FROM calls c WHERE $inv AND c.direction='internal') z GROUP BY z.peer ORDER BY total DESC LIMIT 10", array_merge([$x, $x], $p));
        $o['rows'] = Db::all('SELECT ' . Calls::table()['select'] . " FROM calls c WHERE $inv ORDER BY c.call_at, c.id LIMIT 5000", $p);
        return $o;
    }
    public static function reportExtExport(array $in): void
    {
        [$s, $e] = self::period($in);
        $x = self::extOf($in);
        self::exported('reports', "riwayat ekstensi $x, $s s.d. $e", $in);
        $t = Calls::table(); $t['default'] = 'c.call_at, c.id';
        Table::export($t, ['involve' => $x, 'start' => $s, 'end' => $e], Calls::exportCols(), "ekstensi-$x", self::str($in, 'fmt'));
    }

    // ---------- Laporan speed dial & marking ----------
    public static function reportMarkList(array $in): array
    {
        Audit::read('reports', 'Laporan Speed Dial & Marking');
        [$s, $e] = self::period($in);
        return Table::page(Marks::table($s, $e), $in);
    }
    public static function reportMarkListExport(array $in): void
    {
        [$s, $e] = self::period($in);
        self::exported('reports', "rekap speed dial $s s.d. $e", $in);
        $i = fn($v) => (int) $v;
        Table::export(Marks::table($s, $e), $in, ['label' => ['Nama tanda'], 'number' => ['Nomor', fn($v, $r) => $v . ($r['number_guess'] ? ' (perkiraan)' : '')], 'purpose' => ['Tujuan', fn($v) => Marks::PURPOSE[$v] ?? $v], 'route_ext' => ['Rute ekstensi'], 'freq' => ['Kali menelepon', $i], 'answered' => ['Dijawab', $i], 'missed' => ['Tak terjawab', $i], 'sec' => ['Durasi (detik)', $i], 'exts' => ['Diterima ekstensi'], 'off_route' => ['Di luar rute', $i], 'out' => ['Ditelepon kantor', $i], 'first_at' => ['Pertama'], 'last_at' => ['Terakhir'], 'note' => ['Catatan']], 'rekap-speed-dial', self::str($in, 'fmt'));
    }
    public static function reportMark(array $in): array
    {
        [$s, $e] = self::period($in);
        $r = Marks::report($s, $e, (int) self::str($in, 'id'), self::str($in, 'purpose'));
        Audit::log('READ', 'reports', 'Membuka laporan speed dial ' . ($r['mark'] ? "\"{$r['mark']['label']}\"" : 'gabungan') . ", $s s.d. $e", $r['mark']['id'] ?? null);
        return $r;
    }
    public static function reportMarkExport(array $in): void
    {
        [$s, $e] = self::period($in);
        $id = (int) self::str($in, 'id'); $p = self::str($in, 'purpose');
        self::exported('reports', "riwayat speed dial $s s.d. $e", $in);
        $t = Calls::table(); $t['default'] = 'c.call_at, c.id';
        Table::export($t, ['mark' => $id ? (string) $id : (isset(Marks::PURPOSE[$p]) ? $p : 'semua'), 'start' => $s, 'end' => $e], Calls::exportCols(), 'riwayat-speed-dial', self::str($in, 'fmt'));
    }

    // ---------- Tarif ----------
    public static function tariffInfo(): array
    {
        Audit::read('tariffs', 'Tarif Telepon');
        return ['untariffed' => (int) Db::val("SELECT COUNT(*) FROM calls WHERE direction='out' AND tariff LIKE 'Tanpa tarif:%'"), 'ppn' => (int) Db::setting('tariff_ppn'), 'sli_pulse' => (int) Db::setting('sli_pulse_sec'), 'updated' => Db::row('SELECT updated_at, updated_by FROM (SELECT updated_at, updated_by FROM tariff_rules UNION ALL SELECT updated_at, updated_by FROM tariff_sli UNION ALL SELECT updated_at, updated_by FROM tariff_areas UNION ALL SELECT updated_at, updated_by FROM holidays) x ORDER BY updated_at DESC LIMIT 1')];
    }
    public static function tariffCheck(array $in): array
    {
        $at = str_replace('T', ' ', self::str($in, 'at')); $n = self::str($in, 'number');
        if (!preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d/', $at) || !strtotime($at)) throw self::invalid(['at' => 'Waktu tidak valid']);
        if (!preg_match('/^[0-9*#+\-]{2,40}$/', $n)) throw self::invalid(['number' => 'Nomor tidak valid']);
        return Tariff::compute($n, $at, max(0, min(86400, (int) self::str($in, 'sec')))) + ['holiday' => Tariff::isHoliday(substr($at, 0, 10))];
    }

    // ---------- Status saluran CO ----------
    public const CO_STATUS = ['aktif' => 'Aktif', 'maintenance' => 'Maintenance', 'trouble' => 'Trouble', 'nonaktif' => 'Nonaktif'];
    public static function lineStatus(array $in): array
    {
        $d = self::validate($in, ['status' => ['Status', true, 12, array_keys(self::CO_STATUS)], 'status_note' => ['Keterangan', false, 255], 'status_since' => ['Sejak', false, 19], 'status_eta' => ['Perkiraan selesai', false, 10]]);
        $on = $d['status'] === 'aktif';
        if (!$on && !$d['status_note']) throw self::invalid(['status_note' => 'Keterangan gangguan wajib diisi']);
        $since = $d['status_since'] ? strtotime(str_replace('T', ' ', $d['status_since'])) : time();
        if (!$since || $since > time() + 60) throw self::invalid(['status_since' => 'Waktu mulai tidak valid']);
        if ($d['status_eta'] && !Table::date($d['status_eta'])) throw self::invalid(['status_eta' => 'Tanggal tidak valid']);
        $since = date('Y-m-d H:i:s', $since);
        return Db::tx(function () use ($in, $d, $on, $since) {
            $old = or_fail(Db::row('SELECT * FROM co_lines WHERE id=? FOR UPDATE', [(int) ($in['id'] ?? 0)]), new ApiError('Saluran tidak ditemukan.', 404));
            $by = Auth::$user['username'];
            $r = self::updateRow('co_lines', 'lines', $in, ['status' => $d['status'], 'status_note' => $on ? null : $d['status_note'], 'status_since' => $since, 'status_eta' => $on ? null : $d['status_eta']], fn($o) => "Mengubah status CO {$o['co']}: " . self::CO_STATUS[$o['status']] . ' menjadi ' . self::CO_STATUS[$d['status']]);
            $open = Db::row('SELECT * FROM co_status_log WHERE co=? AND ended_at IS NULL ORDER BY id DESC LIMIT 1', [$old['co']]);
            if ($open && $open['status'] === $d['status'] && !$on) Db::update('co_status_log', ['note' => $d['status_note'], 'started_at' => $since, 'updated_at' => now(), 'updated_by' => $by], 'id=?', [$open['id']]);
            else {
                if ($open) Db::update('co_status_log', ['ended_at' => max($since, $open['started_at']), 'note' => $on && $d['status_note'] ? mb_substr("{$open['note']} · Selesai: {$d['status_note']}", 0, 255) : $open['note'], 'updated_at' => now(), 'updated_by' => $by], 'id=?', [$open['id']]);
                if (!$on) Db::insert('co_status_log', ['co' => $old['co'], 'status' => $d['status'], 'note' => $d['status_note'], 'started_at' => $since, 'created_at' => now(), 'updated_at' => now(), 'updated_by' => $by]);
            }
            return $r;
        });
    }
    public static function lineLog(array $in): array
    {
        return Table::page(['select' => 'l.*, c.name, TIMESTAMPDIFF(MINUTE, l.started_at, COALESCE(l.ended_at, NOW())) minutes', 'from' => 'co_status_log l LEFT JOIN co_lines c ON c.co=l.co', 'search' => ['l.co', 'l.note', 'c.name'], 'sort' => ['co' => 'l.co', 'started_at' => 'l.started_at', 'ended_at' => 'l.ended_at', 'minutes' => 'minutes'], 'default' => 'l.started_at DESC, l.id DESC', 'filters' => ['co' => 'l.co=?', 'status' => 'l.status=?', 'open' => fn($v) => [$v === '1' ? 'l.ended_at IS NULL' : 'l.ended_at IS NOT NULL']] + Table::range('l.started_at')], $in);
    }

    // ---------- CRUD umum ----------
    private static function crud(string $m): array
    {
        $upd = ['updated_at' => ['Terakhir diubah'], 'updated_by' => ['Diubah oleh']];
        $yes = fn($v) => $v ? 'Ya' : 'Tidak';
        $hm = '/^(([01]\d|2[0-3]):[0-5]\d|24:00)$/'; $dec = '/^\d{1,8}([.,]\d{1,2})?$/';
        return [
            'tariffrules' => ['db' => 'tariff_rules', 'mod' => 'tariffs', 'label' => 'Tarif Telepon', 'one' => 'tarif', 'title' => 'kind', 'table' => ['select' => 't.*', 'from' => 'tariff_rules t', 'search' => ['t.kind', 't.note', 't.price', 't.time_from'], 'sort' => ['km_from' => 't.km_from', 'time_from' => 't.time_from', 'price' => 't.price', 'pulse_sec' => 't.pulse_sec', 'updated_at' => 't.updated_at'], 'default' => 't.id',
                    'filters' => ['kind' => 't.kind=?', 'days' => 't.days=?', 'zone' => fn($v) => ctype_digit($v) ? ['t.km_from=?', [$v]] : null]],
                'fields' => ['pulse_sec' => ['Durasi per pulsa', true, 4, '/^[1-9]\d{0,3}$/'], 'price' => ['Harga', true, 11, $dec], 'note' => ['Catatan', false, 200]]],
            'tariffsli' => ['db' => 'tariff_sli', 'mod' => 'tariffs', 'label' => 'Tarif Telepon', 'one' => 'tarif SLI', 'title' => 'name', 'table' => ['select' => 't.*', 'from' => 'tariff_sli t', 'search' => ['t.name', 't.prefixes'], 'sort' => ['grp' => 't.grp', 'name' => 't.name', 'price' => 't.price', 'updated_at' => 't.updated_at'], 'default' => 't.grp, t.id', 'filters' => ['grp' => 't.grp=?', 'active' => 't.is_active=?']],
                'fields' => ['grp' => ['Grup', true, 1, ['1', '2', '3', '4', '5', '6', '7']], 'name' => ['Tujuan', true, 100], 'prefixes' => ['Kode negara', true, 1000, '/^\d{1,15}(\s*,\s*\d{1,15})*$/'], 'price' => ['Tarif', true, 11, $dec], 'is_active' => ['Aktif', false, 1, 'bool']]],
            'speeddial' => ['db' => 'speed_dials', 'label' => 'Speed Dial & Marking', 'one' => 'speed dial', 'title' => 'label', 'table' => ['select' => "t.*,(SELECT COUNT(*) FROM calls c WHERE c.mark_id=t.id AND COALESCE(c.cd,'')<>'TR') calls,(SELECT MAX(c.call_at) FROM calls c WHERE c.mark_id=t.id) last_at", 'from' => 'speed_dials t', 'search' => ['t.label', 't.number', 't.route_ext', 't.note'], 'sort' => ['label' => 't.label', 'number' => 't.number', 'purpose' => 't.purpose', 'calls' => 'calls', 'last_at' => 'last_at', 'updated_at' => 't.updated_at'], 'default' => 't.label',
                    'filters' => ['purpose' => 't.purpose=?', 'active' => 't.is_active=?', 'auto' => 't.is_auto=?']],
                'fields' => ['label' => ['Nama tanda', true, 40], 'number' => ['Nomor', false, 30, '/^\+?\d{3,29}$/'], 'purpose' => ['Tujuan', true, 10, array_keys(Marks::PURPOSE)], 'route_ext' => ['Ekstensi tujuan', false, 10, '/^\d{2,5}$/'], 'note' => ['Catatan', false, 255], 'is_active' => ['Aktif', false, 1, 'bool']],
                'export' => ['label' => ['Nama tanda'], 'number' => ['Nomor'], 'purpose' => ['Tujuan', fn($v) => Marks::PURPOSE[$v] ?? $v], 'route_ext' => ['Rute ekstensi'], 'note' => ['Catatan'], 'is_active' => ['Aktif di PABX', $yes], 'calls' => ['Jumlah panggilan', fn($v) => (int) $v], 'last_at' => ['Panggilan terakhir']] + $upd],
            'areas' => ['db' => 'tariff_areas', 'mod' => 'tariffs', 'label' => 'Tarif Telepon', 'one' => 'jarak kode area', 'title' => 'prefix', 'table' => ['select' => 't.*', 'from' => 'tariff_areas t', 'search' => ['t.prefix', 't.name'], 'sort' => ['prefix' => 't.prefix', 'name' => 't.name', 'km' => 't.km', 'updated_at' => 't.updated_at'], 'default' => 't.prefix', 'filters' => []],
                'fields' => ['prefix' => ['Awalan nomor', true, 15, '/^0\d{1,14}$/'], 'name' => ['Wilayah', true, 100], 'km' => ['Jarak', true, 7, '/^\d{1,4}([.,]\d)?$/']]],
            'holidays' => ['mod' => 'tariffs', 'label' => 'Tarif Telepon', 'one' => 'hari libur', 'title' => 'hdate', 'table' => ['select' => 't.*', 'from' => 'holidays t', 'search' => ['t.name', 't.hdate'], 'sort' => ['hdate' => 't.hdate', 'name' => 't.name', 'updated_at' => 't.updated_at'], 'default' => 't.hdate DESC', 'filters' => ['year' => 'YEAR(t.hdate)=?']],
                'fields' => ['hdate' => ['Tanggal', true, 10, '/^\d{4}-\d\d-\d\d$/'], 'name' => ['Nama hari libur', true, 100]]],
            'employees' => ['label' => 'Daftar Karyawan', 'one' => 'karyawan', 'title' => 'name', 'table' => ['select' => 't.*', 'from' => 'employees t', 'search' => ['t.name', 't.nik', 't.ext', 't.department', 't.position', 't.location', 't.email'], 'sort' => array_combine($k = ['name', 'nik', 'ext', 'department', 'location', 'updated_at'], array_map(fn($x) => "t.$x", $k)), 'default' => 't.name, t.id',
                    'filters' => ['department' => 't.department=?', 'active' => 't.is_active=?', 'has_ext' => fn($v) => [$v === '1' ? "t.ext IS NOT NULL" : 't.ext IS NULL']]],
                'fields' => ['name' => ['Nama', true, 100], 'nik' => ['NIK', false, 30], 'ext' => ['Ekstensi', false, 10, '/^\d{2,5}$/'], 'department' => ['Departemen', false, 80], 'position' => ['Jabatan', false, 80], 'location' => ['Lokasi', false, 80], 'email' => ['Email', false, 150, 'email'], 'is_active' => ['Aktif', false, 1, 'bool'], 'note' => ['Catatan', false, 255]],
                'export' => ['name' => ['Nama'], 'nik' => ['NIK'], 'ext' => ['Ekstensi'], 'department' => ['Departemen'], 'position' => ['Jabatan'], 'location' => ['Lokasi'], 'email' => ['Email'], 'is_active' => ['Aktif', $yes], 'note' => ['Catatan']] + $upd],
            'lines' => ['db' => 'co_lines', 'label' => 'Saluran CO', 'one' => 'saluran CO', 'title' => 'co', 'table' => ['select' => 't.*,(SELECT COUNT(*) FROM calls c WHERE c.co=t.co) calls,(SELECT COUNT(*) FROM calls c WHERE c.co=t.co AND c.direction="in") calls_in,(SELECT COUNT(*) FROM calls c WHERE c.co=t.co AND c.direction="in" AND c.number IS NULL AND c.label IS NULL) blank_in', 'from' => 'co_lines t', 'search' => ['t.co', 't.number', 't.name', 't.detail'], 'sort' => ['co' => 't.co', 'number' => 't.number', 'name' => 't.name', 'status' => 't.status', 'calls' => 'calls', 'updated_at' => 't.updated_at'], 'default' => 't.co',
                    'filters' => ['status' => 't.status=?', 'direction' => 't.direction=?', 'external_call' => 't.external_call=?']],
                'fields' => ['co' => ['CO', true, 2, '/^\d{2}$/'], 'number' => ['Nomor', true, 30], 'name' => ['Nama', true, 120], 'detail' => ['Detail', false, 200], 'direction' => ['Arah', true, 5, ['in', 'out', 'both']], 'external_call' => ['External call', false, 1, 'bool']],
                'export' => ['co' => ['CO'], 'number' => ['Nomor'], 'name' => ['Nama'], 'detail' => ['Detail'], 'status' => ['Status', fn($v) => self::CO_STATUS[$v] ?? $v], 'status_note' => ['Keterangan status'], 'status_since' => ['Status sejak'], 'direction' => ['Arah', fn($v) => ['in' => 'Masuk', 'out' => 'Keluar', 'both' => 'Dua arah'][$v] ?? $v], 'external_call' => ['External call', $yes], 'calls' => ['Jumlah panggilan', fn($v) => (int) $v], 'calls_in' => ['Panggilan masuk', fn($v) => (int) $v], 'blank_in' => ['Masuk tanpa nomor penelepon', fn($v) => (int) $v]] + $upd],
            'users' => ['label' => 'Pengguna', 'one' => 'pengguna', 'title' => 'username', 'table' => ['select' => 't.id,t.username,t.name,t.email,t.role_id,r.name role_name,r.is_super,t.is_active,t.must_change_password,t.last_login_at,t.last_login_ip,t.created_at,t.updated_at,t.updated_by', 'from' => 'users t JOIN roles r ON r.id=t.role_id', 'search' => ['t.username', 't.name', 't.email'], 'sort' => ['username' => 't.username', 'name' => 't.name', 'role_name' => 'r.name', 'last_login_at' => 't.last_login_at', 'updated_at' => 't.updated_at'], 'default' => 't.name, t.id',
                    'filters' => ['role_id' => 't.role_id=?', 'active' => 't.is_active=?']],
                'fields' => ['username' => ['Username', true, 60, '/^[a-z0-9._-]{3,60}$/'], 'name' => ['Nama', true, 100], 'email' => ['Email', false, 150, 'email'], 'role_id' => ['Peran', true, 10, '/^\d+$/'], 'is_active' => ['Aktif', false, 1, 'bool'], 'must_change_password' => ['Wajib ganti password', false, 1, 'bool']]],
            'roles' => ['label' => 'Hak Akses', 'one' => 'peran', 'title' => 'name', 'table' => ['select' => 't.*,(SELECT COUNT(*) FROM users u WHERE u.role_id=t.id) users', 'from' => 'roles t', 'search' => ['t.name', 't.description'], 'sort' => ['name' => 't.name', 'users' => 'users', 'updated_at' => 't.updated_at'], 'default' => 't.is_super DESC, t.name', 'filters' => []],
                'fields' => ['name' => ['Nama peran', true, 60], 'description' => ['Keterangan', false, 200]]],
        ][$m];
    }
    public static function crudList(array $in, string $m): array
    {
        $c = self::crud($m);
        Audit::read($c['mod'] ?? $m, $c['label']);
        return Table::page($c['table'], $in);
    }
    public static function crudExport(array $in, string $m): void
    {
        $c = self::crud($m);
        self::exported($m, $c['label'], $in);
        Table::export($c['table'], $in, $c['export'], str_replace(' ', '-', strtolower($c['label'])), self::str($in, 'fmt'));
    }
    public static function crudSave(array $in, string $m): array
    {
        $c = self::crud($m);
        $id = (int) ($in['id'] ?? 0);
        $mod = $c['mod'] ?? $m;
        Auth::need($mod . ($id ? '.update' : '.create'));
        if ($m === 'tariffrules' && !$id) throw new ApiError('Baris tarif tidak dapat ditambah.', 422);
        if ($m === 'users') $in['username'] = mb_strtolower(trim(self::str($in, 'username')));
        $d = self::validate($in, $c['fields']);
        $tbl = $c['db'] ?? $m;
        foreach (['price', 'km'] as $k) if (isset($d[$k])) $d[$k] = str_replace(',', '.', $d[$k]);
        if ($m === 'tariffsli') $d['prefixes'] = preg_replace('/\s+/', '', $d['prefixes']);
        if ($m === 'holidays' && !Table::date($d['hdate'])) throw self::invalid(['hdate' => 'Tanggal tidak valid']);
        if ($mod === 'tariffs') return Db::tx(function () use ($in, $c, $m, $d, $id, $tbl) { $r = self::store($in, $c, $m, $d, $id, $tbl); $r['recalculated'] = Tariff::recalc(); return $r; });
        if ($m === 'speeddial') {
            if ($d['purpose'] === 'rute' && !$d['route_ext']) throw self::invalid(['route_ext' => 'Isi ekstensi tujuannya']);
            $d['label'] = preg_replace('/\s+/', ' ', $d['label']);
            $old = $id ? Db::row('SELECT * FROM speed_dials WHERE id=?', [$id]) : null;
            if ($old && mb_strtolower($old['label']) !== mb_strtolower($d['label']) && Db::val('SELECT 1 FROM calls WHERE label=? LIMIT 1', [$old['label']])) throw self::invalid(['label' => 'Nama ini sudah dipakai data PABX, tidak dapat diganti. Tambahkan sebagai tanda baru.']);
            $d['number_guess'] = 0;      // disimpan pengguna = sudah dipastikan
            $d['is_auto'] = 0;
            return Db::tx(function () use ($in, $c, $m, $d, $id, $tbl) { $r = self::store($in, $c, $m, $d, $id, $tbl); Marks::sync(); return $r; });
        }
        if ($m === 'roles') $d['permissions'] = self::rolePerms($in, $id);
        if ($m === 'users') $d = self::userRules($in, $d, $id);
        return self::store($in, $c, $m, $d, $id, $tbl);
    }
    private static function store(array $in, array $c, string $m, array $d, int $id, string $tbl): array
    {
        $mod = $c['mod'] ?? $m;
        try {
            if ($id) {
                $res = self::updateRow($tbl, $mod, $in, $d, fn($o) => "Mengubah {$c['one']} \"{$o[$c['title']]}\"");
                if ($m === 'users' && (!$d['is_active'] || isset($d['password_hash']))) Auth::revokeUser($id, $d['is_active'] ? 'Password direset administrator' : 'Akun dinonaktifkan', Auth::$session['sid']);
                return $res;
            }
            $by = Auth::$user['username'];
            $id = Db::insert($tbl, $d + ['created_at' => now(), 'updated_at' => now(), 'updated_by' => $by]);
            Audit::log('CREATE', $mod, "Menambah {$c['one']} \"{$d[$c['title']]}\"", $id, null, $d);
            return ['id' => $id, 'updated_at' => now()];
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) throw self::invalid([$c['title'] => 'Sudah dipakai, gunakan yang lain']);
            throw $e;
        }
    }
    private static function rolePerms(array $in, int $id): string
    {
        if ($id && Db::val('SELECT is_super FROM roles WHERE id=?', [$id])) throw new ApiError('Peran Super Admin tidak dapat diubah.', 403);
        if ($id && $id === (int) Auth::$user['role_id']) throw new ApiError('Anda tidak dapat mengubah peran Anda sendiri.', 403);
        $o = [];
        foreach (Schema::MODULES as $m => [, $acts]) {
            $a = array_values(array_intersect($acts, (array) ($in['permissions'][$m] ?? [])));
            if ($a && !in_array('read', $a)) array_unshift($a, 'read');
            foreach ($a as $x) if (!Auth::can($m, $x)) throw new ApiError("Anda tidak dapat memberikan izin yang tidak Anda miliki ({$m}: {$x}).", 403);
            if ($a) $o[$m] = $a;
        }
        if (!$o) throw self::invalid(['permissions' => 'Pilih setidaknya satu izin']);
        return jenc($o);
    }
    private static function userRules(array $in, array $d, int $id): array
    {
        $role = or_fail(Db::row('SELECT * FROM roles WHERE id=?', [$d['role_id']]), self::invalid(['role_id' => 'Peran tidak ditemukan']));
        $old = $id ? Db::row('SELECT u.*, r.is_super FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?', [$id]) : null;
        if (!Auth::$user['is_super']) {
            // Cegah menaikkan hak akses sendiri/orang lain melebihi milik pengubah
            if ($role['is_super'] || ($old && $old['is_super'])) throw new ApiError('Hanya Super Admin yang dapat mengelola akun Super Admin.', 403);
            foreach (json_decode($role['permissions'], true) as $m => $as) foreach ($as as $a) if (!Auth::can($m, $a)) throw new ApiError('Anda tidak dapat memberikan peran yang haknya melebihi hak Anda.', 403);
        }
        if ($old && $id === (int) Auth::$user['id'] && ((int) $d['role_id'] !== (int) $old['role_id'] || !$d['is_active'])) throw new ApiError('Anda tidak dapat mengubah peran atau menonaktifkan akun Anda sendiri.', 422);
        if ($old && $old['is_super'] && (!$role['is_super'] || !$d['is_active']) && self::lastSuper($id)) throw new ApiError('Harus ada setidaknya satu Super Admin yang aktif.', 422);
        $p = self::str($in, 'password');
        if (!$id && $p === '') throw self::invalid(['password' => 'Password awal wajib diisi']);
        if ($p !== '') {
            if ($id === (int) Auth::$user['id']) throw new ApiError('Ganti password Anda lewat menu profil.', 422);
            Auth::checkPassword($p, $d['username']);
            $d['password_hash'] = Auth::hash($p);
            $d['password_changed_at'] = now();
        }
        return $d;
    }
    private static function lastSuper(int $except): bool
    {
        return !Db::val('SELECT COUNT(*) FROM users u JOIN roles r ON r.id=u.role_id WHERE r.is_super=1 AND u.is_active=1 AND u.id<>?', [$except]);
    }
    private static function updateRow(string $tbl, string $mod, array $in, array $d, callable $desc): array
    {
        $id = (int) ($in['id'] ?? 0);
        return Db::tx(function () use ($tbl, $mod, $in, $d, $desc, $id) {
            $old = or_fail(Db::row("SELECT * FROM `$tbl` WHERE id=? FOR UPDATE", [$id]), new ApiError('Data tidak ditemukan, mungkin sudah dihapus.', 404));
            if (!empty($in['_updated_at']) && $in['_updated_at'] !== $old['updated_at']) throw new ApiError("Data ini baru saja diubah oleh {$old['updated_by']} ({$old['updated_at']}). Muat ulang sebelum menyimpan.", 409, 'conflict');
            Db::update($tbl, $d + ['updated_at' => now(), 'updated_by' => Auth::$user['username']], 'id=?', [$id]);
            Audit::log('UPDATE', $mod, $desc($old), $id, $old, $d);
            return ['id' => $id, 'updated_at' => now()];
        });
    }
    public static function crudDelete(array $in, string $m): array
    {
        $c = self::crud($m); $tbl = $c['db'] ?? $m; $ids = self::ids($in);
        return Db::tx(function () use ($ids, $m, $c, $tbl) {
            $rows = Db::all("SELECT * FROM `$tbl` WHERE id IN (" . Db::in($ids) . ')', $ids);
            foreach ($rows as $r) {
                $id = (int) $r['id'];
                if ($m === 'users') {
                    if ($id === (int) Auth::$user['id']) throw new ApiError('Anda tidak dapat menghapus akun Anda sendiri.', 422);
                    if (Db::val('SELECT is_super FROM roles WHERE id=?', [$r['role_id']])) {
                        if (!Auth::$user['is_super']) throw new ApiError('Hanya Super Admin yang dapat menghapus Super Admin.', 403);
                        if (self::lastSuper($id)) throw new ApiError('Harus ada setidaknya satu Super Admin yang aktif.', 422);
                    }
                    Auth::revokeUser($id, 'Akun dihapus');
                }
                if ($m === 'roles') {
                    if ($r['is_super']) throw new ApiError('Peran Super Admin tidak dapat dihapus.', 403);
                    if (Db::val('SELECT COUNT(*) FROM users WHERE role_id=?', [$id])) throw new ApiError("Peran \"{$r['name']}\" masih dipakai pengguna.", 422);
                }
                Trash::put($m, $r);
                Db::q("DELETE FROM `$tbl` WHERE id=?", [$id]);
                Audit::log('DELETE', $c['mod'] ?? $m, "Menghapus {$c['one']} \"{$r[$c['title']]}\"", $id, $r);
            }
            if (count($rows) >= 50) Anomaly::raise('hapus_massal', 'medium', 'Penghapusan data dalam jumlah besar', count($rows) . " {$c['one']} dihapus sekaligus.");
            if (($c['mod'] ?? '') === 'tariffs') Tariff::recalc();
            if ($m === 'speeddial') Marks::link();
            return ['deleted' => count($rows)];
        });
    }

    // ---------- Audit & keamanan ----------
    private static function auditTable(): array
    {
        return ['select' => 'a.*', 'from' => 'audit_logs a', 'search' => ['a.username', 'a.description', 'a.ip', 'a.record_id', 'a.device', 'a.location'], 'sort' => ['created_at' => 'a.created_at', 'username' => 'a.username', 'action' => 'a.action', 'module' => 'a.module', 'ip' => 'a.ip'], 'default' => 'a.created_at DESC, a.id DESC',
            'filters' => Table::range('a.created_at') + ['action' => 'a.action=?', 'module' => 'a.module=?', 'user' => 'a.username=?', 'sid' => 'a.sid=?']];
    }
    public static function audit(array $in): array { Audit::read('audit', 'Audit Trail'); return Table::page(self::auditTable(), $in); }
    public static function auditExport(array $in): void
    {
        self::exported('audit', 'audit trail', $in);
        Table::export(self::auditTable(), $in, ['created_at' => ['Waktu'], 'username' => ['Pengguna'], 'action' => ['Aksi'], 'module' => ['Menu'], 'description' => ['Keterangan'], 'record_id' => ['ID data'], 'old_values' => ['Sebelum'], 'new_values' => ['Sesudah'], 'ip' => ['IP'], 'location' => ['Lokasi'], 'device' => ['Perangkat']], 'audit-trail', self::str($in, 'fmt'));
    }
    public static function sessions(array $in): array
    {
        Audit::read('access', 'Akses & Perangkat');
        $idle = date('Y-m-d H:i:s', time() - 60 * (int) Db::setting('session_idle_minutes'));
        $act = "s.revoked_at IS NULL AND s.expires_at > '" . now() . "' AND s.last_seen_at > '$idle'";
        $o = Table::page(['select' => "s.sid,s.username,s.ip,s.last_ip,s.ua,s.browser,s.os,s.device_type,s.device_info,s.device_id,s.location,s.created_at,s.last_seen_at,s.expires_at,s.revoked_at,s.revoke_reason,($act) active", 'from' => 'sessions s', 'search' => ['s.username', 's.ip', 's.browser', 's.os', 's.location'], 'sort' => ['username' => 's.username', 'ip' => 's.ip', 'created_at' => 's.created_at', 'last_seen_at' => 's.last_seen_at'], 'default' => 's.last_seen_at DESC, s.sid',
            'filters' => Table::range('s.created_at') + ['active' => fn($v) => [$v === '1' ? $act : "NOT ($act)"], 'device_type' => 's.device_type=?']], $in);
        $o['current'] = Auth::$session['sid'];
        return $o;
    }
    public static function attempts(array $in): array
    {
        return Table::page(['select' => 'a.*', 'from' => 'login_attempts a', 'search' => ['a.username', 'a.ip', 'a.browser', 'a.os', 'a.location', 'a.reason'], 'sort' => ['created_at' => 'a.created_at', 'username' => 'a.username', 'ip' => 'a.ip'], 'default' => 'a.id DESC', 'filters' => Table::range('a.created_at') + ['success' => 'a.success=?']], $in);
    }
    public static function locks(array $in): array
    {
        return Table::page(['select' => "l.*,(l.locked_until IS NOT NULL AND l.locked_until > '" . now() . "') locked", 'from' => 'login_locks l', 'search' => ['l.label'], 'sort' => ['last_fail_at' => 'l.last_fail_at', 'fails' => 'l.fails', 'lock_count' => 'l.lock_count'], 'default' => 'l.last_fail_at DESC, l.lock_key', 'filters' => ['locked' => fn($v) => [($v === '1' ? '' : 'NOT ') . "(l.locked_until IS NOT NULL AND l.locked_until > '" . now() . "')"]]], $in);
    }
    public static function blocks(array $in): array
    {
        return Table::page(['select' => "b.*,(b.blocked_until IS NULL OR b.blocked_until > '" . now() . "') active", 'from' => 'ip_blocks b', 'search' => ['b.ip', 'b.reason'], 'sort' => ['ip' => 'b.ip', 'created_at' => 'b.created_at', 'updated_at' => 'b.updated_at'], 'default' => 'b.updated_at DESC, b.id DESC', 'filters' => []], $in);
    }
    public static function sessionRevoke(array $in): array
    {
        $s = or_fail(Db::row('SELECT s.*, r.is_super FROM sessions s LEFT JOIN users u ON u.id=s.user_id LEFT JOIN roles r ON r.id=u.role_id WHERE s.sid=?', [self::str($in, 'sid')]), new ApiError('Sesi tidak ditemukan.', 404));
        if ($s['sid'] === Auth::$session['sid']) throw new ApiError('Ini sesi Anda sendiri. Gunakan tombol Keluar.', 422);
        if ($s['is_super'] && !Auth::$user['is_super']) throw new ApiError('Hanya Super Admin yang dapat menghentikan sesi Super Admin.', 403);
        Auth::revoke($s['sid'], 'Dihentikan oleh ' . Auth::$user['username']);
        Audit::log('UPDATE', 'access', "Menghentikan sesi {$s['username']} dari {$s['ip']} ({$s['browser']})", substr($s['sid'], 0, 12));
        return [];
    }
    public static function unlock(array $in): array
    {
        $r = or_fail(Db::row('SELECT * FROM login_locks WHERE lock_key=?', [self::str($in, 'key')]), new ApiError('Data tidak ditemukan.', 404));
        Db::q('DELETE FROM login_locks WHERE lock_key=?', [$r['lock_key']]);
        Audit::log('UPDATE', 'access', "Membuka kunci login: {$r['label']}");
        return [];
    }
    public static function block(array $in): array
    {
        $ip = trim(self::str($in, 'ip'));
        if (!filter_var($ip, FILTER_VALIDATE_IP)) throw self::invalid(['ip' => 'Alamat IP tidak valid']);
        if ($ip === Security::ip()) throw self::invalid(['ip' => 'Ini alamat IP Anda sendiri']);
        if (in_array($ip, ['127.0.0.1', '::1'], true)) throw self::invalid(['ip' => 'localhost tidak dapat diblokir']);
        $why = or_fail(mb_substr(trim(self::str($in, 'reason')), 0, 200), self::invalid(['reason' => 'Alasan wajib diisi']));
        $h = (int) ($in['hours'] ?? 0);
        Db::q('INSERT INTO ip_blocks (ip,reason,blocked_until,created_at,updated_at,updated_by) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE reason=VALUES(reason), blocked_until=VALUES(blocked_until), updated_at=VALUES(updated_at), updated_by=VALUES(updated_by)', [$ip, $why, $h > 0 ? date('Y-m-d H:i:s', time() + min($h, 8760) * 3600) : null, now(), now(), Auth::$user['username']]);
        Audit::log('CREATE', 'access', "Memblokir IP $ip" . ($h > 0 ? " selama $h jam" : ' permanen') . ": $why", $ip);
        return [];
    }
    public static function unblock(array $in): array
    {
        $r = or_fail(Db::row('SELECT * FROM ip_blocks WHERE id=?', [(int) ($in['id'] ?? 0)]), new ApiError('Data tidak ditemukan.', 404));
        Db::tx(function () use ($r) { Trash::put('blocks', $r); Db::q('DELETE FROM ip_blocks WHERE id=?', [$r['id']]); });
        Audit::log('DELETE', 'access', "Membuka blokir IP {$r['ip']}", $r['ip'], $r);
        return [];
    }
    public static function anomalies(array $in): array
    {
        Audit::read('anomalies', 'Deteksi Anomali');
        return Table::page(['select' => 'a.*', 'from' => 'anomalies a', 'search' => ['a.title', 'a.detail', 'a.ip', 'a.username', 'a.device'], 'sort' => ['last_at' => 'a.last_at', 'severity' => "FIELD(a.severity,'low','medium','high','critical')", 'hits' => 'a.hits', 'updated_at' => 'a.updated_at'], 'default' => 'a.last_at DESC, a.id DESC', 'filters' => Table::range('a.last_at') + ['severity' => 'a.severity=?', 'status' => 'a.status=?']], $in);
    }
    public static function anomalySave(array $in): array
    {
        $d = self::validate($in, ['status' => ['Status', true, 15, ['baru', 'ditinjau', 'selesai', 'aman']], 'note' => ['Catatan', false, 500]]);
        return self::updateRow('anomalies', 'anomalies', $in, $d, fn($o) => "Meninjau anomali: {$o['title']}");
    }

    // ---------- Backup ----------
    public static function backups(): array
    {
        Audit::read('backup', 'Backup & Restore');
        return ['rows' => Backup::list(), 'auto' => Db::setting('backup_auto') === '1', 'keep' => (int) Db::setting('backup_keep_days'), 'mirror' => (string) cfg('backup_mirror', '')];
    }
    public static function backupCreate(): array
    {
        $r = Backup::create('manual', Auth::$user['username']);
        Audit::log('BACKUP', 'backup', "Membuat backup {$r['name']} ({$r['rows']} baris)");
        return $r;
    }
    public static function backupDownload(array $in): void
    {
        $n = self::str($in, 'name'); $p = Backup::path($n);
        Audit::log('EXPORT', 'backup', "Mengunduh backup $n");
        header('Content-Type: application/gzip');
        header('Cache-Control: no-store');
        header('Content-Length: ' . filesize($p));
        header("Content-Disposition: attachment; filename=\"$n\"");
        while (ob_get_level()) ob_end_clean();
        readfile($p);
        exit;
    }
    public static function backupSql(): void { Audit::log('EXPORT', 'backup', 'Mengunduh database sebagai .sql'); Backup::sql(); }
    public static function backupUpload(): array
    {
        $f = $_FILES['file'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new ApiError('Unggahan gagal. Periksa ukuran berkas (upload_max_filesize di php.ini).', 422);
        $m = Backup::inspect($f['tmp_name']);
        $n = 'smdr-' . date('Ymd-His') . '-unggah-' . bin2hex(random_bytes(4)) . '.json.gz';
        if (!move_uploaded_file($f['tmp_name'], Backup::dir() . "/$n")) throw new ApiError('Folder storage/backups tidak dapat ditulis.', 500);
        Audit::log('CREATE', 'backup', "Mengunggah backup $n (dibuat {$m['created_at']})");
        return ['name' => $n];
    }
    public static function backupRestore(array $in): array
    {
        Auth::confirm(self::str($in, 'confirm_password'));
        $n = self::str($in, 'name');
        $r = Backup::restore(Backup::path($n));
        Audit::log('RESTORE', 'backup', "Memulihkan data dari $n (dibuat {$r['meta']['created_at']}). Backup pengaman: {$r['safety']}");
        // Pengguna dan hak akses ikut dipulihkan, jadi semua orang harus login ulang.
        Db::q("UPDATE sessions SET revoked_at=?, revoke_reason='Data dipulihkan dari backup' WHERE revoked_at IS NULL", [now()]);
        Auth::clear();
        return ['safety' => $r['safety'], 'created_at' => $r['meta']['created_at']];
    }
    public static function backupDelete(array $in): array
    {
        $n = self::str($in, 'name');
        Trash::putBackup($n);
        Audit::log('DELETE', 'backup', "Menghapus backup $n");
        return [];
    }

    // ---------- Recycle Bin ----------
    public static function trashInfo(): array
    {
        $t = Trash::types();
        return ['types' => (object) $t, 'keep' => (int) Db::setting('trash_keep_days'), 'by' => $t ? Db::q('SELECT DISTINCT deleted_by FROM trash WHERE type IN (' . Db::in($t) . ') ORDER BY 1', array_keys($t))->fetchAll(PDO::FETCH_COLUMN) : []];
    }
    public static function trashList(array $in): array { Audit::read('trash', 'Recycle Bin'); return Table::page(Trash::table(), $in); }
    public static function trashView(array $in): array { return Trash::view((int) ($in['id'] ?? 0)); }
    public static function trashRestore(array $in): array { return Trash::restore(self::ids($in)); }
    public static function trashPurge(array $in): array { return Trash::purge(self::ids($in)); }
    public static function trashEmpty(): array { return Trash::purge(null); }

    // ---------- Pengaturan ----------
    public static function settings(): array
    {
        Audit::read('settings', 'Pengaturan');
        $o = [];
        foreach (Schema::SETTINGS as $k => $_) $o[$k] = Db::setting($k);
        return ['values' => $o, 'updated' => Db::row('SELECT updated_at, updated_by FROM settings ORDER BY updated_at DESC LIMIT 1')];
    }
    public static function settingsSave(array $in): array
    {
        $old = $new = $err = [];
        foreach (Schema::SETTINGS as $k => [$def, $type, $min, $max]) {
            if (!array_key_exists($k, $in) || !is_scalar($in[$k])) continue;
            $v = trim((string) $in[$k]);
            $e = self::settingError($type, $v, $min, $max);
            if ($k === 'local_area_code' && !preg_match('/^0\d{1,4}$/', $v)) $e = 'Contoh: 021';
            if ($e) { $err[$k] = $e; continue; }
            if ($v !== (string) Db::setting($k)) { $old[$k] = Db::setting($k); $new[$k] = $v; }
        }
        if ($err) throw self::invalid($err);
        if ($new) {
            Db::tx(function () use ($new, $old) {
                foreach ($new as $k => $v) Db::q('REPLACE INTO settings VALUES (?,?,?,?)', [$k, $v, now(), Auth::$user['username']]);
                Db::resetSettings();
                if (array_intersect_key($new, ['local_area_code' => 1, 'tariff_ppn' => 1, 'sli_pulse_sec' => 1])) Tariff::recalc();
                Audit::log('UPDATE', 'settings', 'Mengubah pengaturan: ' . implode(', ', array_keys($new)), null, $old, $new);
            });
            Db::resetSettings();
        }
        return ['changed' => count($new), 'updated_at' => now(), 'updated_by' => Auth::$user['username']];
    }

    private static function settingError(string $type, string $v, int $min, int $max): ?string
    {
        switch ($type) {
            case 'int': return ctype_digit($v) && $v >= $min && $v <= $max ? null : "Isi angka {$min}–{$max}";
            case 'bool': return in_array($v, ['0', '1'], true) ? null : 'Tidak valid';
            case 'time': return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) ? null : 'Format JJ:MM';
            case 'networks':
                foreach (preg_split('/\R/', $v) as $l) {
                    if (trim($l) !== '' && (!preg_match('/^\s*([\da-fA-F.:]+)\/(\d{1,3})\s*=\s*\S.*$/', $l, $m) || !filter_var($m[1], FILTER_VALIDATE_IP))) return 'Baris tidak valid: ' . mb_substr($l, 0, 40);
                }
                return null;
        }
        return mb_strlen($v) >= $min && mb_strlen($v) <= $max ? null : "Panjang {$min}–{$max} karakter";
    }

    // ---------- Utilitas ----------
    private static function str(array $in, string $k): string { return is_scalar($in[$k] ?? null) ? (string) $in[$k] : ''; }
    private static function ids(array $in): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($in['ids'] ?? [])))));
        if (!$ids || count($ids) > 500) throw new ApiError('Pilih 1 sampai 500 data.', 422);
        return $ids;
    }
    private static function invalid(array $f): ApiError { return new ApiError(reset($f), 422, 'validation', ['fields' => $f]); }
    private static function validate(array $in, array $spec): array
    {
        $o = $e = [];
        foreach ($spec as $k => $s) {
            [$label, $req, $max] = $s; $rule = $s[3] ?? null;
            $v = is_bool($in[$k] ?? null) ? (string) (int) $in[$k] : trim(self::str($in, $k));
            if ($rule === 'bool') { $o[$k] = $v === '1' ? 1 : 0; continue; }
            if ($v === '') { if ($req) $e[$k] = "$label wajib diisi"; $o[$k] = null; continue; }
            if (mb_strlen($v) > $max) $e[$k] = "$label maksimal $max karakter";
            elseif (is_array($rule) && !in_array($v, $rule, true)) $e[$k] = "$label tidak valid";
            elseif ($rule === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) $e[$k] = 'Email tidak valid';
            elseif (is_string($rule) && $rule !== 'email' && !preg_match($rule, $v)) $e[$k] = $k === 'username' ? 'Huruf kecil, angka, titik, minus; minimal 3 karakter' : "Format $label tidak valid";
            $o[$k] = $v;
        }
        if ($e) throw self::invalid($e);
        return $o;
    }
}
