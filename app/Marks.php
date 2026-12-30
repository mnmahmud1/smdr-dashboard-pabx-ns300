<?php
/** Nomor yang ditandai di speed dial PABX: "<I>NAMA NOMOR". */
class Marks
{
    public const PURPOSE = ['blokir' => 'Blokir', 'rute' => 'Rute ke ekstensi', 'kontak' => 'Kontak dikenal'];
    /** Lebar kolom Dial Number di SMDR, termasuk "<I>". Isi yang lebih panjang dipotong oleh PABX. */
    private const WIDTH = 25;

    /** @return array{label:string,number:?string,number_cut:int}|null null = bukan format tanda */
    public static function split(string $s): ?array
    {
        $s = trim(preg_replace('/\s+/', ' ', $s));
        if (mb_strlen($s) > self::WIDTH - 3 || !preg_match('/^[\p{L}\p{N} .,&()\/_+*#\-]+$/u', $s) || !preg_match('/\p{L}/u', $s) || preg_match('/\bEXT\d|SMDR|disconnect|\bALM\b|\d[AP]M\b/i', $s)) return null;
        $full = mb_strlen($s) + 3 >= self::WIDTH;
        // Angka di ujung adalah nomor telepon; angka pendek ("BLOKIR 1") masih bagian dari nama.
        if (preg_match('/^(.*\S) (\+?\d+)$/u', $s, $m) && preg_match('/\p{L}/u', $m[1]) && (strlen($m[2]) >= 5 || ($full && strlen($m[2]) >= 2))) return ['label' => $m[1], 'number' => $m[2], 'number_cut' => $full ? 1 : 0];
        return ['label' => $s, 'number' => null, 'number_cut' => 0];
    }

    /** Daftarkan tanda baru dari hasil impor, lengkapi nomornya, lalu hubungkan ke panggilan. */
    public static function sync(): void
    {
        foreach (Db::q('SELECT DISTINCT c.label FROM calls c LEFT JOIN speed_dials s ON s.label=c.label WHERE c.label IS NOT NULL AND s.id IS NULL')->fetchAll(PDO::FETCH_COLUMN) as $l) {
            Db::q('INSERT IGNORE INTO speed_dials (label,purpose,is_auto,is_active,created_at,updated_at,updated_by) VALUES (?,?,1,1,?,?,?)', [$l, preg_match('/blok|block|spam|tolak/i', $l) ? 'blokir' : 'kontak', now(), now(), 'otomatis']);
        }
        foreach (Db::all('SELECT id,label,number FROM speed_dials WHERE number IS NULL OR number_guess=1') as $s) {
            $n = Db::val('SELECT number FROM calls WHERE label=? AND number IS NOT NULL AND number_cut=0 ORDER BY id DESC LIMIT 1', [$s['label']]);
            $guess = 0;
            if (!$n) {
                $cut = Db::val('SELECT number FROM calls WHERE label=? AND number IS NOT NULL ORDER BY CHAR_LENGTH(number) DESC, id DESC LIMIT 1', [$s['label']]);
                if (!$cut) continue;
                $n = $cut; $guess = 1;
                if (strlen($cut) >= 8) {      // hanya bila tepat satu nomor lengkap yang cocok
                    $like = addcslashes($cut, '%_\\') . '_%';
                    $c = Db::q("SELECT number FROM calls WHERE direction='in' AND number_cut=0 AND number LIKE ? UNION SELECT number FROM speed_dials WHERE number_guess=0 AND number LIKE ? LIMIT 2", [$like, $like])->fetchAll(PDO::FETCH_COLUMN);
                    if (count($c) === 1) $n = $c[0];
                }
            }
            if ($n !== $s['number']) Db::q('UPDATE speed_dials SET number=?, number_guess=? WHERE id=?', [$n, $guess, $s['id']]);
            elseif (!$guess) Db::q('UPDATE speed_dials SET number_guess=0 WHERE id=?', [$s['id']]);
        }
        self::link();
    }

    /** Tanda dari PABX didahulukan; panggilan tanpa tanda dicocokkan lewat nomornya. */
    public static function link(): void
    {
        Db::q('UPDATE calls SET mark_id=NULL WHERE mark_id IS NOT NULL');
        Db::q('UPDATE calls c JOIN speed_dials s ON s.label=c.label SET c.mark_id=s.id WHERE c.label IS NOT NULL');
        foreach (Db::all('SELECT number, COALESCE(MAX(IF(number_guess=0,id,NULL)),MAX(id)) id FROM speed_dials WHERE number IS NOT NULL AND CHAR_LENGTH(number)>=5 GROUP BY number') as $s) {
            $n = [$s['number']];
            if (preg_match('/^62(\d+)$/', $s['number'], $m)) $n[] = '0' . $m[1];
            elseif (preg_match('/^0([1-9]\d+)$/', $s['number'], $m)) $n[] = '62' . $m[1];
            Db::q("UPDATE calls SET mark_id=? WHERE label IS NULL AND direction<>'internal' AND number IN (" . Db::in($n) . ')', array_merge([$s['id']], $n));
        }
    }

