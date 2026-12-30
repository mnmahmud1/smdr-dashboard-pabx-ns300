<?php
/** Perhitungan biaya panggilan keluar menurut tabel tarif telepon IndiHome. */
class Tariff
{
    public const NONE = 'Tanpa tarif: ';
    private static ?array $rules = null;
    private static ?array $areas = null;
    private static ?array $sli = null;
    private static ?array $hol = null;

    public static function reset(): void { self::$rules = self::$areas = self::$sli = self::$hol = null; }

    private static function longest(array $map, string $n): ?array
    {
        for ($i = min(strlen($n), 15); $i > 0; $i--) if (isset($map[$k = substr($n, 0, $i)])) return $map[$k];
        return null;
    }

    public static function isHoliday(string $date): bool
    {
        self::$hol ??= array_flip(Db::q('SELECT hdate FROM holidays')->fetchAll(PDO::FETCH_COLUMN));
        return date('w', strtotime($date)) === '0' || isset(self::$hol[$date]);
    }

    private static function min(string $t): int { return (int) substr($t, 0, 2) * 60 + (int) substr($t, 3, 2); }

    /** @return array{cost:float,tariff:?string,steps?:array} */
    public static function compute(?string $number, string $callAt, ?int $sec): array
    {
        $area = (string) Db::setting('local_area_code');
        $cat = Parser::category((string) $number, $area);
        $n = preg_match('/^\+?(\d+)/', (string) $number, $m) ? $m[1] : '';
        if (preg_match('/^900[1789]/', $n)) $n = substr($n, 1);
        $sec = (int) $sec;
        if ($sec <= 0) return ['cost' => 0.0, 'tariff' => 'Durasi 0', 'category' => $cat];
        $free = fn($why) => ['cost' => 0.0, 'tariff' => $why, 'category' => $cat];
        if (str_starts_with($n, '0800')) return $free('Bebas pulsa (0800)');
        if (in_array($n, ['110', '112', '113', '119'], true)) return $free('Nomor darurat');
        if (str_starts_with($n, '0809')) return $free(self::NONE . 'layanan premium 0809');

        if ($cat === 'sli') {
            $cc = preg_replace('/^(0101[67]|00[1789]|00)/', '', $n);
            $t = self::longest(self::sli(), $cc);
            if (!$t) return $free(self::NONE . 'tujuan SLI tidak dikenali');
            $pulse = (int) Db::setting('sli_pulse_sec');
            return self::price($sec, $pulse, $t['price'] * $pulse / 60, "SLI Grup {$t['grp']} · {$t['name']}", $cat, "Rp" . self::fmt($t['price']) . "/menit");
        }

        $kind = in_array($cat, ['sljj', 'seluler'], true) ? $cat : 'lokal';
        $full = $n;
        if ($kind === 'lokal') $full = $cat === 'lokal' && !str_starts_with($n, '0') ? $area . $n : ($cat === 'lokal' ? $n : $area);
        $a = self::longest(self::areas(), $full);
        $km = $a ? $a['km'] : ($kind === 'sljj' ? 100.0 : 25.0);
        $date = substr($callAt, 0, 10);
        $day = self::isHoliday($date) ? 'libur' : 'kerja';
        $t = self::min(substr($callAt, 11, 5));
        foreach (self::rules() as $r) {
            if ($r['kind'] !== $kind || ($r['days'] !== 'semua' && $r['days'] !== $day)) continue;
            if ($km < $r['km_from'] || ($km == $r['km_from'] && $km > 0) || ($r['km_to'] !== null && $km > $r['km_to'])) continue;
            $f = self::min($r['time_from']); $u = self::min($r['time_to']);
            if (!($f < $u ? ($t >= $f && $t < $u) : ($t >= $f || $t < $u))) continue;
            $per = $r['unit'] === 'pulsa' ? (float) $r['price'] : $r['price'] * $r['pulse_sec'] / 60;
            $z = $r['km_to'] === null ? '>' . (float) $r['km_from'] : (float) $r['km_from'] . '–' . (float) $r['km_to'];
            $k = ['lokal' => $cat === 'layanan' ? 'Layanan (tarif lokal)' : 'Lokal', 'sljj' => 'Interlokal', 'seluler' => 'Seluler'][$kind];
            return self::price($sec, (int) $r['pulse_sec'], $per, "$k {$z} km · " . ($r['days'] === 'semua' ? '' : ($day === 'libur' ? 'Minggu/libur ' : 'Sen–Sab ')) . str_replace(':', '.', "{$r['time_from']}–{$r['time_to']}"), $cat,
                ($r['unit'] === 'pulsa' ? 'Rp' . self::fmt($r['price']) . '/pulsa' : 'Rp' . self::fmt($r['price']) . '/menit') . ($a ? " · tujuan {$a['name']}" : ' · kode area tidak terdaftar, dianggap ' . $km . ' km'));
        }
        return $free(self::NONE . 'tidak ada aturan yang cocok');
    }

