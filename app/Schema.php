<?php
class Schema
{
    /** key => [default, tipe, min, max] */
    public const SETTINGS = [
        'company_name' => ['PT Jakarta Prima Cranes', 'text', 1, 100],
        'site_name' => ['Workshop Gunung Putri', 'text', 0, 100],
        'ext_digits' => ['3', 'int', 2, 5],
        'local_area_code' => ['021', 'text', 2, 5],
        'tariff_ppn' => ['0', 'int', 0, 100],
        'sli_pulse_sec' => ['60', 'int', 1, 60],
        'login_max_attempts' => ['5', 'int', 3, 20],
        'login_lock_minutes' => ['5', 'int', 1, 1440],
        'session_idle_minutes' => ['60', 'int', 5, 720],
        'session_max_hours' => ['12', 'int', 1, 72],
        'work_start' => ['06:00', 'time', 0, 0],
        'work_end' => ['20:00', 'time', 0, 0],
        'geo_lookup' => ['1', 'bool', 0, 1],
        'network_labels' => ['', 'networks', 0, 5000],
        'backup_auto' => ['1', 'bool', 0, 1],
        'backup_keep_days' => ['30', 'int', 3, 365],
        'trash_keep_days' => ['90', 'int', 0, 3650],
    ];

    public const VERSION = '4';

    /** modul => aksi yang tersedia */
    public const MODULES = [
        'dashboard' => ['Dashboard', ['read']],
        'import' => ['Impor SMDR', ['read', 'create', 'delete']],
        'calls' => ['Riwayat Panggilan', ['read', 'update', 'delete', 'export']],
        'stats' => ['Statistik', ['read']],
        'reports' => ['Laporan', ['read', 'export']],
        'employees' => ['Daftar Karyawan', ['read', 'create', 'update', 'delete', 'export']],
        'lines' => ['Saluran CO', ['read', 'create', 'update', 'delete', 'export']],
        'speeddial' => ['Speed Dial & Marking', ['read', 'create', 'update', 'delete', 'export']],
        'tariffs' => ['Tarif Telepon', ['read', 'create', 'update', 'delete']],
        'audit' => ['Audit Trail', ['read', 'export']],
        'access' => ['Akses & Perangkat', ['read', 'update']],
        'anomalies' => ['Deteksi Anomali', ['read', 'update']],
        'users' => ['Pengguna', ['read', 'create', 'update', 'delete']],
        'roles' => ['Hak Akses', ['read', 'create', 'update', 'delete']],
        'backup' => ['Backup & Restore', ['read', 'create', 'update', 'delete', 'export']],
        'trash' => ['Recycle Bin', ['read', 'update', 'delete']],
        'settings' => ['Pengaturan', ['read', 'update']],
    ];

    public static function installed(): bool
    {
        try {
            return (int) Db::val('SELECT COUNT(*) FROM users') > 0;
        } catch (PDOException $e) {
            // 1049 = database belum ada, 1146 = tabel belum ada. Galat lain (MySQL mati, password salah) tetap dilempar.
            if (in_array((int) ($e->errorInfo[1] ?? $e->getCode()), [1049, 1146], true)) return false;
            throw new ApiError('Tidak dapat terhubung ke MySQL. Pastikan MySQL di XAMPP aktif dan config.php benar.', 503, 'db');
        }
    }

    public static function create(): void
    {
        $name = cfg('db.name');
        if (!preg_match('/^\w+$/', $name)) throw new ApiError('Nama database di config.php tidak valid.', 500);
        Db::connect(false)->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        foreach (self::ddl() as $sql) Db::pdo()->exec($sql);
        if (!Db::val('SELECT COUNT(*) FROM roles')) self::seed();
        self::migrate();
    }

