<?php

namespace Tests\Feature;

use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicationGalleryTest extends TestCase
{
    use RefreshDatabase;

    public function test_publication_detail_shows_other_published_articles_in_a_lightbox_carousel(): void
    {
        $user = User::factory()->create();
        $publication = Publication::create([
            'title' => 'Berita Utama',
            'slug' => 'berita-utama',
            'category' => 'Sosial',
            'content' => 'Deskripsi berita utama.',
            'status' => 'published',
            'created_by' => $user->id,
        ]);
        $related = Publication::create([
            'title' => 'Berita Lainnya',
            'slug' => 'berita-lainnya',
            'category' => 'Sosial',
            'content' => 'Deskripsi berita lainnya.',
            'featured_image_path' => 'berita-lainnya.jpg',
            'status' => 'published',
            'created_by' => $user->id,
        ]);

        $this->get(route('publications.show', $publication->slug))
            ->assertOk()
            ->assertSee('Publikasi Terkait')
            ->assertSee('data-related-carousel', false)
            ->assertSee('data-gallery-image=', false)
            ->assertSee('Berita Lainnya')
            ->assertSee(route('publications.show', $related->slug), false);
    }

    public function test_admin_can_add_and_remove_publication_gallery_images(): void
    {
        $admin = User::factory()->create();
        $originalPublicPath = app()->make('path.public');
        $testPublicPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'literasi-publication-gallery-'.Str::uuid();
        app()->instance('path.public', $testPublicPath);

        try {
            $imageContents = file_get_contents(public_path('assets/images/publications/publication-1.jpg'));

            $response = $this->actingAs($admin)->post(route('admin.publications.store'), [
                'title' => 'Dokumentasi Kegiatan Literasi',
                'category' => 'Sosial',
                'published_at' => '2026-12-08',
                'content' => 'Cerita kegiatan literasi.',
                'status' => 'published',
                'gallery_images' => [
                    UploadedFile::fake()->createWithContent('kegiatan.jpg', $imageContents),
                ],
            ]);

            $response->assertRedirect(route('admin.publications.index'));
            $publication = Publication::with('galleryImages')->firstOrFail();
            $this->assertCount(1, $publication->galleryImages);
            $imageId = $publication->galleryImages->first()->id;

            $this->get(route('publications.index'))
                ->assertOk()
                ->assertSee('1 foto');

            $this->get(route('publications.show', $publication->slug))
                ->assertOk()
                ->assertSee('Galeri Kegiatan')
                ->assertSee('foto 1');

            $this->actingAs($admin)
                ->get(route('admin.publications.edit', $publication->id))
                ->assertOk()
                ->assertSee('Foto galeri 1');

            $this->put(route('admin.publications.update', $publication->id), [
                'title' => $publication->title,
                'category' => $publication->category,
                'published_at' => '2026-12-08',
                'content' => $publication->content,
                'status' => 'published',
                'remove_gallery_images' => [$imageId],
            ])->assertRedirect(route('admin.publications.index'));

            $this->assertDatabaseMissing('publication_images', ['id' => $imageId]);
            $this->assertFileDoesNotExist($testPublicPath.'/assets/images/publications/'.$publication->galleryImages->first()->image_path);
        } finally {
            app()->instance('path.public', $originalPublicPath);
            File::deleteDirectory($testPublicPath);
        }
    }
}
