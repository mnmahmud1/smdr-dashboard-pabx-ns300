<?php
class Calls
{
    public const DIR = ['internal' => 'Internal', 'in' => 'Masuk', 'out' => 'Keluar'];
    public const CAT = ['lokal' => 'Lokal', 'sljj' => 'Interlokal (SLJJ)', 'seluler' => 'Seluler', 'sli' => 'SLI (luar negeri)', 'layanan' => 'Layanan / call center', 'lain' => 'Lainnya'];

    /** Biaya sudah dihitung per panggilan oleh Tariff saat disimpan. */
    public static function costSql(string $a = 'c'): string { return "$a.cost"; }

    public static function table(): array
    {
        $enum = fn(string $col, array $ok) => fn($v) => in_array($v, $ok, true) ? ["$col=?", [$v]] : null;
        return [
            'select' => 'c.id,c.batch_id,c.direction,c.call_at,c.ext,c.co,c.number,c.ring_sec,c.duration_sec,c.cd,c.acc_code,c.missed,c.category,c.note,c.raw_line,c.updated_at,c.updated_by,c.cost,c.tariff,c.label,c.number_cut,c.mark_id,(SELECT m.label FROM speed_dials m WHERE m.id=c.mark_id) AS mark_label,(SELECT m.purpose FROM speed_dials m WHERE m.id=c.mark_id) AS mark_purpose,IF(c.number IS NULL,(SELECT m.number FROM speed_dials m WHERE m.id=c.mark_id),NULL) AS mark_number,(SELECT GROUP_CONCAT(e.name SEPARATOR ", ") FROM employees e WHERE e.ext=c.ext AND e.is_active=1) AS ext_name,IF(c.direction="internal",(SELECT GROUP_CONCAT(e.name SEPARATOR ", ") FROM employees e WHERE e.ext=c.number AND e.is_active=1),NULL) AS number_name',
            'from' => 'calls c',
            'search' => ['c.ext', 'c.number', 'c.co', 'c.note', 'c.label', '(SELECT m2.label FROM speed_dials m2 WHERE m2.id=c.mark_id)', '(SELECT GROUP_CONCAT(e2.name) FROM employees e2 WHERE e2.ext=c.ext)'],
            'sort' => ['call_at' => 'c.call_at', 'ext' => 'c.ext', 'co' => 'c.co', 'number' => 'c.number', 'ring_sec' => 'c.ring_sec', 'duration_sec' => 'c.duration_sec', 'direction' => 'c.direction', 'cost' => 'c.cost', 'updated_at' => 'c.updated_at'],
            'default' => 'c.call_at DESC, c.id DESC',
            'filters' => Table::range('c.call_at') + [
                'direction' => $enum('c.direction', ['internal', 'in', 'out']), 'category' => $enum('c.category', array_keys(self::CAT)),
                'ext' => 'c.ext=?', 'involve' => fn($v) => ["(c.ext=? OR (c.direction='internal' AND c.number=?))", [$v, $v]], 'untariffed' => fn($v) => $v === '1' ? ["c.direction='out' AND c.tariff LIKE 'Tanpa tarif:%'"] : null, 'mark' => fn($v) => $v === 'semua' ? ['c.mark_id IS NOT NULL'] : (ctype_digit($v) ? ['c.mark_id=?', [$v]] : ['c.mark_id IN (SELECT id FROM speed_dials WHERE purpose=?)', [$v]]), 'has_number' => fn($v) => ["c.direction<>'internal' AND " . ($v === '1' ? 'NOT ' : '') . '(c.number IS NULL AND NOT EXISTS(SELECT 1 FROM speed_dials m3 WHERE m3.id=c.mark_id AND m3.number IS NOT NULL))'], 'co' => 'c.co=?', 'batch' => 'c.batch_id=?',
                'status' => fn($v) => ['missed' => ['c.missed=1'], 'transfer' => ["c.cd='TR'"], 'answered' => ["c.missed=0 AND c.direction='in'"]][$v] ?? null,
            ],
        ];
    }

    public static function exportCols(): array
    {
        $int = fn($v) => $v === null ? '' : (int) $v;
        return ['call_at' => ['Waktu'], 'direction' => ['Arah', fn($v) => self::DIR[$v]], 'ext' => ['Ekstensi'], 'ext_name' => ['Nama'], 'co' => ['CO'], 'number' => ['Nomor', fn($v, $r) => $r['direction'] === 'internal' ? "EXT$v" : (string) ($v ?? $r['mark_number'] ?? 'Tidak tercatat')], 'mark_label' => ['Tanda speed dial'], 'category' => ['Kategori', fn($v) => self::CAT[$v] ?? ''],
            'ring_sec' => ['Dering (detik)', $int], 'duration_sec' => ['Durasi (detik)', $int], 'cd' => ['Status', fn($v, $r) => $r['missed'] ? 'Tak terjawab' : ($v === 'TR' ? 'Transfer' : '')], 'cost' => ['Estimasi biaya (Rp)', fn($v) => round((float) $v, 2)], 'tariff' => ['Dasar tarif'], 'note' => ['Catatan'], 'updated_at' => ['Terakhir diubah']];
    }
}
