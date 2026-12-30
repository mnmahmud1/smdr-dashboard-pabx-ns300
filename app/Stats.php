<?php
class Stats
{
    private static function where(array $in): array
    {
        $w = ['1=1']; $p = [];
        foreach (Table::range('c.call_at') as $k => $f) if (!empty($in[$k]) && is_string($in[$k]) && ($r = $f($in[$k]))) { $w[] = $r[0]; $p[] = $r[1][0]; }
        if (!empty($in['ext']) && is_string($in['ext'])) { $w[] = 'c.ext=?'; $p[] = $in['ext']; }
        return [implode(' AND ', $w), $p];
    }

    private static function named(array $rows): array
    {
        $n = [];
        foreach (Db::all("SELECT ext, GROUP_CONCAT(name SEPARATOR ', ') n FROM employees WHERE is_active=1 AND ext IS NOT NULL GROUP BY ext") as $r) $n[$r['ext']] = $r['n'];
        foreach ($rows as &$r) $r['name'] = $n[$r['ext']] ?? null;
        return $rows;
    }

    /** Lengkapi deret harian (atau bulanan bila lebih dari dua bulan) agar hari kosong tetap tampil. */
    public static function fill(array $byDay, string $s, string $e): array
    {
        $m = array_column($byDay, null, 'k');
        $day = (strtotime($e) - strtotime($s)) / 86400 <= 62;
        $rows = [];
        if ($day) for ($d = strtotime($s); $d <= strtotime($e); $d = strtotime('+1 day', $d)) { $k = date('Y-m-d', $d); $rows[] = $m[$k] ?? ['k' => $k, 'internal' => 0, 'in' => 0, 'out' => 0]; }
        else foreach ($m as $k => $v) { $k = substr($k, 0, 7); $rows[$k] ??= ['k' => $k, 'internal' => 0, 'in' => 0, 'out' => 0]; foreach (['internal', 'in', 'out'] as $c) $rows[$k][$c] += $v[$c]; }
        ksort($rows);
        return ['unit' => $day ? 'day' : 'month', 'rows' => array_values($rows)];
    }