    /** Pembaruan struktur untuk database yang sudah terpasang. Aman dijalankan berulang; data tidak dihapus. */
    public static function migrate(): void
    {
        if (Db::setting('schema_version') === self::VERSION) return;
        if (!Db::lock('migrate', 30)) throw new ApiError('Database sedang diperbarui. Coba lagi sebentar.', 503);
        try {
            Db::resetSettings();
            if (Db::setting('schema_version') === self::VERSION) return;
            $e = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            $ts = 'created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, updated_by VARCHAR(60) NULL';
            foreach ([
                "tariff_rules (id INT AUTO_INCREMENT PRIMARY KEY, kind VARCHAR(10) NOT NULL, days VARCHAR(8) NOT NULL, km_from DECIMAL(6,1) NOT NULL, km_to DECIMAL(6,1) NULL, time_from CHAR(5) NOT NULL, time_to CHAR(5) NOT NULL, pulse_sec INT NOT NULL, price DECIMAL(10,2) NOT NULL, unit VARCHAR(6) NOT NULL, note VARCHAR(200) NULL, $ts)",
                "tariff_areas (id INT AUTO_INCREMENT PRIMARY KEY, prefix VARCHAR(15) NOT NULL UNIQUE, name VARCHAR(100) NOT NULL, km DECIMAL(6,1) NOT NULL, $ts)",
                "tariff_sli (id INT AUTO_INCREMENT PRIMARY KEY, grp TINYINT NOT NULL, name VARCHAR(100) NOT NULL, prefixes VARCHAR(1000) NOT NULL, price DECIMAL(10,2) NOT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, $ts)",
                "holidays (id INT AUTO_INCREMENT PRIMARY KEY, hdate DATE NOT NULL UNIQUE, name VARCHAR(100) NOT NULL, $ts)",
                "speed_dials (id INT AUTO_INCREMENT PRIMARY KEY, label VARCHAR(40) NOT NULL UNIQUE, number VARCHAR(30) NULL, number_guess TINYINT(1) NOT NULL DEFAULT 0, purpose VARCHAR(10) NOT NULL DEFAULT 'kontak', route_ext VARCHAR(10) NULL, note VARCHAR(255) NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, is_auto TINYINT(1) NOT NULL DEFAULT 0, $ts, KEY(number))",
                "trash (id INT AUTO_INCREMENT PRIMARY KEY, type VARCHAR(12) NOT NULL, title VARCHAR(200) NOT NULL, detail VARCHAR(300) NULL, ref BIGINT NULL, n INT NOT NULL DEFAULT 0, deleted_at DATETIME NOT NULL, deleted_by VARCHAR(60) NULL, KEY(deleted_at), KEY(type))",
                "trash_rows (id INT AUTO_INCREMENT PRIMARY KEY, trash_id INT NOT NULL, payload MEDIUMTEXT NOT NULL, KEY(trash_id))",
                "co_status_log (id INT AUTO_INCREMENT PRIMARY KEY, co VARCHAR(5) NOT NULL, status VARCHAR(12) NOT NULL, note VARCHAR(255) NULL, started_at DATETIME NOT NULL, ended_at DATETIME NULL, $ts, KEY(co,started_at))",
            ] as $sql) Db::pdo()->exec("CREATE TABLE IF NOT EXISTS $sql $e");
            $add = function (string $t, string $c, string $def) { if (!Db::all("SHOW COLUMNS FROM `$t` LIKE '$c'")) Db::pdo()->exec("ALTER TABLE `$t` ADD COLUMN `$c` $def"); };
            $add('calls', 'cost', 'DECIMAL(12,2) NOT NULL DEFAULT 0');
            $add('calls', 'tariff', 'VARCHAR(120) NULL');
            $add('calls', 'label', 'VARCHAR(40) NULL, ADD KEY (label)');
            $add('calls', 'number_cut', 'TINYINT(1) NOT NULL DEFAULT 0');
            $add('calls', 'mark_id', 'INT NULL, ADD KEY (mark_id)');
            $add('co_lines', 'status', "VARCHAR(12) NOT NULL DEFAULT 'aktif'");
            $add('co_lines', 'status_note', 'VARCHAR(255) NULL');
            $add('co_lines', 'status_since', 'DATETIME NULL');
            $add('co_lines', 'status_eta', 'DATE NULL');
            Db::tx(function () {
                Tariff::seed();
                Tariff::recalc();
                Marks::sync();
                Db::q("REPLACE INTO settings VALUES ('schema_version',?,?,'sistem')", [self::VERSION, now()]);
            });
            Db::resetSettings();
        } finally {
            Db::unlock('migrate');
        }
    }

