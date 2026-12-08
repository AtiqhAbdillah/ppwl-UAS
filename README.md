# Komunitas Literasi

Aplikasi web berbasis Laravel untuk Komunitas Literasi.

Publikasi mendukung galeri foto yang dikelola dari halaman tambah/edit artikel dan ditampilkan di halaman publikasi. Formulir Join Us menerima pendaftaran volunteer, volunteer event, dan kerja sama; pengajuan tersimpan di dashboard **Join Us → Lihat formulir masuk**.

## Menjalankan di localhost (Windows)

Persyaratan:

- PHP 8.3 atau lebih baru, dengan ekstensi PDO SQLite aktif
- Composer
- Node.js dan npm

1. Buka terminal di folder proyek.
2. Jalankan `setup.bat` untuk memasang dependensi, menyiapkan `.env` dan database SQLite, menjalankan migrasi, serta membangun aset frontend.
3. Setelah proses setup selesai, jalankan `serve.bat`.
4. Buka [http://127.0.0.1:8000](http://127.0.0.1:8000).

Setup juga dapat dijalankan manual dari PowerShell:

```powershell
composer install
Copy-Item .env.example .env
New-Item -ItemType File -Path database\database.sqlite -Force
php artisan key:generate
php artisan migrate --force
npm ci --ignore-scripts
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Jika `.env` sudah ada, jangan menyalinnya kembali atau membuat ulang application key. Jalankan `php artisan migrate --force` setelah mengambil perubahan database. Jika aset frontend berubah, jalankan `npm run build`.