    private static function fmt($v): string { return rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ','); }

    private static function price(int $sec, int $pulse, float $per, string $label, string $cat, string $rate): array
    {
        $n = (int) ceil($sec / max(1, $pulse));
        $ppn = (float) Db::setting('tariff_ppn');
        return ['cost' => round($n * $per * (1 + $ppn / 100), 2), 'tariff' => mb_substr($label, 0, 120), 'category' => $cat, 'pulses' => $n, 'pulse_sec' => $pulse, 'per_pulse' => round($per, 4), 'ppn' => $ppn, 'rate' => $rate];
    }

    private static function rules(): array { return self::$rules ??= Db::all('SELECT * FROM tariff_rules ORDER BY id'); }
    private static function areas(): array
    {
        if (self::$areas === null) { self::$areas = []; foreach (Db::all('SELECT prefix,name,km FROM tariff_areas') as $r) self::$areas[$r['prefix']] = ['name' => $r['name'], 'km' => (float) $r['km']]; }
        return self::$areas;
    }
    private static function sli(): array
    {
        if (self::$sli === null) {
            self::$sli = [];
            // Bila satu kode muncul di dua grup, tarif umum negara (grup kecil) yang dipakai.
            foreach (Db::all('SELECT grp,name,prefixes,price FROM tariff_sli WHERE is_active=1 ORDER BY grp DESC, id DESC') as $r)
                foreach (explode(',', $r['prefixes']) as $p) self::$sli[trim($p)] = ['grp' => ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII'][(int) $r['grp']] ?? $r['grp'], 'name' => $r['name'], 'price' => (float) $r['price']];
        }
        return self::$sli;
    }

    /** Isi biaya pada baris panggilan sebelum disimpan. */
    public static function apply(array $row): array
    {
        if ($row['direction'] !== 'out') return ['cost' => 0, 'tariff' => null] + $row;
        $c = self::compute($row['number'] ?? null, $row['call_at'], isset($row['duration_sec']) ? (int) $row['duration_sec'] : 0);
        return ['cost' => $c['cost'], 'tariff' => $c['tariff'], 'category' => $c['category']] + $row;
    }

    /** Hitung ulang semua panggilan keluar setelah tarif berubah. @return int jumlah yang berubah */
    public static function recalc(): int
    {
        self::reset();
        @set_time_limit(600);
        $last = 0; $n = 0;
        while ($rows = Db::all("SELECT id,number,call_at,duration_sec,category,cost,tariff FROM calls WHERE direction='out' AND id>? ORDER BY id LIMIT 1000", [$last])) {
            $grp = [];
            foreach ($rows as $r) {
                $c = self::compute($r['number'], $r['call_at'], (int) $r['duration_sec']);
                if (abs($c['cost'] - (float) $r['cost']) < 0.005 && $c['tariff'] === $r['tariff'] && $c['category'] === $r['category']) continue;
                $grp[$c['cost'] . '|' . $c['category'] . '|' . $c['tariff']][] = $r['id'];
                $n++;
            }
            foreach ($grp as $k => $ids) {
                [$cost, $cat, $lab] = explode('|', $k, 3);
                // updated_at sengaja tidak disentuh: data panggilannya sendiri tidak diubah siapa pun
                Db::q('UPDATE calls SET cost=?, category=?, tariff=? WHERE id IN (' . Db::in($ids) . ')', array_merge([$cost, $cat, $lab], $ids));
            }
            $last = end($rows)['id'];
        }
        return $n;
    }

    public static function seed(): void
    {
        $ts = ['created_at' => now(), 'updated_at' => now(), 'updated_by' => 'sistem'];
        $many = function (string $t, array $cols, array $rows) use ($ts) {
            if (Db::val("SELECT COUNT(*) FROM $t")) return;
            $cols = array_merge($cols, array_keys($ts));
            foreach (array_chunk($rows, 100) as $c) {
                $v = [];
                foreach ($c as $r) array_push($v, ...$r, ...array_values($ts));
                Db::q("INSERT INTO $t (" . implode(',', $cols) . ') VALUES ' . implode(',', array_fill(0, count($c), '(' . Db::in($cols) . ')')), $v);
            }
        };
        $many('tariff_rules', ['kind', 'days', 'km_from', 'km_to', 'time_from', 'time_to', 'pulse_sec', 'price', 'unit', 'note'], TariffData::RULES);
        $many('tariff_areas', ['prefix', 'name', 'km'], array_map(fn($l) => explode('|', $l), explode("\n", trim(str_replace("\r", '', TariffData::AREAS)))));
        $h = [];
        foreach (TariffData::HOLIDAYS as $d => $n) $h[] = [$d, $n];
        $many('holidays', ['hdate', 'name'], $h);
        $s = [];
        foreach (explode("\n", trim(str_replace("\r", '', TariffData::SLI))) as $l) {
            [$g, $p, $list] = explode('|', $l, 3);
            foreach (explode(';', $list) as $x) { $i = strrpos($x, ':'); $n = substr($x, 0, $i); $s[] = [$g, ltrim($n, '*'), substr($x, $i + 1), $p, $n[0] === '*' ? 0 : 1]; }
        }
        $many('tariff_sli', ['grp', 'name', 'prefixes', 'price', 'is_active'], $s);
    }
}
