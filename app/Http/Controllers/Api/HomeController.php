<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\MediaPartnerController;
use App\Http\Controllers\SettingController;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Models\Publication;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Schema;
use Throwable;

class HomeController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/home
     * Mengambil ringkasan data beranda (3 publikasi terbaru, 4 buku terbaru, media partners, dan settings).
     */
    public function index(): JsonResponse
    {
        $latestPublications = collect();
        $latestBooks = collect();

        try {
            if (Schema::hasTable('publications')) {
                $latestPublications = Publication::where('status', 'published')
                    ->latest('published_at')
                    ->take(3)
                    ->get()
                    ->map(fn ($pub) => [
                        'id'                 => $pub->id,
                        'title'              => $pub->title,
                        'slug'               => $pub->slug,
                        'category'           => $pub->category,
                        'excerpt'            => $pub->excerpt,
                        'published_at'       => $pub->published_at,
                        'featured_image_url' => $pub->featured_image_path
                            ? asset('assets/images/publications/' . $pub->featured_image_path)
                            : 'https://placehold.co/600x400?text=No+Image',
                    ]);
            }
        } catch (Throwable) {
            $latestPublications = collect();
        }

        try {
            if (Schema::hasTable('books')) {
                $books = Book::with(['author', 'publisher', 'genre'])
                    ->where('is_published', true)
                    ->latest()
                    ->take(4)
                    ->get();

                $latestBooks = BookResource::collection($books)->resolve();
            }
        } catch (Throwable) {
            $latestBooks = collect();
        }

        return $this->successResponse([
            'latest_publications' => $latestPublications,
            'latest_books'        => $latestBooks,
            'media_partners'      => MediaPartnerController::getPartners(),
            'settings'            => SettingController::getSettings(),
        ], 'Data beranda berhasil diambil.');
    }

    /**
     * GET /api/about
     * Mengambil data halaman tentang kami beserta 2 publikasi terbaru.
     */
    public function about(): JsonResponse
    {
        $latestPublications = Publication::where('status', 'published')
            ->latest('published_at')
            ->take(2)
            ->get()
            ->map(fn ($pub) => [
                'id'                 => $pub->id,
                'title'              => $pub->title,
                'slug'               => $pub->slug,
                'category'           => $pub->category,
                'excerpt'            => $pub->excerpt,
                'published_at'       => $pub->published_at,
                'featured_image_url' => $pub->featured_image_path
                    ? asset('assets/images/publications/' . $pub->featured_image_path)
                    : 'https://placehold.co/600x400?text=No+Image',
            ]);

        return $this->successResponse([
            'settings'            => SettingController::getSettings(),
            'latest_publications' => $latestPublications,
        ], 'Data halaman tentang kami berhasil diambil.');
    }
}