    private static function seed(): void
    {
        $full = [];
        foreach (self::MODULES as $m => [, $acts]) $full[$m] = $acts;
        $op = ['dashboard' => ['read'], 'import' => ['read', 'create'], 'calls' => ['read', 'update', 'export'], 'stats' => ['read'],
            'reports' => ['read', 'export'], 'employees' => ['read', 'create', 'update', 'export'], 'lines' => ['read']];
        $view = ['dashboard' => ['read'], 'calls' => ['read'], 'stats' => ['read'], 'reports' => ['read'], 'employees' => ['read'], 'lines' => ['read']];
        foreach ([['Super Admin', 'Akses penuh ke seluruh menu', $full, 1], ['Operator', 'Impor data, kelola karyawan, dan laporan', $op, 0], ['Viewer', 'Hanya melihat data', $view, 0]] as [$n, $d, $p, $s]) {
            Db::insert('roles', ['name' => $n, 'description' => $d, 'permissions' => jenc($p), 'is_super' => $s, 'created_at' => now(), 'updated_at' => now(), 'updated_by' => 'sistem']);
        }
        // Contoh saluran CO. Ganti nomor dan namanya di menu Saluran CO.
        $co = [
            ['01', '021 555 0101', 'Saluran masuk utama', 'MASUK / OPERATOR', 'in', 0],
            ['02', '021 555 0102', 'Saluran keluar 1', 'KELUAR / TANPA SLI', 'out', 0],
            ['03', '021 555 0103', 'Saluran keluar 2', 'KELUAR / SLI', 'out', 1],
            ['04', '021 555 0104', 'Saluran keluar 3', 'KELUAR / TANPA SLI', 'out', 0],
            ['05', '021 555 0105', 'Saluran keluar 4', 'KELUAR / SLI', 'out', 1],
            ['06', '021 555 0106', 'Saluran keluar 5', 'KELUAR / SLI', 'out', 1],
            ['07', '021 555 0107', 'Saluran keluar 6', 'KELUAR / SLI', 'out', 1],
            ['08', '021 555 0108', 'Saluran keluar 7', 'KELUAR / SLI', 'out', 1],
            ['09', '021 555 0109', 'Saluran masuk 2', 'MASUK / LANGSUNG KE EKSTENSI', 'in', 0],
        ];
        foreach ($co as [$c, $no, $n, $d, $dir, $x]) {
            Db::insert('co_lines', ['co' => $c, 'number' => $no, 'name' => $n, 'detail' => $d, 'direction' => $dir, 'external_call' => $x, 'created_at' => now(), 'updated_at' => now(), 'updated_by' => 'sistem']);
        }
    }

