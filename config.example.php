<?php
/** Konfigurasi SMDR PABX v2. Sesuaikan bila MySQL Anda memakai user/password lain. */
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'smdr_v2',   // dibuat otomatis saat instalasi, terpisah dari database lama
        'user' => 'root',
        'pass' => '',
    ],

    // Database aplikasi lama, hanya DIBACA saat Anda memilih "Impor dari aplikasi lama".
    'legacy_db' => 'smdr',

    'timezone' => 'Asia/Jakarta',

    // Isi IP reverse proxy tepercaya (mis. Cloudflare Tunnel di PC yang sama: '127.0.0.1')
    // supaya IP pengunjung asli yang tercatat. Kosongkan bila diakses langsung di LAN.
    'trusted_proxies' => [],

    // Opsional: folder kedua untuk salinan backup, sebaiknya di disk lain. Contoh: 'D:/Backup SMDR'
    'backup_mirror' => '',
];
