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

## Environment Variables di Vercel dengan TiDB

Deploy aplikasi sebagai container Laravel menggunakan `Dockerfile`, bukan sebagai situs statis Vite. `vercel.json` mengarahkan semua request ke aplikasi Laravel dalam container.

Jika project Vercel yang sudah ada masih meminta output directory `dist`, ubah **Framework Preset** di **Project Settings → Build and Deployment** menjadi **Container**, lalu hapus nilai **Output Directory** yang diatur manual. Pastikan **Root Directory** menunjuk ke folder repository ini. Build container memerlukan Docker; Vercel membangunnya saat deployment.

Gunakan [`.env.vercel.example`](./.env.vercel.example) sebagai daftar variabel untuk **Project Settings → Environment Variables** di Vercel. Jangan unggah `.env` lokal atau menyimpan password TiDB maupun `APP_KEY` ke repository.

1. Isi `APP_KEY` dengan hasil `php artisan key:generate --show`, dan isi `APP_URL` dengan URL production Vercel Anda.
2. Ambil host, port, nama database, username, dan password dari menu **Connect** di TiDB Cloud. Masukkan nilainya ke `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`. `DB_CONNECTION` tetap `mysql`.
3. TiDB Cloud Starter/Essential mewajibkan TLS. `MYSQL_ATTR_SSL_CA` harus menunjuk ke CA bundle yang tersedia pada runtime PHP deployment; sesuaikan path tersebut dengan runtime yang dipakai. Untuk tipe cluster TiDB lain, ikuti pengaturan TLS yang ditampilkan pada menu **Connect**.
4. Jalankan migrasi database terhadap TiDB sebelum deployment pertama dan setelah ada migrasi baru, misalnya dari lingkungan yang memiliki akses ke database dengan `php artisan migrate --force`. Jangan menjalankan migrasi otomatis saat container mulai karena beberapa instance dapat mulai bersamaan.
5. Atur variabel untuk environment **Production** (dan Preview bila diperlukan), lalu redeploy agar nilainya digunakan.

`SESSION_DRIVER=database` menyimpan session secara persisten di TiDB; tabel `sessions` dibuat oleh migrasi aplikasi. `CACHE_STORE=array` dan `QUEUE_CONNECTION=sync` menghindari ketergantungan pada proses lokal yang tidak persisten di serverless. `FILESYSTEM_DISK=local` tidak menyediakan penyimpanan file persisten; gunakan object storage bila aplikasi perlu menyimpan upload di production.
