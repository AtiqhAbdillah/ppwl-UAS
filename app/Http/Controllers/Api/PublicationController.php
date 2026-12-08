<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicationResource;
use App\Models\Publication;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PublicationController extends Controller
{
    use ApiResponse;

    protected function authorizePublications(Request $request): ?JsonResponse
    {
        if (! $request->user()?->canManage('publikasi')) {
            return $this->errorResponse('Akses ditolak. Anda tidak memiliki izin untuk mengelola Publikasi.', 403);
        }

        return null;
    }

    /**
     * GET /api/publications
     * Daftar artikel publikasi yang sudah tayang (published), mendukung pencarian (?q=) & filter kategori (?category=).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Publication::with('user')->where('status', 'published');

        if ($request->filled('q')) {
            $keyword = $request->query('q');
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'LIKE', "%{$keyword}%")
                    ->orWhere('excerpt', 'LIKE', "%{$keyword}%")
                    ->orWhere('category', 'LIKE', "%{$keyword}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }

        $categories = Publication::where('status', 'published')
            ->pluck('category')
            ->unique()
            ->filter()
            ->values();

        $perPage = min((int) $request->query('per_page', 6), 50);
        $articles = $query->latest('published_at')->paginate($perPage);

        return $this->successResponse([
            'articles'   => PublicationResource::collection($articles->items())->resolve(),
            'pagination' => [
                'current_page' => $articles->currentPage(),
                'last_page'    => $articles->lastPage(),
                'per_page'     => $articles->perPage(),
                'total'        => $articles->total(),
            ],
            'categories' => $categories,
        ], 'Daftar publikasi berhasil diambil.');
    }

    /**
     * GET /api/publications/{slug}
     * Detail artikel publikasi lengkap beserta 4 artikel terbaru lainnya.
     */
    public function show(string $slug): JsonResponse
    {
        $publication = Publication::with(['user', 'galleryImages'])
            ->where('status', 'published')
            ->where(function ($q) use ($slug) {
                $q->where('slug', $slug);
                if (is_numeric($slug)) {
                    $q->orWhere('id', (int) $slug);
                }
            })
            ->first();

        if (! $publication) {
            return $this->errorResponse('Publikasi tidak ditemukan.', 404);
        }

        $recentPosts = Publication::where('status', 'published')
            ->where('id', '!=', $publication->id)
            ->latest('published_at')
            ->take(4)
            ->get();

        return $this->successResponse([
            'article'      => (new PublicationResource($publication))->resolve(),
            'recent_posts' => PublicationResource::collection($recentPosts)->resolve(),
        ], 'Detail publikasi berhasil diambil.');
    }

    public function indexAdmin(Request $request): JsonResponse
    {
        $query = Publication::with('user');

        if ($request->filled('q')) {
            $keyword = trim($request->query('q'));
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'LIKE', "%{$keyword}%")
                    ->orWhere('excerpt', 'LIKE', "%{$keyword}%")
                    ->orWhere('content', 'LIKE', "%{$keyword}%")
                    ->orWhere('category', 'LIKE', "%{$keyword}%");
            });
        }
        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }
        if ($request->filled('status')) {
            $statusVal = $request->query('status');
            $query->where('status', match ($statusVal) {
                'Tayang' => 'published',
                'Draf'   => 'draft',
                default  => $statusVal,
            });
        }

        $perPage = min((int) $request->query('per_page', 6), 50);
        $articles = $query->latest('published_at')->paginate($perPage);

        $defaultCategories = ['Kajian', 'Pendidikan', 'Sosial', 'Berita Komunitas', 'Opini & Literasi', 'Partnership'];
        $categories = array_values(array_unique(array_merge($defaultCategories, Publication::pluck('category')->filter()->unique()->values()->toArray())));

        return $this->successResponse([
            'articles'   => PublicationResource::collection($articles->items())->resolve(),
            'pagination' => [
                'current_page' => $articles->currentPage(),
                'last_page'    => $articles->lastPage(),
                'per_page'     => $articles->perPage(),
                'total'        => $articles->total(),
            ],
            'categories' => $categories,
        ], 'Daftar publikasi admin berhasil diambil.');
    }

    public function store(Request $request): JsonResponse
    {
        if ($deny = $this->authorizePublications($request)) {
            return $deny;
        }

        $validated = $request->validate([
            'title'          => ['required', 'string', 'max:255'],
            'category'       => ['required', 'string', 'max:100'],
            'published_at'   => ['nullable', 'date'],
            'content'        => ['required', 'string'],
            'status'         => ['nullable', 'string', 'in:published,draft,Tayang,Draf'],
            'featured_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:10240'],
        ]);

        $status = in_array($validated['status'] ?? 'published', ['published', 'Tayang'], true) ? 'published' : 'draft';

        $slugBase = Str::slug($validated['title']);
        $slug = $slugBase ?: 'publikasi-' . time();
        if (Publication::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::random(5);
        }

        $imageName = null;
        if ($request->hasFile('featured_image')) {
            $file = $request->file('featured_image');
            $dir = public_path('assets/images/publications');
            if (! file_exists($dir)) {
                mkdir($dir, 0755, true);
            }
            $imageName = time() . '-' . Str::random(6) . '-' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $imageName);
        }

        $publication = Publication::create([
            'title'               => $validated['title'],
            'slug'                => $slug,
            'category'            => $validated['category'],
            'published_at'        => $validated['published_at'] ?? now()->toDateString(),
            'excerpt'             => Str::limit(strip_tags($validated['content']), 150),
            'content'             => $validated['content'],
            'featured_image_path' => $imageName,
            'status'              => $status,
            'created_by'          => $request->user()->id,
        ]);

        $publication->load('user');
        $request->merge(['with_content' => true]);

        return $this->successResponse((new PublicationResource($publication))->resolve(), 'Publikasi "' . $publication->title . '" berhasil diterbitkan!', 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        if ($deny = $this->authorizePublications($request)) {
            return $deny;
        }

        $publication = Publication::find($id);
        if (! $publication) {
            return $this->errorResponse('Publikasi tidak ditemukan.', 404);
        }

        $validated = $request->validate([
            'title'          => ['required', 'string', 'max:255'],
            'category'       => ['required', 'string', 'max:100'],
            'published_at'   => ['nullable', 'date'],
            'content'        => ['required', 'string'],
            'status'         => ['nullable', 'string', 'in:published,draft,Tayang,Draf'],
            'featured_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:10240'],
            'remove_image'   => ['nullable', 'boolean'],
        ]);

        $status = in_array($validated['status'] ?? 'published', ['published', 'Tayang'], true) ? 'published' : 'draft';

        if ($publication->title !== $validated['title']) {
            $slugBase = Str::slug($validated['title']);
            $slug = $slugBase ?: 'publikasi-' . time();
            if (Publication::where('slug', $slug)->where('id', '!=', $publication->id)->exists()) {
                $slug .= '-' . Str::random(5);
            }
            $publication->slug = $slug;
        }

        $dir = public_path('assets/images/publications');
        if ($request->boolean('remove_image') && ! $request->hasFile('featured_image')) {
            if ($publication->featured_image_path && file_exists($dir . '/' . $publication->featured_image_path)) {
                @unlink($dir . '/' . $publication->featured_image_path);
            }
            $publication->featured_image_path = null;
        }

        if ($request->hasFile('featured_image')) {
            if (! file_exists($dir)) {
                mkdir($dir, 0755, true);
            }
            if ($publication->featured_image_path && file_exists($dir . '/' . $publication->featured_image_path)) {
                @unlink($dir . '/' . $publication->featured_image_path);
            }
            $file = $request->file('featured_image');
            $imageName = time() . '-' . Str::random(6) . '-' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $imageName);
            $publication->featured_image_path = $imageName;
        }

        $publication->title = $validated['title'];
        $publication->category = $validated['category'];
        $publication->published_at = $validated['published_at'] ?? $publication->published_at ?? now()->toDateString();
        $publication->content = $validated['content'];
        $publication->excerpt = Str::limit(strip_tags($validated['content']), 150);
        $publication->status = $status;
        $publication->save();

        $publication->load('user');
        $request->merge(['with_content' => true]);

        return $this->successResponse((new PublicationResource($publication))->resolve(), 'Perubahan publikasi berhasil disimpan!');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        if ($deny = $this->authorizePublications($request)) {
            return $deny;
        }

        $publication = Publication::find($id);
        if (! $publication) {
            return $this->errorResponse('Publikasi tidak ditemukan.', 404);
        }

        $title = $publication->title;
        if ($publication->featured_image_path && file_exists(public_path('assets/images/publications/' . $publication->featured_image_path))) {
            @unlink(public_path('assets/images/publications/' . $publication->featured_image_path));
        }

        $publication->delete();

        return $this->successResponse(null, 'Publikasi "' . $title . '" berhasil dihapus!');
    }
}
