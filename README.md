# Komunitas Literasi

Aplikasi web berbasis Laravel untuk Komunitas Literasi yang mencakup pengelolaan katalog buku digital (*Digital Library*), publikasi artikel beserta galeri foto, serta formulir **Join Us** (pendaftaran volunteer, volunteer event, dan kerja sama) yang tersimpan di dashboard **Join Us → Lihat formulir masuk**.

## Link Penting

- **Domain Produksi:** https://ppwl-uas-production.up.railway.app/
- **Video Demo UAS PPWL:** https://drive.google.com/drive/folders/1RZG4J1CdPe_TLGY6y1Ls3YNU_BEETTIw?usp=drive_link

## Akun Admin Contoh

Gunakan akun berikut untuk mencoba fitur manajemen pada halaman `/login` atau endpoint `POST /api/login`:

| Role | Username | Password |
|---|---|---|
| Admin Konten | `adminkonten` | `password123` |
| Super Admin | `superadmin` | `password123` |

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

## Catatan Deployment

Aplikasi ini di-deploy secara *live* dengan konfigurasi berikut:

- **URL Produksi:** https://ppwl-uas-production.up.railway.app/
- **Platform Hosting:** Railway
- **Database Produksi:** TiDB Cloud / MySQL
- **Penyimpanan File Upload:** Disimpan di folder `public/assets/images/` (`books`, `publications`, dll.)
- **Queue Worker:** Menjalankan `php artisan queue:work` untuk memproses background job (seperti `LogAdminActivityJob` dan `ProcessJoinUsApplicationJob`).
- **Build & Migrasi:** Menjalankan `php artisan migrate --force`, `npm run build`, serta mengatur environment variable (`APP_URL`, `DB_*`, `QUEUE_CONNECTION`, dll.) pada dashboard Railway.
- **Masa Aktif Hosting:** Menggunakan paket *trial* Railway yang aktif selama **30 hari** sejak tanggal deployment pertama (diperkirakan aktif hingga **15 Januari 2027**). Jika link produksi sudah tidak dapat diakses setelah tanggal tersebut, aplikasi tetap dapat dijalankan secara lokal mengikuti panduan instalasi di atas.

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

## Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o{ PUBLICATIONS : creates
    USERS ||--o{ BOOKS : creates
    USERS ||--o{ MEDIA_PARTNERS : creates
    USERS ||--o{ EVENTS : creates
    AUTHORS ||--o{ BOOKS : writes
    PUBLISHERS ||--o{ BOOKS : publishes
    GENRES ||--o{ BOOKS : categorizes
    PUBLICATIONS ||--o{ PUBLICATION_IMAGES : has
    EVENTS |o--o{ JOIN_US_APPLICATIONS : receives

    USERS {
        bigint id PK
        string name
        string username UK
        string email UK
        timestamp email_verified_at
        string password
        enum role
        enum status
        json privileges
        string remember_token
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }
    PUBLICATIONS {
        bigint id PK
        string title
        string slug UK
        string category
        date published_at
        text excerpt
        longtext content
        string featured_image_path
        string status
        bigint created_by FK
        timestamp created_at
        timestamp updated_at
    }
    PUBLICATION_IMAGES {
        bigint id PK
        bigint publication_id FK
        string image_path
        timestamp created_at
        timestamp updated_at
    }
    BOOKS {
        bigint id PK
        string title
        string slug UK
        bigint author_id FK
        bigint publisher_id FK
        bigint genre_id FK
        text description
        string isbn UK
        string condition
        string cover_path
        boolean is_published
        bigint created_by FK
        timestamp created_at
        timestamp updated_at
    }
    AUTHORS {
        bigint id PK
        string name
        timestamp created_at
        timestamp updated_at
    }
    PUBLISHERS {
        bigint id PK
        string name
        timestamp created_at
        timestamp updated_at
    }
    GENRES {
        bigint id PK
        string name
        timestamp created_at
        timestamp updated_at
    }
    MEDIA_PARTNERS {
        bigint id PK
        string name
        string image_path
        bigint created_by FK
        timestamp created_at
        timestamp updated_at
    }
    EVENTS {
        bigint id PK
        string name
        string slug UK
        string location
        enum registration_status
        date schedule
        date registration_deadline
        int volunteer_quota
        string form_url
        string poster_path
        string document_path
        text description
        bigint created_by FK
        timestamp created_at
        timestamp updated_at
    }
    JOIN_US_APPLICATIONS {
        bigint id PK
        string type
        string name
        string email
        string whatsapp
        string organization
        bigint event_id FK
        string availability
        text motivation
        string status
        timestamp created_at
        timestamp updated_at
    }
    NOTIFICATIONS {
        uuid id PK
        string type
        string notifiable_type
        bigint notifiable_id
        text data
        timestamp read_at
        timestamp created_at
        timestamp updated_at
    }
    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        string tokenable_type
        bigint tokenable_id
        text name
        string token UK
        text abilities
        timestamp last_used_at
        timestamp expires_at
        timestamp created_at
        timestamp updated_at
    }
    SESSIONS {
        string id PK
        bigint user_id
        string ip_address
        text user_agent
        longtext payload
        int last_activity
    }
```