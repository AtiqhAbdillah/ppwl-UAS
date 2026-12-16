<?php

namespace Database\Seeders;

use App\Models\Publication;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PublicationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $userId = User::first()->id ?? 1;

        $articles = [
            [
                'image' => 'publication-1.jpg',
                'category' => 'Sosial',
                'date' => '2026-10-05',
                'title' => 'Semangat 20 Relawan Membina 2 Perpustakaan Desa di Wilayah Tambun Selatan',
                'content' => '<p>Gerobak Angkasa merupakan perpustakaan keliling yang menjadi ujung tombak pergerakan Komunitas Literasi Remaja Tambun Selatan. Gerobak ini membawa ratusan buku bacaan anak langsung ke lingkungan tempat tinggal anak-anak di 6 desa dan 1 kelurahan.</p><p>Dipandu oleh 20 sukarelawan aktif, kegiatan Gerobak Angkasa tidak hanya menyajikan buku, namun juga menghidupkan ruang membaca bersama, pendampingan belajar, dan cerita gembira bagi lebih dari 400 anak-anak yang telah merasakan dampak positifnya.</p><p>Melalui dua perpustakaan desa binaan, para relawan terus menjaga semangat belajar dan memastikan setiap anak dapat menemukan bacaan yang menyenangkan dan bermakna.</p>',
            ],
            [
                'image' => 'publication-2.jpg',
                'category' => 'Pendidikan',
                'date' => '2026-08-15',
                'title' => 'Semangat Membaca Anak-anak bersama Gerobak Angkasa',
                'content' => '<p>Kegiatan membaca bersama anak-anak di desa binaan berlangsung meriah. Puluhan anak berkumpul mengelilingi gerobak baca dengan antusiasme tinggi untuk memilih buku kesukaan mereka.</p><p>Para relawan turut mendampingi proses membaca, memberikan penjelasan cerita, dan memfasilitasi sesi tanya jawab singkat yang mengasah pemahaman anak-anak.</p>',
            ],
            [
                'image' => 'publication-3.jpg',
                'category' => 'Sosial',
                'date' => '2026-08-25',
                'title' => 'Gerobak Angkasa Hadirkan Perpustakaan Keliling',
                'content' => '<p>Perpustakaan keliling menjadi solusi efektif dalam menjangkau wilayah pemukiman yang minim akses fasilitas membaca umum. Dengan armada yang fleksibel, buku-buku diposisikan lebih dekat dengan keseharian anak-anak.</p>',
            ],
            [
                'image' => 'publication-1.jpg',
                'category' => 'Pendidikan',
                'date' => '2026-08-12',
                'title' => 'Ruang Baca Bersama Tumbuhkan Minat Literasi Anak',
                'content' => '<p>Pendampingan membaca secara intensif membantu anak-anak memahami isi bacaan dengan suasana yang leluasa dan komunikatif. Pendekatan ini terbukti meningkatkan daya ingat dan minat baca secara bertahap.</p>',
            ],
            [
                'image' => 'publication-2.jpg',
                'category' => 'Sosial',
                'date' => '2026-08-08',
                'title' => 'Relawan Hadir Membuka Akses Bacaan di Desa',
                'content' => '<p>Dukungan nyata diberikan oleh para relawan dengan membuka ruang belajar terbuka di pelataran balai warga. Orang tua dan anak-anak dapat hadir bersama menikmati fasilitas buku gratis.</p>',
            ],
            [
                'image' => 'publication-3.jpg',
                'category' => 'Pendidikan',
                'date' => '2026-08-02',
                'title' => 'Perpustakaan Keliling Menjangkau Pembaca Muda',
                'content' => '<p>Program rutin mingguan ini secara konsisten membawa keceriaan dan pengalaman belajar baru bagi pembaca usia sekolah dasar hingga remaja awal.</p>',
            ],
            [
                'image' => 'publication-1.jpg',
                'category' => 'Sosial',
                'date' => '2026-07-28',
                'title' => 'Kolaborasi Warga dan Relawan untuk Literasi',
                'content' => '<p>Sinergi antara tokoh masyarakat, warga lokal, dan jaringan relawan memperkuat ekosistem literasi desa sehingga kegiatan membaca berjalan berkelanjutan.</p>',
            ],
            [
                'image' => 'publication-2.jpg',
                'category' => 'Pendidikan',
                'date' => '2026-07-21',
                'title' => 'Belajar dan Bercerita Bersama Gerobak Angkasa',
                'content' => '<p>Sesi mendongeng (storytelling) interaktif disajikan untuk melatih keberanian serta kemampuan mendengarkan dan mengemukakan pendapat bagi anak-anak.</p>',
            ],
            [
                'image' => 'publication-3.jpg',
                'category' => 'Sosial',
                'date' => '2026-07-14',
                'title' => 'Gerakan Literasi dari Tambun Selatan',
                'content' => '<p>Gerakan ini lahir dari kepedulian pemuda lokal untuk memastikan generasi penerus memiliki kecintaan pada ilmu pengetahuan dan bahan bacaan berkualitas.</p>',
            ],
            [
                'image' => 'publication-1.jpg',
                'category' => 'Partnership',
                'date' => '2026-08-20',
                'title' => 'Penyaluran Buku Bacaan Bermutu',
                'content' => '<p>Dalam rangka memperluas akses bahan bacaan berkualitas bagi anak-anak di pelosok Tambun Selatan, Komunitas Literasi Remaja bersinergi dengan mitra korporasi dalam program Penyaluran Buku Bacaan Bermutu.</p><p>Ratusan eksemplar buku cerita bergambar, ensiklopedia anak, dan buku pengetahuan dasar telah diserahterimakan dan didistribusikan ke perpustakaan desa binaan. Kolaborasi ini membuktikan bahwa sinergi pentahelix mampu menggerakkan literasi masyarakat secara nyata.</p>',
            ],
            [
                'image' => 'publication-2.jpg',
                'category' => 'Partnership',
                'date' => '2026-08-15',
                'title' => 'Kelas Membaca & Mendongeng',
                'content' => '<p>Kegiatan kelas membaca dan mendongeng berlangsung dengan penuh keceriaan bersama perwakilan mitra kolaborasi. Relawan dan staf mitra turun langsung berinteraksi dengan anak-anak melalui metode membaca nyaring (read aloud).</p><p>Kolaborasi ini tidak hanya memberikan edukasi, namun juga membangkitkan rasa percaya diri serta keceriaan anak-anak di ruang baca komunitas.</p>',
            ],
            [
                'image' => 'publication-3.jpg',
                'category' => 'Partnership',
                'date' => '2026-08-01',
                'title' => 'Armada Gerobak Angkasa Bergerak',
                'content' => '<p>Melalui dukungan sarana operasional dari mitra perbankan dan komunitas lokal, Armada Gerobak Angkasa Bergerak kini dapat memperluas jangkauan pelayanannya hingga ke pemukiman warga terjauh.</p><p>Peresmian rute baru ini diharapkan mempermudah anak-anak desa meminjam buku secara cuma-cuma dan menikmati fasilitas membaca kapan saja.</p>',
            ],
            [
                'image' => 'publication-1.jpg',
                'category' => 'Partnership',
                'date' => '2026-07-25',
                'title' => 'Penyediaan Fasilitas Pojok Baca Ramah Anak',
                'content' => '<p>Bersama mitra BUMN, Komunitas Literasi Remaja Tambun Selatan meresmikan pojok baca ramah anak di balai pertemuan desa. Fasilitas ini dilengkapi dengan karpet baca, meja bundar ramah anak, dan koleksi ensiklopedia sains bergambar.</p><p>Dukungan berkelanjutan dari para mitra membantu mewujudkan lingkungan membaca yang nyaman dan inklusif bagi seluruh lapisan masyarakat.</p>',
            ],
            [
                'image' => 'publication-2.jpg',
                'category' => 'Partnership',
                'date' => '2026-07-18',
                'title' => 'Pengabdian Mahasiswa KKN untuk Literasi Desa',
                'content' => '<p>Program kerja sama kemitraan perguruan tinggi membawa puluhan mahasiswa KKN terjun langsung mendampingi adik-adik di Tambun Selatan. Sinergi ini memperkuat program pengajaran literasi dasar dan numerasi menyenangkan.</p>',
            ],

            [
                'image' => 'publication-1.jpg',
                'category' => 'Liputan Media',
                'date' => '2026-10-18',
                'title' => 'Gerobak Angkasa Tambun Selatan Hadirkan Ruang Baca Keliling bagi Anak Desa',
                'url' => 'https://radarbekasi.id',
            ],
            [
                'image' => 'publication-2.jpg',
                'category' => 'Liputan Media',
                'date' => '2026-09-02',
                'title' => 'Menjaga Nyala Literasi Anak Melalui Gerakan Relawan Muda di Bekasi',
                'url' => 'https://www.kompasiana.com',
            ],
            [
                'image' => 'publication-3.jpg',
                'category' => 'Liputan Media',
                'date' => '2026-08-14',
                'title' => 'Kolaborasi Komunitas Literasi Remaja Perluas Akses Buku Bacaan Bermutu',
                'url' => 'https://bekasikini.com',
            ],
        ];

        foreach ($articles as $item) {
            Publication::updateOrCreate(
                ['slug' => Str::slug($item['title'])],
                [
                    'title' => $item['title'],
                    'category' => $item['category'],
                    'published_at' => $item['date'],
                    'content' => $item['content'] ?? $item['url'] ?? null,
                    'featured_image_path' => $item['image'],
                    'status' => 'published',
                    'created_by' => $userId,
                ]
            );
        }
    }
}
