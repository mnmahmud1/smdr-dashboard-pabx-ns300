<?php
/** Recycle Bin: data yang dihapus disimpan utuh di sini sampai dipulihkan atau dihapus permanen. */
class Trash
{
    /** jenis => [label, tabel, modul hak akses, aksi yang dibutuhkan untuk memulihkan/menghapus permanen] */
    public const TYPES = [
        'calls' => ['Panggilan', 'calls', 'calls', 'delete'],
        'import' => ['Impor SMDR', 'calls', 'import', 'delete'],
        'employees' => ['Karyawan', 'employees', 'employees', 'delete'],
        'lines' => ['Saluran CO', 'co_lines', 'lines', 'delete'],
        'speeddial' => ['Speed dial', 'speed_dials', 'speeddial', 'delete'],
        'tariffsli' => ['Tarif SLI', 'tariff_sli', 'tariffs', 'delete'],
        'areas' => ['Jarak kode area', 'tariff_areas', 'tariffs', 'delete'],
        'holidays' => ['Hari libur', 'holidays', 'tariffs', 'delete'],
        'users' => ['Pengguna', 'users', 'users', 'delete'],
        'roles' => ['Peran', 'roles', 'roles', 'delete'],
        'blocks' => ['Blokir IP', 'ip_blocks', 'access', 'update'],
        'backup' => ['Berkas backup', null, 'backup', 'delete'],
    ];
    /** Kolom yang harus unik; dipakai untuk mengenali bentrok saat memulihkan. */
    private const UNIQUE = ['lines' => 'co', 'speeddial' => 'label', 'areas' => 'prefix', 'holidays' => 'hdate', 'users' => 'username', 'roles' => 'name', 'blocks' => 'ip'];
    private const FIELD = ['name' => 'Nama', 'nik' => 'NIK', 'ext' => 'Ekstensi', 'department' => 'Departemen', 'position' => 'Jabatan', 'location' => 'Lokasi', 'email' => 'Email', 'is_active' => 'Aktif', 'note' => 'Catatan', 'co' => 'CO', 'number' => 'Nomor', 'detail' => 'Detail', 'direction' => 'Arah', 'external_call' => 'External call', 'status' => 'Status', 'status_note' => 'Keterangan status', 'status_since' => 'Status sejak', 'status_eta' => 'Perkiraan selesai', 'label' => 'Nama tanda', 'purpose' => 'Tujuan', 'route_ext' => 'Rute ekstensi', 'grp' => 'Grup', 'prefixes' => 'Kode negara', 'prefix' => 'Awalan', 'price' => 'Harga', 'km' => 'Jarak (km)', 'hdate' => 'Tanggal', 'username' => 'Username', '_role' => 'Peran', 'description' => 'Keterangan', 'ip' => 'Alamat IP', 'reason' => 'Alasan', 'blocked_until' => 'Diblokir sampai', 'call_at' => 'Waktu', 'ring_sec' => 'Dering (detik)', 'duration_sec' => 'Durasi (detik)', 'cd' => 'Kode', 'acc_code' => 'Kode akun', 'cost' => 'Biaya', 'tariff' => 'Tarif', 'raw_line' => 'Baris asli PABX', 'last_login_at' => 'Login terakhir', 'created_at' => 'Dibuat', 'updated_at' => 'Terakhir diubah', 'updated_by' => 'Diubah oleh'];
    private const DIR = ['in' => 'Masuk', 'out' => 'Keluar', 'internal' => 'Internal', 'both' => 'Dua arah'];