    // ---------- Laporan ----------
    /** Sambungan transfer (TR) adalah lanjutan panggilan yang sama, jadi tidak menambah frekuensi. */
    public const AGG = "SUM(c.direction='in' AND COALESCE(c.cd,'')<>'TR') freq, SUM(c.direction='in' AND COALESCE(c.cd,'')<>'TR' AND c.missed=0) answered, SUM(c.missed) missed, SUM(c.direction='out') `out`, SUM(IF(c.direction='in',COALESCE(c.duration_sec,0),0)) sec, SUM(c.direction='in' AND c.missed=0 AND s.route_ext IS NOT NULL AND c.ext<>s.route_ext) off_route, SUM(c.direction='in' AND c.missed=0 AND COALESCE(c.duration_sec,0)>0 AND s.purpose='blokir' AND COALESCE(c.cd,'')<>'TR') blocked_ok, MIN(c.call_at) first_at, MAX(c.call_at) last_at";

    public static function table(string $s, string $e): array
    {
        $k = ['label', 'number', 'purpose', 'freq', 'answered', 'missed', 'out', 'sec', 'last_at'];
        return ['select' => 't.*', 'params' => ["$s 00:00:00", "$e 23:59:59", "$s 00:00:00", "$e 23:59:59"],
            'from' => "(SELECT s.id,s.label,s.number,s.number_guess,s.purpose,s.route_ext,s.note,s.is_active,COALESCE(a.freq,0) freq,COALESCE(a.answered,0) answered,COALESCE(a.missed,0) missed,COALESCE(a.`out`,0) `out`,COALESCE(a.sec,0) sec,COALESCE(a.off_route,0) off_route,COALESCE(a.blocked_ok,0) blocked_ok,a.first_at,a.last_at,x.exts FROM speed_dials s
                LEFT JOIN (SELECT c.mark_id," . self::AGG . " FROM calls c JOIN speed_dials s ON s.id=c.mark_id WHERE c.call_at BETWEEN ? AND ? GROUP BY c.mark_id) a ON a.mark_id=s.id
                LEFT JOIN (SELECT mark_id, GROUP_CONCAT(DISTINCT ext ORDER BY ext SEPARATOR ', ') exts FROM calls WHERE mark_id IS NOT NULL AND direction='in' AND missed=0 AND call_at BETWEEN ? AND ? GROUP BY mark_id) x ON x.mark_id=s.id) t",
            'search' => ['t.label', 't.number', 't.note', 't.route_ext'], 'sort' => array_combine($k, array_map(fn($x) => "t.`$x`", $k)), 'default' => 't.freq DESC, t.label',
            'filters' => ['purpose' => 't.purpose=?', 'used' => fn($v) => [$v === '1' ? 't.freq+t.`out`>0' : 't.freq+t.`out`=0']]];
    }

    public static function report(string $s, string $e, int $id, string $purpose): array
    {
        $w = 'c.call_at BETWEEN ? AND ? AND c.mark_id IS NOT NULL'; $p = ["$s 00:00:00", "$e 23:59:59"];
        $o = ['start' => $s, 'end' => $e, 'printed_at' => now(), 'mark' => null, 'purpose' => null];
        if ($id) {
            $o['mark'] = or_fail(Db::row('SELECT * FROM speed_dials WHERE id=?', [$id]), new ApiError('Speed dial tidak ditemukan.', 404));
            $w .= ' AND c.mark_id=?'; $p[] = $id;
            $o['others'] = $o['mark']['number'] ? Db::all('SELECT id,label,purpose FROM speed_dials WHERE number=? AND id<>?', [$o['mark']['number'], $id]) : [];
        } elseif (isset(self::PURPOSE[$purpose])) {
            $o['purpose'] = $purpose; $w .= ' AND s.purpose=?'; $p[] = $purpose;
        }
        $f = 'FROM calls c JOIN speed_dials s ON s.id=c.mark_id WHERE ' . $w;
        $o['cards'] = Db::row('SELECT COUNT(DISTINCT c.mark_id) marks,' . self::AGG . " $f", $p);
        $o['trend'] = Stats::fill(Db::all("SELECT DATE(c.call_at) k, 0 internal, SUM(c.direction='in' AND COALESCE(c.cd,'')<>'TR') `in`, SUM(c.direction='out') `out` $f GROUP BY k", $p), $s, $e);
        $o['exts'] = Db::all("SELECT c.ext, COUNT(*) total, SUM(c.missed=0) answered, SUM(c.missed) missed, SUM(c.cd='TR') transfer, SUM(c.duration_sec) sec,(SELECT GROUP_CONCAT(e.name SEPARATOR ', ') FROM employees e WHERE e.ext=c.ext AND e.is_active=1) name $f AND c.direction='in' GROUP BY c.ext ORDER BY total DESC", $p);
        $o['hours'] = Db::all("SELECT HOUR(c.call_at) k, COUNT(*) total, SUM(c.missed) missed $f AND c.direction='in' AND COALESCE(c.cd,'')<>'TR' GROUP BY k ORDER BY k", $p);
        if (!$id) { $t = self::table($s, $e); [$tw, $tp] = Table::build($t, ['purpose' => $o['purpose'] ?? '', 'used' => '1']); $o['marks'] = Db::all("SELECT t.* FROM {$t['from']}$tw ORDER BY {$t['default']} LIMIT 1000", $tp); }
        $o['rows'] = Db::all('SELECT ' . Calls::table()['select'] . " $f ORDER BY c.call_at, c.id LIMIT 5000", $p);
        return $o;
    }
}
