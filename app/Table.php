<?php
/** Tabel sisi server: pencarian, filter, urut, dan halaman (10/20/50/100). */
class Table
{
    /**
     * $o: select, from, search[], sort{key=>sql}, default(sql), filters{key=>callable|string}, where[], params[]
     */
    public static function build(array $o, array $in): array
    {
        $w = $o['where'] ?? []; $p = $o['params'] ?? [];
        $q = trim(is_string($in['q'] ?? null) ? mb_substr($in['q'], 0, 100) : '');
        if ($q !== '' && !empty($o['search'])) {
            foreach (array_slice(preg_split('/\s+/', $q), 0, 5) as $word) {
                $like = '%' . addcslashes($word, '%_\\') . '%';
                $w[] = '(' . implode(' OR ', array_map(fn($c) => "$c LIKE ?", $o['search'])) . ')';
                foreach ($o['search'] as $_) $p[] = $like;
            }
        }
        foreach ($o['filters'] ?? [] as $k => $f) {
            $v = $in[$k] ?? '';
            if (!is_scalar($v) || (string) $v === '') continue;
            if (is_string($f)) { $w[] = $f; $p[] = $v; }
            elseif ($r = $f((string) $v)) { $w[] = $r[0]; array_push($p, ...($r[1] ?? [])); }
        }
        $where = $w ? ' WHERE ' . implode(' AND ', $w) : '';
        $order = $o['default'];
        if (isset($o['sort'][$in['sort'] ?? ''])) $order = $o['sort'][$in['sort']] . (($in['dir'] ?? '') === 'desc' ? ' DESC' : ' ASC') . ', ' . $o['default'];
        return [$where, $p, $order];
    }

    public static function page(array $o, array $in): array
    {
        [$where, $p, $order] = self::build($o, $in);
        $per = (int) ($in['per'] ?? 10);
        if (!in_array($per, [10, 20, 50, 100], true)) $per = 10;
        $total = (int) Db::val("SELECT COUNT(*) FROM {$o['from']}$where", $p);
        $pages = max(1, (int) ceil($total / $per));
        $page = min(max(1, (int) ($in['page'] ?? 1)), $pages);
        $rows = Db::all("SELECT {$o['select']} FROM {$o['from']}$where ORDER BY $order LIMIT $per OFFSET " . ($page - 1) * $per, $p);
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per' => $per];
    }

    public static function date(string $v): ?string
    {
        $d = DateTime::createFromFormat('!Y-m-d', $v);
        return $d && $d->format('Y-m-d') === $v ? $v : null;
    }

    public static function range(string $col): array
    {
        return [
            'start' => fn($v) => self::date($v) ? ["$col >= ?", ["$v 00:00:00"]] : null,
            'end' => fn($v) => self::date($v) ? ["$col <= ?", ["$v 23:59:59"]] : null,
        ];
    }

    public static function export(array $o, array $in, array $cols, string $name, string $fmt): void
    {
        [$where, $p, $order] = self::build($o, $in);
        $rows = Db::q("SELECT {$o['select']} FROM {$o['from']}$where ORDER BY $order LIMIT 200000", $p);
        $file = $name . '-' . date('Ymd-His');
        header('Cache-Control: no-store');
        $gen = (function () use ($rows, $cols) {
            yield array_map(fn($c) => $c[0], array_values($cols));
            while ($r = $rows->fetch()) yield array_map(fn($k, $c) => isset($c[1]) ? $c[1]($r[$k] ?? null, $r) : ($r[$k] ?? ''), array_keys($cols), $cols);
        })();
        if ($fmt === 'xlsx') {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header("Content-Disposition: attachment; filename=\"$file.xlsx\"");
            echo Xlsx::build($gen);
        } else {
            header('Content-Type: text/csv; charset=utf-8');
            header("Content-Disposition: attachment; filename=\"$file.csv\"");
            $h = fopen('php://output', 'w');
            fwrite($h, "\xEF\xBB\xBF");
            // Awali tanda kutip pada sel yang bisa dianggap rumus oleh Excel
            foreach ($gen as $r) fputcsv($h, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'$v" : $v, $r), ',', '"', '');
        }
        exit;
    }
}
