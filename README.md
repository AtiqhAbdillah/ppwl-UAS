# DOMAIN

https://ppwl-uas-production.up.railway.app/

# LINK VIDEO UAS PPWL

[https://drive.google.com/drive/folders/1RZG4J1CdPe_TLGY6y1Ls3YNU_BEETTIw?usp=drive_link]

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

## API Endpoints

Semua endpoint menggunakan prefix `/api`. Contoh base URL lokal: `http://localhost:8000/api`.

### Public

Endpoint berikut tidak memerlukan autentikasi. Rate limit login adalah 5 percobaan per menit per IP, sedangkan pengiriman formulir Join Us dibatasi 3 request per menit per IP. Route lain mengikuti rate limit API.

| Method | Endpoint | Keterangan |
|---|---|---|
| POST | `/login` | Login dan memperoleh token autentikasi |
| GET | `/home` | Data halaman utama |
| GET | `/about` | Data halaman tentang |
| GET | `/settings` | Pengaturan dan informasi publik |
| GET | `/books` | Daftar buku terbit; mendukung pencarian, filter, dan pagination |
| GET | `/books/{slug}` | Detail buku berdasarkan slug |
| GET | `/genres` | Daftar genre dan jumlah buku terbit |
| GET | `/publishers` | Daftar penerbit dan jumlah buku terbit |
| GET | `/categories` | Alias untuk `/genres` |
| GET | `/tags` | Alias untuk `/publishers` |
| GET | `/publications` | Daftar publikasi |
| GET | `/publications/{slug}` | Detail publikasi berdasarkan slug |
| GET | `/media-partners` | Daftar mitra media |
| GET | `/join-us` | Informasi volunteer, kolaborasi, dan event |
| POST | `/join-us` | Mengirim pengajuan volunteer, event, atau kolaborasi |
| GET | `/events` | Daftar event volunteer |
| GET | `/events/{slug}` | Detail event berdasarkan slug |

### Memerlukan autentikasi Sanctum

Kirim token dari endpoint login melalui header `Authorization: Bearer <token>`.

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/me` | Informasi pengguna yang sedang login |
| POST | `/logout` | Logout dan mencabut token saat ini |
| GET | `/admin/dashboard` | Ringkasan data dashboard |
| GET | `/admin/books` | Daftar buku untuk admin |
| POST | `/admin/books` | Menambahkan buku |
| PUT | `/admin/books/{id}` | Memperbarui buku |
| DELETE | `/admin/books/{id}` | Menghapus buku |
| GET | `/admin/publications` | Daftar publikasi untuk admin |
| POST | `/admin/publications` | Menambahkan publikasi |
| PUT | `/admin/publications/{id}` | Memperbarui publikasi |
| DELETE | `/admin/publications/{id}` | Menghapus publikasi |
| POST | `/admin/media-partners` | Menambahkan mitra media |
| PUT | `/admin/media-partners/{id}` | Memperbarui mitra media |
| DELETE | `/admin/media-partners/{id}` | Menghapus mitra media |
| PUT | `/admin/join-us` | Memperbarui pengaturan Join Us |
| POST | `/admin/events` | Menambahkan event |
| PUT | `/admin/events/{id}` | Memperbarui event |
| DELETE | `/admin/events/{id}` | Menghapus event |
| PUT | `/admin/settings` | Memperbarui pengaturan aplikasi |
| GET | `/admin/users` | Daftar pengguna |
| POST | `/admin/users` | Menambahkan pengguna |
| GET | `/admin/users/{username}` | Detail pengguna |
| PUT | `/admin/users/{username}` | Memperbarui pengguna |
| PATCH | `/admin/users/{username}/deactivate` | Menonaktifkan pengguna |
| PATCH | `/admin/users/{username}/restore` | Memulihkan pengguna |
| DELETE | `/admin/users/{username}/force-delete` | Menghapus pengguna secara permanen |
| POST | `/admin/users/{username}/transfer-super-admin` | Memindahkan peran super admin |