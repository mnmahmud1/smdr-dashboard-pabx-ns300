<?php
/**
 * Parser SMDR Panasonic KX-NS300 (pengganti script Colab V4).
 *
 * Perbedaan dengan V4:
 *  - Tanda <I> dari PABX berarti panggilan MASUK. Panggilan lewat CO tanpa <I> adalah KELUAR,
 *    bukan "Internal EXTxxxxxxx".
 *  - Baris yang menempel di "Enter Password:*******" tetap terbaca.
 *  - Header, garis, dan pesan sistem tidak ikut menjadi data.
 *  - Baris rusak/terpotong ditandai, tidak diam-diam dibuang atau dimasukkan.
 */
class Parser
{
    private const NOISE = '/^(-*\s*S?M?D?-?SM?R?DR?R?|-+S?M?D?|(-*SM?R?DR?)?\s*Enter\s*Password:\s*\**|Rejected\.?|Login (failed|is terminated)\.*|-{5,}|Date\s+Time\s+Ext\s+CO.*|-S.*MDR|[-\s*]+)$/i';

    public static function clean(string $t): string
    {
        if (!mb_check_encoding($t, 'UTF-8')) $t = mb_convert_encoding($t, 'UTF-8', 'Windows-1252');
        $t = str_replace(["\xEF\xBB\xBF", "\xC2\xA0", "\t"], ['', ' ', ' '], $t);
        $t = preg_replace('/\r\n|\r/', "\n", $t);
        return preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/', '', $t);
    }

    /** @return array<int,array> satu elemen per baris yang tidak kosong */
    public static function parse(string $text): array
    {
        $digits = (int) Db::setting('ext_digits');
        $area = (string) Db::setting('local_area_code');
        $out = [];
        foreach (explode("\n", self::clean($text)) as $i => $raw) {
            if (trim($raw) === '') continue;
            $out[] = ['line' => $i + 1, 'raw' => mb_substr(rtrim($raw), 0, 255)] + self::line(trim($raw), $digits, $area);
        }
        return $out;
    }