    public static function widget(string $name, array $in): array
    {
        [$w, $p] = self::where($in);
        $cost = Calls::costSql();
        $dir = "SUM(c.direction='internal') internal, SUM(c.direction='in') `in`, SUM(c.direction='out') `out`";
        switch ($name) {
            case 'cards':
                return Db::row("SELECT COUNT(*) total, COALESCE(SUM(c.direction='internal'),0) internal, COALESCE(SUM(c.direction='in'),0) `in`, COALESCE(SUM(c.direction='out'),0) `out`, COALESCE(SUM(c.missed),0) missed, COALESCE(SUM(c.direction='in' AND COALESCE(c.cd,'')<>'TR'),0) in_first, COALESCE(SUM(c.cd='TR'),0) transfer, COALESCE(SUM(c.category='sli'),0) sli,
                    COALESCE(SUM(IF(c.direction='out',c.duration_sec,0)),0) out_sec, COALESCE(SUM(IF(c.direction='in',c.duration_sec,0)),0) in_sec, COALESCE(SUM($cost),0) cost, AVG(IF(c.direction='in' AND COALESCE(c.cd,'')<>'TR' AND c.missed=0,c.ring_sec,NULL)) avg_ring, MIN(c.call_at) first_at, MAX(c.call_at) last_at FROM calls c WHERE $w", $p);
            case 'trend':
                $b = Db::row("SELECT MIN(DATE(c.call_at)) a, MAX(DATE(c.call_at)) b FROM calls c WHERE $w", $p);
                if (!$b['a']) return ['unit' => 'day', 'rows' => []];
                $s = Table::date((string) ($in['start'] ?? '')) ?? $b['a']; $e = Table::date((string) ($in['end'] ?? '')) ?? $b['b'];
                $s = max($s, date('Y-m-d', strtotime($b['a'] . ' -1 year')));
                $days = (strtotime($e) - strtotime($s)) / 86400;
                $day = $days <= 62;
                $f = $day ? '%Y-%m-%d' : '%Y-%m';
                $m = [];
                foreach (Db::all("SELECT DATE_FORMAT(c.call_at,'$f') k, $dir FROM calls c WHERE $w GROUP BY k", $p) as $r) $m[$r['k']] = $r;
                $rows = [];
                $d = new DateTime($day ? $s : substr($s, 0, 7) . '-01');
                for ($i = 0; $i < 400 && $d->format('Y-m-d') <= $e; $i++, $d->modify($day ? '+1 day' : '+1 month')) {
                    $k = $d->format($day ? 'Y-m-d' : 'Y-m');
                    $rows[] = $m[$k] ?? ['k' => $k, 'internal' => 0, 'in' => 0, 'out' => 0];
                }
                return ['unit' => $day ? 'day' : 'month', 'rows' => $rows];
            case 'year':        // dashboard: 12 bulan terakhir
                $from = date('Y-m-01', strtotime(date('Y-m-01') . ' -11 months'));
                $m = [];
                foreach (Db::all("SELECT DATE_FORMAT(c.call_at,'%Y-%m') k, $dir FROM calls c WHERE c.call_at >= ? GROUP BY k", [$from]) as $r) $m[$r['k']] = $r;
                $rows = [];
                for ($i = 0; $i < 12; $i++) { $k = date('Y-m', strtotime("$from +$i months")); $rows[] = $m[$k] ?? ['k' => $k, 'internal' => 0, 'in' => 0, 'out' => 0]; }
                return ['unit' => 'month', 'rows' => $rows];
            case 'hour':
                $m = array_column(Db::all("SELECT HOUR(c.call_at) k, $dir FROM calls c WHERE $w GROUP BY k", $p), null, 'k');
                $lo = $m ? min(7, min(array_keys($m))) : 7; $hi = $m ? max(17, max(array_keys($m))) : 17;
                $rows = [];
                for ($h = $lo; $h <= $hi; $h++) $rows[] = $m[$h] ?? ['k' => $h, 'internal' => 0, 'in' => 0, 'out' => 0];
                return ['rows' => $rows];
            case 'heat':
                return ['rows' => Db::all("SELECT WEEKDAY(c.call_at) d, HOUR(c.call_at) h, COUNT(*) n FROM calls c WHERE $w GROUP BY d,h", $p)];
            case 'topext':
                return ['rows' => self::named(Db::all("SELECT c.ext, COUNT(*) total, $dir FROM calls c WHERE $w AND NOT (c.direction='in') GROUP BY c.ext ORDER BY total DESC, c.ext LIMIT 10", $p))];
            case 'outcost':
                return ['rows' => self::named(Db::all("SELECT c.ext, COUNT(*) total, SUM(c.duration_sec) sec, SUM($cost) cost FROM calls c WHERE $w AND c.direction='out' GROUP BY c.ext ORDER BY cost DESC, total DESC LIMIT 10", $p))];
            case 'inext':
                return ['rows' => self::named(Db::all("SELECT c.ext, COUNT(*) total, SUM(COALESCE(c.cd,'')<>'TR') direct, SUM(c.cd='TR') transfer FROM calls c WHERE $w AND c.direction='in' AND c.missed=0 GROUP BY c.ext ORDER BY total DESC LIMIT 10", $p))];
            case 'dest':
                return ['rows' => Db::all("SELECT c.number label, COUNT(*) total, SUM(c.duration_sec) sec, SUM($cost) cost, MAX(c.category) category FROM calls c WHERE $w AND c.direction='out' AND c.number IS NOT NULL GROUP BY c.number ORDER BY total DESC, sec DESC LIMIT 10", $p)];
            case 'callers':
                return ['rows' => Db::all("SELECT COALESCE(s.number,c.number,c.label) label, MAX(s.label) mark, COUNT(*) total, SUM(c.missed) missed, SUM(c.duration_sec) sec FROM calls c LEFT JOIN speed_dials s ON s.id=c.mark_id WHERE $w AND c.direction='in' AND COALESCE(c.cd,'')<>'TR' AND COALESCE(c.number,c.label) IS NOT NULL GROUP BY COALESCE(s.number,c.number,c.label) ORDER BY total DESC, sec DESC LIMIT 10", $p)];
            case 'co':
                return ['rows' => Db::all("SELECT c.co, l.name, l.number, COUNT(*) total, SUM(c.direction='in') `in`, SUM(c.direction='out') `out`, SUM(c.duration_sec) sec, SUM($cost) cost FROM calls c LEFT JOIN co_lines l ON l.co=c.co WHERE $w AND c.co IS NOT NULL GROUP BY c.co, l.name, l.number ORDER BY c.co", $p)];
            case 'category':
                return ['rows' => Db::all("SELECT c.category, COUNT(*) total, SUM(c.duration_sec) sec, SUM($cost) cost FROM calls c WHERE $w AND c.direction='out' GROUP BY c.category ORDER BY total DESC", $p)];
        }
        throw new ApiError('Widget tidak dikenal.', 404);
    }
}