    public static function ddl(): array
    {
        $e = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $ts = 'created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, updated_by VARCHAR(60) NULL';
        return array_map(fn($s) => "CREATE TABLE IF NOT EXISTS $s $e", [
            "roles (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) NOT NULL UNIQUE, description VARCHAR(200) NULL, permissions TEXT NOT NULL, is_super TINYINT(1) NOT NULL DEFAULT 0, $ts)",
            "users (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(60) NOT NULL UNIQUE, name VARCHAR(100) NOT NULL, email VARCHAR(150) NULL, password_hash VARCHAR(255) NOT NULL, role_id INT NOT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, must_change_password TINYINT(1) NOT NULL DEFAULT 0, last_login_at DATETIME NULL, last_login_ip VARCHAR(45) NULL, password_changed_at DATETIME NULL, $ts, FOREIGN KEY (role_id) REFERENCES roles(id))",
            "sessions (sid CHAR(32) PRIMARY KEY, user_id INT NOT NULL, username VARCHAR(60) NOT NULL, refresh_hash CHAR(64) NOT NULL, prev_refresh_hash CHAR(64) NULL, rotated_at DATETIME NULL, device_id VARCHAR(40) NULL, ip VARCHAR(45) NOT NULL, last_ip VARCHAR(45) NOT NULL, ua VARCHAR(400) NULL, browser VARCHAR(60) NULL, os VARCHAR(60) NULL, device_type VARCHAR(20) NULL, device_info TEXT NULL, location VARCHAR(200) NULL, created_at DATETIME NOT NULL, last_seen_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, revoked_at DATETIME NULL, revoke_reason VARCHAR(100) NULL, KEY(user_id), KEY(created_at))",
            "login_attempts (id BIGINT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(60) NOT NULL, ip VARCHAR(45) NOT NULL, device_id VARCHAR(40) NULL, ua VARCHAR(400) NULL, browser VARCHAR(60) NULL, os VARCHAR(60) NULL, device_type VARCHAR(20) NULL, location VARCHAR(200) NULL, success TINYINT(1) NOT NULL, reason VARCHAR(100) NULL, attempt_no INT NULL, created_at DATETIME NOT NULL, KEY(ip,created_at), KEY(username,created_at), KEY(created_at))",
            "login_locks (lock_key VARCHAR(80) PRIMARY KEY, label VARCHAR(200) NOT NULL, fails INT NOT NULL DEFAULT 0, lock_count INT NOT NULL DEFAULT 0, locked_until DATETIME NULL, last_fail_at DATETIME NOT NULL)",
            "audit_logs (id BIGINT AUTO_INCREMENT PRIMARY KEY, uid CHAR(24) NOT NULL UNIQUE, user_id INT NULL, username VARCHAR(60) NULL, action VARCHAR(20) NOT NULL, module VARCHAR(30) NOT NULL, record_id VARCHAR(60) NULL, description VARCHAR(500) NOT NULL, old_values MEDIUMTEXT NULL, new_values MEDIUMTEXT NULL, ip VARCHAR(45) NULL, location VARCHAR(200) NULL, device VARCHAR(150) NULL, sid CHAR(32) NULL, nav VARCHAR(40) NULL, created_at DATETIME NOT NULL, KEY(created_at), KEY(sid,module,nav), KEY(module,record_id), KEY(action))",
            "anomalies (id BIGINT AUTO_INCREMENT PRIMARY KEY, uid CHAR(24) NOT NULL UNIQUE, type VARCHAR(40) NOT NULL, severity VARCHAR(10) NOT NULL, title VARCHAR(200) NOT NULL, detail TEXT NULL, ip VARCHAR(45) NULL, location VARCHAR(200) NULL, username VARCHAR(60) NULL, sid CHAR(32) NULL, device VARCHAR(150) NULL, hits INT NOT NULL DEFAULT 1, status VARCHAR(15) NOT NULL DEFAULT 'baru', note VARCHAR(500) NULL, created_at DATETIME NOT NULL, last_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, updated_by VARCHAR(60) NULL, KEY(status,severity), KEY(last_at))",
            "ip_blocks (id INT AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(45) NOT NULL UNIQUE, reason VARCHAR(200) NOT NULL, blocked_until DATETIME NULL, $ts)",
            "ip_geo (ip VARCHAR(45) PRIMARY KEY, location VARCHAR(200) NOT NULL, fetched_at DATETIME NOT NULL)",
            "rate_hits (ip VARCHAR(45) NOT NULL, bucket INT NOT NULL, kind VARCHAR(10) NOT NULL, hits INT NOT NULL, PRIMARY KEY(ip,bucket,kind))",
            "drafts (user_id INT NOT NULL, form_key VARCHAR(80) NOT NULL, payload MEDIUMTEXT NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY(user_id,form_key))",
            "settings (`key` VARCHAR(60) PRIMARY KEY, `value` TEXT NOT NULL, updated_at DATETIME NOT NULL, updated_by VARCHAR(60) NULL)",
            "import_batches (id INT AUTO_INCREMENT PRIMARY KEY, source VARCHAR(10) NOT NULL, filename VARCHAR(255) NULL, total_lines INT NOT NULL, imported INT NOT NULL, duplicates INT NOT NULL, ignored INT NOT NULL, skipped INT NOT NULL, date_from DATE NULL, date_to DATE NULL, raw_text MEDIUMTEXT NULL, status VARCHAR(10) NOT NULL DEFAULT 'aktif', $ts, created_by VARCHAR(60) NULL, KEY(created_at))",
            "calls (id BIGINT AUTO_INCREMENT PRIMARY KEY, batch_id INT NULL, direction ENUM('internal','in','out') NOT NULL, call_at DATETIME NOT NULL, ext VARCHAR(10) NOT NULL, co VARCHAR(5) NULL, number VARCHAR(60) NULL, ring_sec INT NULL, duration_sec INT NULL, cd VARCHAR(10) NULL, acc_code VARCHAR(20) NULL, missed TINYINT(1) NOT NULL DEFAULT 0, category VARCHAR(10) NULL, raw_line VARCHAR(255) NULL, note VARCHAR(255) NULL, row_hash CHAR(40) NOT NULL, row_seq INT NOT NULL DEFAULT 1, $ts, UNIQUE KEY uq_row(row_hash,row_seq), KEY(call_at), KEY(direction,call_at), KEY(ext), KEY(number), KEY(batch_id))",
            "employees (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, nik VARCHAR(30) NULL, ext VARCHAR(10) NULL, department VARCHAR(80) NULL, position VARCHAR(80) NULL, location VARCHAR(80) NULL, email VARCHAR(150) NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, note VARCHAR(255) NULL, $ts, KEY(ext))",
            "co_lines (id INT AUTO_INCREMENT PRIMARY KEY, co VARCHAR(5) NOT NULL UNIQUE, number VARCHAR(30) NOT NULL, name VARCHAR(120) NOT NULL, detail VARCHAR(200) NULL, direction VARCHAR(5) NOT NULL DEFAULT 'out', external_call TINYINT(1) NOT NULL DEFAULT 0, $ts)",
        ]);
    }
}