    // ---------- Memasukkan ----------
    public static function open(string $type, string $title, string $detail, ?int $ref = null): int
    {
        return Db::insert('trash', ['type' => $type, 'title' => mb_substr($title, 0, 200), 'detail' => mb_substr($detail, 0, 300), 'ref' => $ref, 'n' => 0, 'deleted_at' => now(), 'deleted_by' => Auth::$user['username'] ?? 'sistem']);
    }
    public static function add(int $id, array $rows): void
    {
        foreach (array_chunk($rows, 100) as $c) Db::insert('trash_rows', ['trash_id' => $id, 'payload' => jenc($c)]);      // jaga di bawah max_allowed_packet 1 MB
        Db::q('UPDATE trash SET n=n+? WHERE id=?', [count($rows), $id]);
    }
    /** Dipanggil di dalam transaksi yang sama dengan penghapusannya. */
    public static function put(string $type, array $r): void
    {
        if ($type === 'users') $r['_role'] = Db::val('SELECT name FROM roles WHERE id=?', [$r['role_id']]);
        [$t, $d] = self::describe($type, $r);
        self::add(self::open($type, $t, $d, (int) $r['id']), [$r]);
    }
    /** Simpan jumlah baris kembar agar pemulihan tidak menggandakan panggilan yang sudah diimpor ulang. */
    public static function twins(array $calls): array
    {
        $n = [];
        foreach (array_chunk(array_values(array_unique(array_column($calls, 'row_hash'))), 500) as $c)
            foreach (Db::all('SELECT row_hash, COUNT(*) n FROM calls WHERE row_hash IN (' . Db::in($c) . ') GROUP BY row_hash', $c) as $x) $n[$x['row_hash']] = (int) $x['n'];
        foreach ($calls as &$r) $r['_n'] = $n[$r['row_hash']] ?? 1;
        return $calls;
    }
    private static function describe(string $type, array $r): array
    {
        $j = fn(...$a) => implode(' · ', array_filter($a, fn($x) => (string) $x !== ''));
        switch ($type) {
            case 'calls': return [date('d/m/Y H:i', strtotime($r['call_at'])) . " · EXT {$r['ext']}", $j(self::DIR[$r['direction']], $r['number'], $r['label'], $r['co'] ? "CO {$r['co']}" : '')];
            case 'employees': return [$r['name'], $j($r['ext'] ? "EXT {$r['ext']}" : '', $r['department'], $r['position'])];
            case 'lines': return ["CO {$r['co']}", $j($r['number'], $r['name'])];
            case 'speeddial': return [$r['label'], $j($r['number'], Marks::PURPOSE[$r['purpose']] ?? '')];
            case 'tariffsli': return [$r['name'], $j("Grup {$r['grp']}", 'Rp ' . (float) $r['price'] . '/menit')];
            case 'areas': return [$r['prefix'], $j($r['name'], (float) $r['km'] . ' km')];
            case 'holidays': return [$r['name'], date('d/m/Y', strtotime($r['hdate']))];
            case 'users': return [$r['username'], $j($r['name'], $r['_role'])];
            case 'roles': return [$r['name'], (string) $r['description']];
            case 'blocks': return [$r['ip'], $j($r['reason'], $r['blocked_until'] ? 'sampai ' . $r['blocked_until'] : 'permanen')];
        }
        return ['#' . $r['id'], ''];
    }

    // ---------- Membaca ----------
    private static function allowed(string $need = 'read'): array
    {
        return array_keys(array_filter(self::TYPES, fn($t) => Auth::can($t[2], $need === 'read' ? 'read' : $t[3])));
    }
    public static function table(): array
    {
        $a = self::allowed();
        return ['select' => 't.*', 'from' => 'trash t', 'where' => [$a ? 't.type IN (' . Db::in($a) . ')' : '0'], 'params' => $a, 'search' => ['t.title', 't.detail', 't.deleted_by'],
            'sort' => ['title' => 't.title', 'type' => 't.type', 'n' => 't.n', 'deleted_at' => 't.deleted_at', 'deleted_by' => 't.deleted_by'], 'default' => 't.deleted_at DESC, t.id DESC',
            'filters' => Table::range('t.deleted_at') + ['type' => 't.type=?', 'by' => 't.deleted_by=?']];
    }
    public static function types(): array
    {
        $o = [];
        foreach (self::allowed() as $t) $o[$t] = ['label' => self::TYPES[$t][0], 'can' => Auth::can(self::TYPES[$t][2], self::TYPES[$t][3])];
        return $o;
    }
    private static function need(string $type, string $a): void
    {
        $t = or_fail(self::TYPES[$type] ?? null, new ApiError('Jenis data tidak dikenal.', 422));
        if (!Auth::can($t[2], $a === 'read' ? 'read' : $t[3])) throw new ApiError("Anda tidak memiliki izin untuk data {$t[0]}.", 403);
    }
    public static function view(int $id): array
    {
        $t = or_fail(Db::row('SELECT * FROM trash WHERE id=?', [$id]), new ApiError('Data ini sudah tidak ada di Recycle Bin.', 404));
        self::need($t['type'], 'read');
        $p = Db::val('SELECT payload FROM trash_rows WHERE trash_id=? ORDER BY id LIMIT 1', [$id]);
        $rows = $p ? json_decode($p, true) : [];
        if ($t['type'] === 'import') return ['item' => $t, 'rows' => array_map(fn($r) => array_intersect_key($r, array_flip(['call_at', 'direction', 'ext', 'co', 'number', 'label', 'duration_sec', 'missed'])), $rows)];
        $f = [];
        foreach (self::FIELD as $k => $l) {
            if (!isset($rows[0][$k]) || $rows[0][$k] === '') continue;
            $v = $rows[0][$k];
            if (in_array($k, ['is_active', 'external_call'], true)) $v = $v ? 'Ya' : 'Tidak';
            elseif ($k === 'direction') $v = self::DIR[$v] ?? $v;
            elseif ($k === 'purpose') $v = Marks::PURPOSE[$v] ?? $v;
            $f[] = [$l, $v];
        }
        return ['item' => $t, 'fields' => $f];
    }