    private static function line(string $s, int $d, string $area): array
    {
        $bad = fn(string $why) => ['status' => 'error', 'reason' => $why];
        if (preg_match(self::NOISE, $s)) return ['status' => 'ignored', 'reason' => 'Header / prompt terminal'];

        $n = preg_match_all('~(?<!\d)(\d{2}/\d{2}/\d{2}) +(\d{1,2}:\d{2} ?[AP]M)~i', $s, $mm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        if (!$n) {
            if (preg_match('~\d/\d{1,2}/\d{2}~', $s)) return $bad('Tanggal/jam terpotong');
            return $bad('Bukan format SMDR');
        }
        if ($n > 1) return $bad('Dua catatan menyatu dalam satu baris');
        [$dt, $tm] = [$mm[0][1][0], $mm[0][2][0]];
        $pos = $mm[0][0][1];
        $prefix = trim(substr($s, 0, $pos));
        if ($prefix !== '' && !preg_match(self::NOISE, $prefix)) return $bad('Ada teks asing sebelum tanggal');
        $rest = trim(substr($s, $pos + strlen($mm[0][0][0])));

        // MN = alarm ringan (mis. SMDR disconnect), MJ = alarm penting (mis. RAM battery low). Keduanya bukan panggilan.
        if (preg_match('/^MN( A(L(M.*)?)?)?$/i', $rest)) return ['status' => 'ignored', 'reason' => 'Pesan sistem PABX (alarm)'];
        if (preg_match('/^MJ( A(L(M(\s+#\d+(\s+\d+\s+\d+)?)?\s*(.*))?)?)?$/i', $rest, $m)) return ['status' => 'ignored', 'reason' => 'Alarm penting PABX', 'alarm' => trim($m[6] ?? '') ?: 'tanpa keterangan', 'alarm_at' => ($a = DateTime::createFromFormat('!d/m/y h:iA', $dt . ' ' . strtoupper(str_replace(' ', '', $tm)))) ? $a->format('Y-m-d H:i:s') : null];

        $t = DateTime::createFromFormat('!d/m/y h:iA', $dt . ' ' . strtoupper(str_replace(' ', '', $tm)));
        $er = DateTime::getLastErrors();
        if (!$t || ($er && ($er['warning_count'] || $er['error_count']))) return $bad('Tanggal atau jam tidak valid');
        $row = ['status' => 'ok', 'reason' => null, 'call_at' => $t->format('Y-m-d H:i:s'), 'co' => null, 'number' => null, 'ring_sec' => null, 'duration_sec' => null, 'cd' => null, 'acc_code' => null, 'missed' => 0, 'category' => null, 'label' => null, 'number_cut' => 0];

        if (preg_match("/^(\d{{$d}})\s+EXT(\d{{$d}})$/", $rest, $m)) {
            $row = array_merge($row, ['direction' => 'internal', 'ext' => $m[1], 'number' => $m[2]]);
        } elseif (preg_match("~^(\d{{$d}})\s+(\d{2})\s+(<I>)?\s?((?:[0-9*#+][0-9A-Z*#+\-]*?)?)\s+(?:(\d{1,2})'(\d{2})\s+)?(\d{2}):(\d{2})'(\d{2})(?:\s+(\d{1,10}))?(?:\s+(TR|NA))?$~", $rest, $m, PREG_UNMATCHED_AS_NULL)
            || preg_match("~^(\d{{$d}})\s+(\d{2})\s+(<I>)?()\s*(?:(\d{1,2})'(\d{2})\s+)?(\d{2}):(\d{2})'(\d{2})(?:\s+(\d{1,10}))?(?:\s+(TR|NA))?$~", $rest, $m, PREG_UNMATCHED_AS_NULL)) {
            $in = $m[3] !== null;
            $row = array_merge($row, [
                'direction' => $in ? 'in' : 'out', 'ext' => $m[1], 'co' => $m[2], 'number' => $m[4] !== '' ? $m[4] : null,
                'ring_sec' => $m[5] === null ? null : $m[5] * 60 + $m[6],
                'duration_sec' => $m[7] * 3600 + $m[8] * 60 + $m[9],
                'acc_code' => $m[10], 'cd' => $m[11], 'missed' => $m[11] === 'NA' ? 1 : 0,
            ]);
            if (!$in) $row['category'] = self::category($m[4] ?? '', $area);
            if ($m[8] > 59 || $m[9] > 59 || (int) $m[6] > 59) return $bad('Durasi tidak valid');
            if (!$in && !$row['number']) { $row['status'] = 'check'; $row['reason'] = 'Panggilan keluar tanpa nomor tujuan'; }
            if ($in && !$row['number']) $row['reason'] = $row['missed'] && (int) $row['ring_sec'] <= 3 ? 'Ditutup penelepon sebelum nomornya terbaca' : 'PABX tidak mencatat nomor penelepon';
            if ($m[10] !== null) { $row['status'] = 'check'; $row['reason'] = 'Ada angka tambahan (kode akun atau sisa baris lain)'; }
        } elseif (preg_match("~^(\d{{$d}})\s+(\d{2})\s+(<I>)?\s?([^<>':]+?)\s+(?:(\d{1,2})'(\d{2})\s+)?(\d{2}):([0-5]\d)'([0-5]\d)(?:\s+(TR|NA))?$~u", $rest, $m, PREG_UNMATCHED_AS_NULL) && ($k = Marks::split($m[4]))) {
            // Nomor yang diberi nama di speed dial PABX: <I>NAMA NOMOR
            $in = $m[3] !== null;
            $row = array_merge($row, $k, ['direction' => $in ? 'in' : 'out', 'ext' => $m[1], 'co' => $m[2], 'ring_sec' => $m[5] === null ? null : $m[5] * 60 + $m[6], 'duration_sec' => $m[7] * 3600 + $m[8] * 60 + $m[9], 'cd' => $m[10], 'missed' => $m[10] === 'NA' ? 1 : 0]);
            if ($k['number_cut']) $row['reason'] = 'Nomor mungkin terpotong, kolom PABX penuh';
            elseif ($k['number'] === null) $row['reason'] = 'PABX hanya mencatat nama tandanya';
            if (!$in) { $row['category'] = self::category((string) $k['number'], $area); $row['status'] = 'check'; $row['reason'] = 'Panggilan keluar dengan nama tanda'; }
        } else {
            if (preg_match('/^\d*\s*$/', $rest) || preg_match("~^\d{{$d}}\s+(\d\d|EXT)?(\s+\S*)?(\s+\d+'\d*)?(\s+[\d:']*)?$~", $rest)) return $bad('Baris terpotong, data tidak lengkap');
            return $bad('Format rusak atau tertimpa teks lain');
        }
        if ($t->getTimestamp() > time() + 86400) { $row['status'] = 'check'; $row['reason'] = 'Tanggal di masa depan'; }
        return $row;
    }

    public static function category(string $num, string $area = '021'): string
    {
        $n = preg_match('/^\+?(\d+)/', $num, $m) ? $m[1] : '';
        if (preg_match('/^900[1789]/', $n)) $n = substr($n, 1);      // awalan 9 untuk mengambil saluran luar
        if (preg_match('/^(00|0101[67])/', $n)) return 'sli';
        if (preg_match('/^080[0479]/', $n)) return 'layanan';
        if (str_starts_with($n, '08')) return 'seluler';
        if ($area !== '' && str_starts_with($n, $area)) return 'lokal';
        if (str_starts_with($n, '0')) return 'sljj';
        if (preg_match('/^1\d{2,7}$/', $n)) return 'layanan';
        return strlen($n) >= 7 ? 'lokal' : 'lain';
    }

    public static function hash(array $r): string
    {
        return sha1(implode('|', [$r['direction'], $r['call_at'], $r['ext'], $r['co'] ?? '', $r['number'] ?? '', (int) $r['ring_sec'], (int) $r['duration_sec']]) . (empty($r['label']) ? '' : '|' . mb_strtolower($r['label'])));
    }

    /** Tandai baris yang sudah ada di database. Dua panggilan identik dalam satu tempelan tetap dihitung dua. */
    public static function markDuplicates(array $rows): array
    {
        $seen = []; $hashes = [];
        foreach ($rows as &$r) {
            if (!isset($r['direction'])) continue;
            $r['row_hash'] = self::hash($r);
            $r['row_seq'] = $seen[$r['row_hash']] = ($seen[$r['row_hash']] ?? 0) + 1;
            $hashes[$r['row_hash']] = 1;
        }
        unset($r);
        $have = [];
        foreach (array_chunk(array_keys($hashes), 500) as $c) {
            foreach (Db::all('SELECT row_hash, COUNT(*) n FROM calls WHERE row_hash IN (' . Db::in($c) . ') GROUP BY row_hash', $c) as $x) $have[$x['row_hash']] = (int) $x['n'];
        }
        foreach ($rows as &$r) {
            if (isset($r['row_hash'])) $r['dup'] = $r['row_seq'] <= ($have[$r['row_hash']] ?? 0);
        }
        return $rows;
    }

    /** Ubah satu baris tabel call_history aplikasi lama. */
    public static function legacy(array $r, string $area): ?array
    {
        if (!$r['date'] || $r['date'] === '0000-00-00' || !preg_match('/^\d{2,5}$/', (string) $r['ext'])) return null;
        $num = trim((string) $r['dialed_number']);
        $co = trim((string) $r['co']);
        $o = ['status' => 'ok', 'reason' => null, 'call_at' => "{$r['date']} {$r['time']}", 'ext' => $r['ext'], 'co' => null, 'number' => null, 'ring_sec' => null, 'duration_sec' => null, 'cd' => null, 'acc_code' => null, 'missed' => 0, 'category' => null];
        if ($co === '' || !preg_match('/^\d{1,2}$/', $co)) {
            if (!preg_match('/^EXT(\d{2,5})$/', $num, $m)) return null;
            return ['direction' => 'internal', 'number' => $m[1]] + $o;
        }
        $in = $r['type'] === 'External';                                // tersimpan "External" = ada tanda <I> = masuk
        if (!$in) $num = preg_replace('/^EXT/', '', $num);              // V4 menempelkan "EXT" pada nomor keluar
        $num = preg_replace('/<[^>]*>/', '', $num);
        $cd = in_array($r['cd'], ['TR', 'NA'], true) ? $r['cd'] : null;
        return ['direction' => $in ? 'in' : 'out', 'co' => str_pad($co, 2, '0', STR_PAD_LEFT), 'number' => $num !== '' ? $num : null,
            'ring_sec' => $in ? (int) $r['ring_time'] : null, 'duration_sec' => (int) $r['duration'], 'cd' => $cd,
            'missed' => $in && ($cd === 'NA' || (!(int) $r['duration'] && $cd !== 'TR')) ? 1 : 0, 'category' => $in ? null : self::category($num, $area)] + $o;
    }

    /** Simpan baris terpilih sebagai satu batch impor. */
    public static function commit(array $rows, array $meta, ?string $rawText): array
    {
        // Pemanggil sudah memegang kunci 'import'.
            return Db::tx(function () use ($rows, $meta, $rawText) {
                $by = Auth::$user['username'];
                $dates = array_map(fn($r) => substr($r['call_at'], 0, 10), $rows);
                $id = Db::insert('import_batches', $meta + ['imported' => count($rows), 'date_from' => min($dates), 'date_to' => max($dates), 'raw_text' => $rawText, 'created_by' => $by, 'created_at' => now(), 'updated_at' => now(), 'updated_by' => $by]);
                // Nomor urut lanjutan untuk baris kembar yang sengaja dimasukkan
                $max = [];
                foreach (array_chunk(array_values(array_unique(array_column($rows, 'row_hash'))), 500) as $c)
                    foreach (Db::all('SELECT row_hash, MAX(row_seq) m FROM calls WHERE row_hash IN (' . Db::in($c) . ') GROUP BY row_hash', $c) as $x) $max[$x['row_hash']] = (int) $x['m'];
                $cols = ['batch_id', 'direction', 'call_at', 'ext', 'co', 'number', 'ring_sec', 'duration_sec', 'cd', 'acc_code', 'missed', 'category', 'cost', 'tariff', 'label', 'number_cut', 'raw_line', 'row_hash', 'row_seq', 'created_at', 'updated_at', 'updated_by'];
                foreach (array_chunk($rows, 200) as $chunk) {
                    $v = [];
                    foreach ($chunk as $r) {
                        $r['batch_id'] = $id; $r['raw_line'] = $r['raw'] ?? null; $r['created_at'] = $r['updated_at'] = now(); $r['updated_by'] = $by;
                        $r['row_seq'] = $max[$r['row_hash']] = ($max[$r['row_hash']] ?? 0) + 1;
                        $r = Tariff::apply($r);
                        $r['number_cut'] = $r['number_cut'] ?? 0;
                        foreach ($cols as $c) $v[] = $r[$c] ?? null;
                    }
                    Db::q('INSERT INTO calls (' . implode(',', $cols) . ') VALUES ' . implode(',', array_fill(0, count($chunk), '(' . Db::in($cols) . ')')), $v);
                }
                Marks::sync();
                return ['batch_id' => $id, 'imported' => count($rows), 'date_from' => min($dates), 'date_to' => max($dates)];
            });
    }
}
