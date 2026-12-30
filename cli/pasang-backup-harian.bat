@echo off
rem Membuat tugas Windows: backup SMDR setiap hari pukul 12:30. Jalankan sekali (klik kanan, Run as administrator).
set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" (echo PHP tidak ditemukan di %PHP%. Ubah lokasi di berkas ini. & pause & exit /b 1)
schtasks /Create /F /TN "SMDR PABX Backup Harian" /SC DAILY /ST 12:30 /TR "\"%PHP%\" \"%~dp0backup.php\""
pause