    // ---------- Memulihkan ----------
    /** @return array{restored:int,rows:int,dup:int,failed:array} */
    public static function restore(array $ids): array
    {
        @set_time_limit(600);
        $items = Db::all('SELECT * FROM trash WHERE id IN (' . Db::in($ids) . ") ORDER BY type='roles' DESC, id", $ids);     // peran dulu, baru penggunanya
        if (!$items) throw new ApiError('Data ini sudah tidak ada di Recycle Bin.', 404);
        $o = ['restored' => 0, 'rows' => 0, 'dup' => 0, 'failed' => []]; $done = [];
        if (!Db::lock('import', 10)) throw new ApiError('Impor sedang berjalan. Coba lagi sebentar.', 409);
        try {
            foreach ($items as $t) {
                try {
                    [$n, $dup] = Db::tx(fn() => self::restoreOne((int) $t['id']));
                    $o['rows'] += $n; $o['dup'] += $dup;
                    if ($n) { $o['restored']++; $done[$t['type']] = 1; }
                } catch (ApiError $e) {
                    $o['failed'][] = ['title' => $t['title'], 'type' => self::TYPES[$t['type']][0] ?? $t['type'], 'reason' => $e->getMessage()];
                }
            }
            if (array_intersect_key($done, ['tariffsli' => 1, 'areas' => 1, 'holidays' => 1])) Db::tx(fn() => Tariff::recalc());
            if (array_intersect_key($done, ['calls' => 1, 'import' => 1, 'speeddial' => 1])) Db::tx(fn() => Marks::sync());
        } finally {
            Db::unlock('import');
        }
        return $o;
    }

    private static function restoreOne(int $id): array
    {
        $t = or_fail(Db::row('SELECT * FROM trash WHERE id=? FOR UPDATE', [$id]), new ApiError('Data ini sudah tidak ada di Recycle Bin.', 404));
        $type = $t['type'];
        self::need($type, 'write');
        [$label, $tbl, $mod] = self::TYPES[$type];
        $n = $dup = 0;
        if ($type === 'backup') {
            $f = self::file($t['title']);
            if (!is_file($f)) throw new ApiError('Berkasnya sudah tidak ada di storage/trash.', 404);
            if (!@rename($f, Backup::dir() . '/' . basename($f))) throw new ApiError('Berkas tidak dapat dipindahkan.', 500);
            $n = 1;
        } else {
            $cols = array_flip(array_column(Db::all("SHOW COLUMNS FROM `$tbl`"), 'Field'));
            foreach (Db::q('SELECT id FROM trash_rows WHERE trash_id=? ORDER BY id', [$id])->fetchAll(PDO::FETCH_COLUMN) as $rid) {
                $rows = json_decode((string) Db::val('SELECT payload FROM trash_rows WHERE id=?', [$rid]), true) ?: [];
                if ($tbl === 'calls') { [$a, $b] = self::putCalls($rows, $cols); $n += $a; $dup += $b; }
                else foreach ($rows as $r) { self::putRow($type, $tbl, $r, $cols); $n++; }
            }
            if ($type === 'import' && $n) Db::update('import_batches', ['status' => 'aktif', 'updated_at' => now(), 'updated_by' => Auth::$user['username']], 'id=?', [$t['ref']]);
        }
        self::drop($id);
        $x = $n + $dup > 1 || $dup ? " ($n panggilan" . ($dup ? ", $dup sudah ada" : '') . ')' : '';
        Audit::log('RESTORE', $mod, "Memulihkan dari Recycle Bin: $label \"{$t['title']}\"$x", $t['ref']);
        return [$n, $dup];
    }

