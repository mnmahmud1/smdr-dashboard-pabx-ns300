<?php
class Db
{
    private static ?PDO $pdo = null;

    public static function connect(bool $withDb = true): PDO
    {
        $c = cfg('db');
        $dsn = "mysql:host={$c['host']};port={$c['port']};charset=utf8mb4" . ($withDb ? ";dbname={$c['name']}" : '');
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO', time_zone='" . date('P') . "'");
        return $pdo;
    }

    public static function pdo(): PDO
    {
        return self::$pdo ??= self::connect();
    }

    public static function q(string $sql, array $p = []): PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        $st->execute(array_map(fn($v) => is_bool($v) ? (int) $v : $v, $p));
        return $st;
    }

    public static function all(string $sql, array $p = []): array { return self::q($sql, $p)->fetchAll(); }
    public static function row(string $sql, array $p = []): ?array { return self::q($sql, $p)->fetch() ?: null; }
    public static function val(string $sql, array $p = []) { return self::q($sql, $p)->fetchColumn(); }

    /** Nama kolom selalu berasal dari kode, bukan dari input pengguna. */
    public static function insert(string $t, array $d): int
    {
        $cols = array_keys($d);
        self::q("INSERT INTO `$t` (`" . implode('`,`', $cols) . "`) VALUES (" . implode(',', array_fill(0, count($cols), '?')) . ")", array_values($d));
        return (int) self::pdo()->lastInsertId();
    }

    public static function update(string $t, array $d, string $where, array $p = []): int
    {
        $set = implode(',', array_map(fn($c) => "`$c`=?", array_keys($d)));
        return self::q("UPDATE `$t` SET $set WHERE $where", array_merge(array_values($d), $p))->rowCount();
    }

    public static function tx(callable $fn)
    {
        $pdo = self::pdo();
        if ($pdo->inTransaction()) return $fn();
        $pdo->beginTransaction();
        try {
            $r = $fn();
            $pdo->commit();
            return $r;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public static function in(array $a): string { return implode(',', array_fill(0, count($a), '?')); }

    public static function lock(string $name, int $wait = 5): bool
    {
        return (int) self::val('SELECT GET_LOCK(?,?)', [cfg('db.name') . ':' . substr($name, 0, 40), $wait]) === 1;
    }
    public static function unlock(string $name): void
    {
        self::val('SELECT RELEASE_LOCK(?)', [cfg('db.name') . ':' . substr($name, 0, 40)]);
    }

    private static ?array $settings = null;
    public static function setting(string $k)
    {
        if (self::$settings === null) {
            self::$settings = [];
            foreach (self::all('SELECT `key`,`value` FROM settings') as $r) self::$settings[$r['key']] = $r['value'];
        }
        return self::$settings[$k] ?? (Schema::SETTINGS[$k][0] ?? null);
    }
    public static function resetSettings(): void { self::$settings = null; }
}
