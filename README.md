# SMDR Dashboard PABX Panasonic KX-NS300 (V2)

Aplikasi web untuk membaca, menyimpan, dan melaporkan data panggilan (SMDR) dari PABX **Panasonic KX-NS300**. Tempel teks mentah dari terminal PABX, periksa preview, lalu simpan. Setelah itu tersedia statistik, estimasi biaya, dan laporan per ekstensi.

![Dashboard SMDR PABX](docs/images/dashboard.webp)

![PHP](https://img.shields.io/badge/PHP-7.4%20%7C%208.x-777BB4) ![MariaDB](https://img.shields.io/badge/MariaDB-MySQL-003545) ![XAMPP](https://img.shields.io/badge/XAMPP-siap%20pakai-FB7A24) ![Versi](https://img.shields.io/badge/versi-2.3.2-0070B8)

> Semua nama, nomor telepon, dan angka pada gambar adalah **data simulasi**.

## Daftar isi
- [Pembaruan dari V1](#pembaruan-dari-v1)
- [Tampilan aplikasi](#tampilan-aplikasi)
- [Instalasi](#instalasi)
- [Akun bawaan](#akun-bawaan)
- [Cara penggunaan](#cara-penggunaan)
- [Penjelasan fitur](#penjelasan-fitur)
- [Hak akses bawaan](#hak-akses-bawaan)
- [Keamanan](#keamanan)
- [Backup dan pindah server](#backup-dan-pindah-server)
- [Pemecahan masalah](#pemecahan-masalah)
- [Struktur folder](#struktur-folder)

## Pembaruan dari V1
Proyek ini adalah pembaruan dari versi lama. Aplikasinya ditulis ulang dengan database terpisah, jadi V1 tetap bisa dipakai berdampingan.

| Versi | Repositori |
|---|---|
| **V1** (lama) | https://github.com/mnmahmud1/smdrPabxNS300.git |
| **V2** (terbaru, repositori ini) | https://github.com/mnmahmud1/smdr-dashboard-pabx-ns300.git |

| Bagian | V1 | V2 |
|---|---|---|
| Input data | Diolah dulu dengan skrip di Google Colab, lalu diunggah sebagai CSV | Tempel teks mentah atau pilih berkas `.TXT`, langsung dengan preview |
| Panggilan keluar dan tak terjawab | Sebagian tidak tersimpan | Dibaca dan dibedakan: internal, masuk, keluar, tak terjawab, transfer |
| Data ganda | Tidak dikenali otomatis | Dikenali dan dilewati otomatis |
| Biaya | Tarif tunggal per menit | Estimasi tarif IndiHome: lokal, interlokal, seluler, SLI |
| Laporan | Laporan umum | Umum, per ekstensi, serta speed dial & marking; cetak/PDF dan Excel |
| Pengguna | Tanpa login | Login, peran, dan izin per menu |
| Keamanan | – | Audit trail, penguncian login, deteksi anomali |
| Pemulihan data | – | Backup harian, restore, dan Recycle Bin |
| Tampilan | Satu tema | Terang/gelap, layar penuh, nyaman di ponsel |

Data V1 dapat disalin lewat **Impor SMDR > Dari aplikasi lama**. Bila berkas `.TXT` aslinya masih ada, lebih baik impor berkas itu karena isinya lebih lengkap.

## Tampilan aplikasi
Klik gambar untuk memperbesar.

| Impor dengan preview | Riwayat panggilan | Statistik |
|:---:|:---:|:---:|
| [<img src="docs/images/impor.webp" width="280" alt="Impor SMDR dengan preview">](docs/images/impor.webp) | [<img src="docs/images/riwayat.webp" width="280" alt="Riwayat panggilan">](docs/images/riwayat.webp) | [<img src="docs/images/statistik.webp" width="280" alt="Statistik">](docs/images/statistik.webp) |
| **Laporan per ekstensi** | **Laporan speed dial** | **Tarif telepon** |
| [<img src="docs/images/laporan-ekstensi.webp" width="280" alt="Laporan per ekstensi">](docs/images/laporan-ekstensi.webp) | [<img src="docs/images/laporan-speed-dial.webp" width="280" alt="Laporan speed dial dan marking">](docs/images/laporan-speed-dial.webp) | [<img src="docs/images/tarif.webp" width="280" alt="Tarif telepon">](docs/images/tarif.webp) |
| **Saluran CO** | **Speed dial & marking** | **Hak akses** |
| [<img src="docs/images/saluran-co.webp" width="280" alt="Saluran CO">](docs/images/saluran-co.webp) | [<img src="docs/images/speed-dial.webp" width="280" alt="Speed dial dan marking">](docs/images/speed-dial.webp) | [<img src="docs/images/hak-akses.webp" width="280" alt="Hak akses">](docs/images/hak-akses.webp) |
| **Audit trail** | **Backup & restore** | **Recycle Bin** |
| [<img src="docs/images/audit.webp" width="280" alt="Audit trail">](docs/images/audit.webp) | [<img src="docs/images/backup.webp" width="280" alt="Backup dan restore">](docs/images/backup.webp) | [<img src="docs/images/recycle-bin.webp" width="280" alt="Recycle Bin">](docs/images/recycle-bin.webp) |
| **Akses & perangkat** | **Mode gelap** | **Halaman login** |
| [<img src="docs/images/akses.webp" width="280" alt="Akses dan perangkat">](docs/images/akses.webp) | [<img src="docs/images/dashboard-gelap.webp" width="280" alt="Mode gelap">](docs/images/dashboard-gelap.webp) | [<img src="docs/images/login.webp" width="280" alt="Halaman login">](docs/images/login.webp) |

<p align="center"><img src="docs/images/ponsel.webp" width="230" alt="Tampilan di ponsel"><br><sub>Tampilan di ponsel</sub></p>

## Instalasi
Kebutuhan: XAMPP dengan PHP 7.4 atau 8.x dan MySQL/MariaDB. Tidak perlu Composer, Node.js, atau koneksi internet.

1. Unduh kode ke folder `htdocs`:
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/mnmahmud1/smdr-dashboard-pabx-ns300.git smdr-pabx-v2
   ```
2. Salin `config.example.php` menjadi `config.php`. Bila MySQL memakai password, isi di sana.
3. Nyalakan **Apache** dan **MySQL** di XAMPP Control Panel.
4. Siapkan database dengan **salah satu** cara:

   **Cara A, lewat aplikasi (disarankan).** Dari komputer server, buka `http://localhost/smdr-pabx-v2/`. Isi nama, username, dan password Super Admin. Database dibuat otomatis dan tidak ada akun bawaan.

   **Cara B, lewat berkas SQL.** Di phpMyAdmin, buka tab **Import**, pilih `database/smdr_v2.sql`, lalu jalankan. Setelah itu login dengan akun bawaan di bawah.
5. Lengkapi **Pengaturan**, **Saluran CO**, dan **Daftar Karyawan**. Saluran CO yang terpasang hanya contoh, jadi ganti dengan nomor Anda.

`database/smdr_v2.sql` hanya berisi struktur tabel dan data awal (peran, tarif, hari libur, contoh saluran CO). **Log panggilan tidak disertakan.** Berkas ini tidak menghapus tabel yang sudah ada.

## Akun bawaan
Hanya berlaku bila database dipasang lewat **Cara B**.

| Username | Password | Peran |
|---|---|---|
| `admin` | `Ganti-Saya-2026` | Super Admin |

Password ini tertulis di repositori, jadi aplikasi **mewajibkan penggantian saat login pertama**. Login pertama sebaiknya dilakukan sebelum aplikasi dibuka ke jaringan. Password baru minimal 10 karakter serta memuat huruf dan angka.

Pengguna lain dibuat di menu **Pengguna**.

## Cara penggunaan
1. **Ambil data dari PABX.** Buka SMDR lewat HyperTerminal, PuTTY, atau aplikasi sejenis, lalu salin teksnya atau simpan sebagai `.TXT`.
2. **Tempel di menu Impor SMDR**, atau pilih satu maupun beberapa berkas sekaligus.
3. **Periksa preview:**

   | Status | Artinya |
   |---|---|
   | Siap disimpan | Terbaca utuh dan belum ada di database |
   | Perlu dicek | Terbaca tetapi janggal; disimpan hanya bila dicentang |
   | Tidak terbaca | Rusak atau terpotong; bisa diperbaiki lewat ikon pensil |
   | Sudah ada | Pernah diimpor, dilewati |
   | Bukan panggilan | Header, prompt password, atau alarm PABX |

4. **Klik Simpan.** Impor yang keliru dapat dibatalkan dari **Riwayat impor**.
5. **Tarik laporan** di menu **Laporan**: pilih tab, periode, lalu cetak/simpan PDF atau unduh Excel.

### Format yang dibaca
```text
08/09/26 01:29PM   101    EXT223
08/09/26 01:29PM   101 01 <I>622155501234           0'04 00:00'38
29/12/26 04:17PM   302 01 <I>BLOKIR 1 6281200000001 0'14 00:00'10
10/09/26 09:33AM   109 03 5550123                        00:01'12
```

| Pola | Dibaca sebagai |
|---|---|
| `EXT223` | Panggilan internal |
| `<I>nomor` | Panggilan **masuk** |
| `<I>NAMA nomor` | Panggilan masuk dari nomor yang ditandai di speed dial PABX |
| Nomor lewat CO tanpa `<I>` | Panggilan **keluar** |
| Kolom `CD`: `NA` / `TR` | Tak terjawab / transfer |

## Penjelasan fitur

### Data panggilan dan analitik
| Menu | Fungsi |
|---|---|
| **Dashboard** | Ringkasan bulan berjalan, tren 12 bulan, panggilan terbaru, dan kondisi saluran |
| **Impor SMDR** | Tempel teks atau pilih berkas, preview, deteksi data ganda, pembatalan impor, dan penyalinan dari V1 |
| **Riwayat Panggilan** | Semua panggilan dengan pencarian, filter, perbaikan data, dan ekspor Excel/CSV |
| **Statistik** | Tren, jam sibuk, ekstensi teraktif, nomor tersering, dan pemakaian CO |
| **Laporan** | Laporan umum, per ekstensi, serta speed dial & marking; siap cetak A4 |

### Data master
| Menu | Fungsi |
|---|---|
| **Daftar Karyawan** | Memberi nama pada nomor ekstensi |
| **Saluran CO** | Daftar saluran luar, status maintenance/trouble beserta riwayatnya, dan saluran yang tidak meneruskan nomor penelepon |
| **Speed Dial & Marking** | Nomor yang ditandai di PABX untuk diblokir, dirutekan, atau dikenali; terdaftar otomatis saat impor |
| **Tarif Telepon** | Tarif lokal, interlokal, seluler, dan SLI Grup I–VII, serta alat cek tarif |

### Keamanan dan sistem
| Menu | Fungsi |
|---|---|
| **Audit Trail** | Mencatat siapa membuka, menambah, mengubah, menghapus, atau mengekspor data |
| **Akses & Perangkat** | Sesi login, IP, lokasi, perangkat, percobaan gagal, dan blokir IP |
| **Deteksi Anomali** | Peringatan tebak password, token palsu, perangkat baru, dan penghapusan massal |
| **Pengguna** dan **Hak Akses** | Akun serta izin lihat, tambah, ubah, hapus, dan ekspor per menu |
| **Backup & Restore** | Backup harian otomatis, manual, unggah, unduh, dan pemulihan |
| **Recycle Bin** | Data yang dihapus bisa dipulihkan; dibersihkan otomatis setelah 90 hari (dapat diubah) |
| **Pengaturan** | Identitas perusahaan, digit ekstensi, kode area, keamanan login, dan masa simpan |

Isian formulir disimpan sebagai draf otomatis. Tema, warna aksen, dan sidebar dapat diatur tiap pengguna.

### Catatan perhitungan biaya
Biaya adalah **estimasi**, bukan tagihan resmi. Tarif diambil dari [halaman IndiHome Telepon](https://www.telkomsel.com/indihome/telepon) pada 29 Desember 2026 dan dapat diubah di aplikasi.
- Data PABX tidak memuat jarak. Jarak interlokal diperkirakan garis lurus dari Gunung Putri, Bogor, ke kota kode area. Sesuaikan di **Tarif Telepon > Jarak kode area** bila lokasi Anda berbeda.
- Panggilan seluler dianggap berjarak 0–30 km. Lokal 021 dianggap di atas 20 km, kecuali 021-879.
- SLI dibulatkan per menit. PPN bernilai 0% sampai diisi di Pengaturan.

### Nomor yang "Tidak tercatat"
PABX kadang menulis `<I>` tanpa nomor. Penyebabnya ditampilkan di bawah nomor. Bila satu saluran selalu kosong, periksa layanan Caller ID dari operator dan deteksi Caller ID untuk port CO itu di PABX.

Kolom nomor PABX hanya memuat 22 karakter setelah `<I>`. Pakai nama speed dial yang pendek agar nomornya tidak terpotong.

## Hak akses bawaan
| Peran | Yang dapat dilakukan |
|---|---|
| **Super Admin** | Semua menu dan tindakan |
| **Operator** | Impor data, ubah panggilan dan karyawan, lihat statistik, tarik laporan |
| **Viewer** | Hanya melihat dashboard, riwayat, statistik, laporan, karyawan, dan saluran CO |

Peran dapat diubah atau ditambah di menu **Hak Akses**.

## Keamanan
- Login memakai JWT berumur 10 menit di cookie HttpOnly dengan refresh token sekali pakai. Sesi dapat dihentikan dari server.
- Salah password berulang mengunci browser sementara; lama kunci berlipat dua bila terulang.
- `config.php`, `storage/secret.php`, backup, dan log dikecualikan lewat `.gitignore`. **Jangan mengunggahnya.** Bila `secret.php` bocor, hapus berkasnya; semua orang akan login ulang.
- Beri password pada user `root` MySQL, karena bawaan XAMPP kosong.
- Pastikan `AllowOverride All` aktif. Membuka `/storage/secret.php` lewat browser harus menghasilkan **403**.
- Bila dibuka dari internet, wajib HTTPS. Di belakang Cloudflare Tunnel, isi `trusted_proxies` di `config.php` agar IP pengunjung asli yang tercatat.

## Backup dan pindah server
Backup dibuat otomatis saat aplikasi pertama dipakai setiap hari. Agar tetap berjalan walau aplikasi tidak dibuka, jalankan `cli\pasang-backup-harian.bat` sebagai administrator. **Jalankan ulang bila folder aplikasi dipindah.** Isi `backup_mirror` di `config.php` untuk salinan di disk lain.

Pindah server: pasang aplikasi di server baru, unggah berkas backup di **Backup & Restore**, lalu klik **Pulihkan**.

## Pemecahan masalah
| Masalah | Solusi |
|---|---|
| Tidak dapat terhubung ke MySQL | Pastikan MySQL di XAMPP aktif dan `config.php` benar |
| Halaman instalasi ditolak | Buka lewat `http://localhost` dari komputer server |
| Tampilan lama masih muncul setelah pembaruan | Tekan `Ctrl+F5` |
| Terkunci karena salah password | Tunggu waktunya habis, atau minta Super Admin membuka di **Akses & Perangkat > Penguncian** |
| Galat lain | Periksa `storage/logs/php-error.log` |

**Lupa password Super Admin:** buat hash baru, lalu tempel ke kolom `password_hash` pada tabel `users` lewat phpMyAdmin.
```bat
C:\xampp\php\php.exe -r "echo password_hash('PasswordBaruAnda123', PASSWORD_BCRYPT);"
```

## Struktur folder
```text
smdr-pabx-v2/
├── api.php               Pintu masuk API
├── index.php             Halaman aplikasi
├── config.example.php    Contoh konfigurasi (salin menjadi config.php)
├── app/                  Logika PHP: parser, tarif, login, laporan, backup
├── assets/               CSS, JavaScript, ikon, font
├── cli/                  Backup harian lewat Windows Task Scheduler
├── database/             smdr_v2.sql, tanpa log panggilan
├── docs/images/          Gambar simulasi untuk README
└── storage/              Backup, log, dan kunci rahasia (tidak diunggah)
```

Pustaka pihak ketiga yang disertakan: [Chart.js](https://www.chartjs.org/), [Heroicons](https://heroicons.com/), dan font [Inter](https://rsms.me/inter/).