    private static function putCalls(array $rows, array $cols): array
    {
        $have = $max = []; $n = $dup = 0;
        foreach (array_chunk(array_values(array_unique(array_column($rows, 'row_hash'))), 500) as $c)
            foreach (Db::all('SELECT row_hash, COUNT(*) n, MAX(row_seq) m FROM calls WHERE row_hash IN (' . Db::in($c) . ') GROUP BY row_hash', $c) as $x) { $have[$x['row_hash']] = (int) $x['n']; $max[$x['row_hash']] = (int) $x['m']; }
        $used = array_flip(Db::q('SELECT id FROM calls WHERE id IN (' . Db::in($rows) . ')', array_column($rows, 'id'))->fetchAll(PDO::FETCH_COLUMN));
        foreach ($rows as $r) {
            $k = $r['row_hash'];
            if (($have[$k] ?? 0) >= ($r['_n'] ?? 1)) { $dup++; continue; }        // sudah diimpor ulang
            if (Db::val('SELECT 1 FROM calls WHERE row_hash=? AND row_seq=?', [$k, $r['row_seq']])) $r['row_seq'] = $max[$k] + 1;
            $max[$k] = max($max[$k] ?? 0, (int) $r['row_seq']); $have[$k] = ($have[$k] ?? 0) + 1;
            if (isset($used[$r['id']])) unset($r['id']);
            $r['mark_id'] = null;
            Db::insert('calls', array_intersect_key(Tariff::apply($r), $cols));    // biaya mengikuti tarif sekarang
            $n++;
        }
        return [$n, $dup];
    }

    private static function putRow(string $type, string $tbl, array $r, array $cols): void
    {
        if ($type === 'users') {
            $role = or_fail(Db::row('SELECT * FROM roles WHERE name=?', [$r['_role'] ?? '']), new ApiError('Perannya "' . ($r['_role'] ?? '?') . '" sudah tidak ada. Pulihkan peran itu dulu.', 422));
            if ($role['is_super'] && !Auth::$user['is_super']) throw new ApiError('Hanya Super Admin yang dapat memulihkan akun Super Admin.', 403);
            self::within($role['permissions'], 'Hak pengguna ini melebihi hak Anda.');
            $r['role_id'] = $role['id'];
        }
        if ($type === 'roles') {
            if ($r['is_super']) throw new ApiError('Peran Super Admin tidak dapat dipulihkan dari sini.', 403);
            self::within($r['permissions'], 'Hak peran ini melebihi hak Anda.');
        }
        if ($type === 'blocks' && ($r['ip'] === Security::ip() || in_array($r['ip'], ['127.0.0.1', '::1'], true))) throw new ApiError('Ini alamat IP yang sedang Anda pakai, jadi tidak diblokir lagi.', 422);
        if ($u = self::UNIQUE[$type] ?? null) {
            $x = Db::row("SELECT * FROM `$tbl` WHERE `$u`=?", [$r[$u]]);
            // Tanda yang didaftarkan ulang otomatis oleh impor boleh diganti dengan versi yang pernah diatur pengguna.
            if ($x && $type === 'speeddial' && $x['is_auto']) Db::q('DELETE FROM speed_dials WHERE id=?', [$x['id']]);
            elseif ($x) throw new ApiError("Sudah ada data aktif dengan \"{$r[$u]}\" yang sama. Ubah atau hapus data itu dulu.", 409);
        }
        if (Db::val("SELECT 1 FROM `$tbl` WHERE id=?", [$r['id']])) unset($r['id']);
        $r['updated_at'] = now(); $r['updated_by'] = Auth::$user['username'];
        Db::insert($tbl, array_intersect_key($r, $cols));
    }
    private static function within(string $perms, string $msg): void
    {
        if (Auth::$user['is_super']) return;
        foreach (json_decode($perms, true) ?: [] as $m => $as) foreach ($as as $a) if (!Auth::can($m, $a)) throw new ApiError($msg, 403);
    }

