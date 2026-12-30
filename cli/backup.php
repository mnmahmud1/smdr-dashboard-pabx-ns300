<?php
// Dipakai Windows Task Scheduler agar backup harian berjalan walau aplikasi tidak dibuka.
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__) . '/app/bootstrap.php';
try {
    Schema::migrate();
    $r = Backup::auto();
    echo $r ? "Backup dibuat: {$r['name']}\n" : "Backup hari ini sudah ada, atau backup otomatis dimatikan.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Gagal: ' . $e->getMessage() . "\n");
    exit(1);
}