    // ---------- Menghapus permanen ----------
    private static function drop(int $id): void
    {
        Db::q('DELETE FROM trash_rows WHERE trash_id=?', [$id]);
        Db::q('DELETE FROM trash WHERE id=?', [$id]);
    }
    /** $ids null = kosongkan semua yang boleh dihapus pengguna ini. */
    public static function purge(?array $ids): array
    {
        $a = self::allowed('write');
        if ($ids === null) $items = $a ? Db::all('SELECT id,type,title,ref FROM trash WHERE type IN (' . Db::in($a) . ')', $a) : [];
        else {
            $items = Db::all('SELECT id,type,title,ref FROM trash WHERE id IN (' . Db::in($ids) . ')', $ids);
            foreach ($items as $t) self::need($t['type'], 'write');
        }
        self::erase($items);
        foreach ($ids === null ? [] : $items as $t) Audit::log('DELETE', 'trash', 'Menghapus permanen: ' . self::TYPES[$t['type']][0] . " \"{$t['title']}\"", $t['ref']);
        if ($ids === null) Audit::log('DELETE', 'trash', 'Mengosongkan Recycle Bin: ' . count($items) . ' data dihapus permanen');
        if (count($items) >= 50) Anomaly::raise('hapus_massal', 'medium', 'Penghapusan data dalam jumlah besar', count($items) . ' data dihapus permanen dari Recycle Bin.');
        return ['deleted' => count($items)];
    }
    private static function erase(array $items): void
    {
        foreach ($items as $t) if ($t['type'] === 'backup' && is_file($f = self::file($t['title'])) && !@unlink($f)) throw new ApiError("Berkas {$t['title']} tidak dapat dihapus.", 500);
        Db::tx(function () use ($items) { foreach ($items as $t) self::drop((int) $t['id']); });
    }
    public static function expire(): void
    {
        $d = (int) Db::setting('trash_keep_days');
        if ($d < 1) return;
        $items = Db::all('SELECT id,type,title,ref FROM trash WHERE deleted_at<? ORDER BY id LIMIT 500', [date('Y-m-d H:i:s', time() - 86400 * $d)]);
        if (!$items) return;
        self::erase($items);
        Audit::log('DELETE', 'trash', count($items) . " data di Recycle Bin dihapus permanen karena lebih dari $d hari", null, null, null, 'otomatis');
    }

    // ---------- Berkas backup ----------
    private static function file(string $name): string
    {
        if (!preg_match(Backup::NAME, $name)) throw new ApiError('Nama berkas backup tidak valid.', 422);
        return STORAGE . "/trash/$name";
    }
    public static function putBackup(string $name): void
    {
        $from = Backup::path($name); $to = self::file($name);
        if (!is_dir(dirname($to))) @mkdir(dirname($to), 0775, true);
        $m = Backup::meta($from);
        if (!@rename($from, $to)) throw new ApiError('Berkas tidak dapat dipindahkan ke Recycle Bin.', 500);
        try { self::note($name, $m); } catch (Throwable $e) { @rename($to, $from); throw $e; }
    }
    private static function note(string $name, ?array $m): void
    {
        Db::tx(fn() => Db::q('UPDATE trash SET n=1 WHERE id=?', [self::open('backup', $name, $m ? 'Data per ' . date('d/m/Y H:i', strtotime($m['created_at'])) . ' · ' . number_format($m['counts']['calls'] ?? 0, 0, ',', '.') . ' panggilan' : 'Berkas rusak')]));
    }
    /** Setelah database dipulihkan dari backup, samakan lagi daftar dengan berkas yang benar-benar ada. */
    public static function reconcile(): void
    {
        $have = [];
        foreach (Db::all("SELECT id,title FROM trash WHERE type='backup'") as $t) { if (preg_match(Backup::NAME, $t['title']) && is_file(self::file($t['title']))) $have[$t['title']] = 1; else self::drop((int) $t['id']); }
        foreach (glob(STORAGE . '/trash/smdr-*.json.gz') ?: [] as $f) if (!isset($have[$n = basename($f)]) && preg_match(Backup::NAME, $n)) self::note($n, Backup::meta($f));
    }
}
