<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Models\Author;
use App\Models\Book;
use App\Models\Genre;
use App\Models\Publisher;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BookController extends Controller
{
    use ApiResponse;

    protected function authorizeLibrary(Request $request): ?JsonResponse
    {
        if (! $request->user()?->canManage('digital_library')) {
            return $this->errorResponse('Akses ditolak. Anda tidak memiliki izin untuk mengelola Digital Library.', 403);
        }

        return null;
    }   

    /**
     * GET /api/books
     * Katalog buku publik dengan filter genre, penerbit, pencarian (q), dan pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Book::with(['author', 'publisher', 'genre'])
            ->where('is_published', true);

        if ($request->filled('genre')) {
            $genreName = $request->query('genre');
            $query->whereHas('genre', fn ($q) => $q->where('name', $genreName));
        }

        if ($request->filled('publisher')) {
            $publisherName = $request->query('publisher');
            $query->whereHas('publisher', fn ($q) => $q->where('name', $publisherName));
        }

        if ($request->filled('q')) {
            $keyword = $request->query('q');
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'LIKE', "%{$keyword}%")
                    ->orWhereHas('author', fn ($sub) => $sub->where('name', 'LIKE', "%{$keyword}%"));
            });
        }

        $perPage = min((int) $request->query('per_page', 6), 50);
        $paginatedBooks = $query->latest()->paginate($perPage);

        return $this->successResponse([
            'books'      => BookResource::collection($paginatedBooks->items())->resolve(),
            'pagination' => [
                'current_page' => $paginatedBooks->currentPage(),
                'last_page'    => $paginatedBooks->lastPage(),
                'per_page'     => $paginatedBooks->perPage(),
                'total'        => $paginatedBooks->total(),
            ],
            'filters'    => [
                'genres'     => Genre::orderBy('name')->pluck('name'),
                'publishers' => Publisher::orderBy('name')->pluck('name'),
            ],
        ], 'Katalog buku berhasil diambil.');
    }

    /**
     * GET /api/books/{slug}
     * Detail spesifik satu buku berdasarkan slug (atau ID).
     */
    public function show(string $slug): JsonResponse
    {
        $book = Book::with(['author', 'publisher', 'genre'])
            ->where('is_published', true)
            ->where(function ($q) use ($slug) {
                $q->where('slug', $slug);
                if (is_numeric($slug)) {
                    $q->orWhere('id', (int) $slug);
                }
            })
            ->first();

        if (! $book) {
            return $this->errorResponse('Buku tidak ditemukan.', 404);
        }

        return $this->successResponse(
            (new BookResource($book))->resolve(),
            'Detail buku berhasil diambil.'
        );
    }

    public function indexAdmin(Request $request): JsonResponse
    {
        $query = Book::with(['author', 'publisher', 'genre'])->latest();

        if ($request->filled('q')) {
            $keyword = $request->query('q');
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'LIKE', "%{$keyword}%")
                    ->orWhereHas('author', fn ($sub) => $sub->where('name', 'LIKE', "%{$keyword}%"))
                    ->orWhereHas('publisher', fn ($sub) => $sub->where('name', 'LIKE', "%{$keyword}%"));
            });
        }
        if ($request->filled('genre')) {
            $query->whereHas('genre', fn ($q) => $q->where('name', $request->query('genre')));
        }
        if ($request->filled('publisher')) {
            $query->whereHas('publisher', fn ($q) => $q->where('name', $request->query('publisher')));
        }

        $perPage = min((int) $request->query('per_page', 6), 50);
        $books = $query->paginate($perPage);

        return $this->successResponse([
            'books'      => BookResource::collection($books->items())->resolve(),
            'pagination' => [
                'current_page' => $books->currentPage(),
                'last_page'    => $books->lastPage(),
                'per_page'     => $books->perPage(),
                'total'        => $books->total(),
            ],
            'master_data' => [
                'authors'    => Author::orderBy('name')->pluck('name'),
                'publishers' => Publisher::orderBy('name')->pluck('name'),
                'genres'     => Genre::orderBy('name')->pluck('name'),
            ],
        ], 'Daftar buku admin berhasil diambil.');
    }

    public function store(Request $request): JsonResponse
    {
        if ($deny = $this->authorizeLibrary($request)) {
            return $deny;
        }

        $validated = $request->validate([
            'title'          => ['required', 'string', 'max:255'],
            'author_name'    => ['required', 'string', 'max:255', 'regex:/[\p{L}a-zA-Z]/u'],
            'publisher_name' => ['required', 'string', 'max:255', 'regex:/[\p{L}a-zA-Z]/u'],
            'genre_name'     => ['required', 'string', 'max:255'],
            'isbn'           => ['nullable', 'string', 'max:50', 'unique:books,isbn'],
            'description'    => ['required', 'string'],
            'cover_image'    => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $author = Author::firstOrCreate(['name' => trim($validated['author_name'])]);
        $publisher = Publisher::firstOrCreate(['name' => trim($validated['publisher_name'])]);
        $genre = Genre::firstOrCreate(['name' => trim($validated['genre_name'])]);

        $coverPath = null;
        if ($request->hasFile('cover_image')) {
            $file = $request->file('cover_image');
            $directory = public_path('assets/images/books');
            if (! file_exists($directory)) {
                mkdir($directory, 0755, true);
            }
            $coverPath = time() . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $file->getClientOriginalExtension();
            $file->move($directory, $coverPath);
        }

        $book = Book::create([
            'title'        => $validated['title'],
            'slug'         => $this->generateUniqueSlug($validated['title']),
            'author_id'    => $author->id,
            'publisher_id' => $publisher->id,
            'genre_id'     => $genre->id,
            'isbn'         => $validated['isbn'] ?? null,
            'description'  => $validated['description'],
            'cover_path'   => $coverPath,
            'is_published' => true,
            'created_by'   => $request->user()->id,
        ]);

        $book->load(['author', 'publisher', 'genre']);

        return $this->successResponse((new BookResource($book))->resolve(), 'Buku "' . $book->title . '" berhasil ditambahkan.', 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        if ($deny = $this->authorizeLibrary($request)) {
            return $deny;
        }

        $book = Book::find($id);
        if (! $book) {
            return $this->errorResponse('Buku tidak ditemukan.', 404);
        }

        $validated = $request->validate([
            'title'          => ['required', 'string', 'max:255'],
            'author_name'    => ['required', 'string', 'max:255', 'regex:/[\p{L}a-zA-Z]/u'],
            'publisher_name' => ['required', 'string', 'max:255', 'regex:/[\p{L}a-zA-Z]/u'],
            'genre_name'     => ['required', 'string', 'max:255'],
            'isbn'           => ['nullable', 'string', 'max:50', 'unique:books,isbn,' . $book->id],
            'description'    => ['required', 'string'],
            'cover_image'    => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_cover'   => ['nullable', 'boolean'],
        ]);

        $author = Author::firstOrCreate(['name' => trim($validated['author_name'])]);
        $publisher = Publisher::firstOrCreate(['name' => trim($validated['publisher_name'])]);
        $genre = Genre::firstOrCreate(['name' => trim($validated['genre_name'])]);

        $directory = public_path('assets/images/books');
        $coverPath = $book->cover_path;

        if ($request->boolean('remove_cover') && ! $request->hasFile('cover_image')) {
            if ($book->cover_path && file_exists($directory . '/' . $book->cover_path)) {
                @unlink($directory . '/' . $book->cover_path);
            }
            $coverPath = null;
        }

        if ($request->hasFile('cover_image')) {
            if (! file_exists($directory)) {
                mkdir($directory, 0755, true);
            }
            if ($book->cover_path && file_exists($directory . '/' . $book->cover_path)) {
                @unlink($directory . '/' . $book->cover_path);
            }
            $file = $request->file('cover_image');
            $coverPath = time() . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $file->getClientOriginalExtension();
            $file->move($directory, $coverPath);
        }

        $slug = $book->title !== $validated['title']
            ? $this->generateUniqueSlug($validated['title'], $book->id)
            : $book->slug;

        $book->update([
            'title'        => $validated['title'],
            'slug'         => $slug,
            'author_id'    => $author->id,
            'publisher_id' => $publisher->id,
            'genre_id'     => $genre->id,
            'isbn'         => $validated['isbn'] ?? null,
            'description'  => $validated['description'],
            'cover_path'   => $coverPath,
        ]);

        $book->load(['author', 'publisher', 'genre']);

        return $this->successResponse((new BookResource($book))->resolve(), 'Data buku berhasil diperbarui.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        if ($deny = $this->authorizeLibrary($request)) {
            return $deny;
        }

        $book = Book::find($id);
        if (! $book) {
            return $this->errorResponse('Buku tidak ditemukan.', 404);
        }

        if ($book->cover_path && file_exists(public_path('assets/images/books/' . $book->cover_path))) {
            @unlink(public_path('assets/images/books/' . $book->cover_path));
        }

        $title = $book->title;
        $book->delete();

        return $this->successResponse(null, 'Buku "' . $title . '" berhasil dihapus.');
    }

    private function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($title);
        $slug = $baseSlug;
        $counter = 2;

        while (Book::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        return $slug;
    }

    public function genres(): JsonResponse
    {
        $genres = Genre::withCount(['books' => fn ($q) => $q->where('is_published', true)])
            ->orderBy('name')
            ->get()
            ->map(fn ($genre) => [
                'id'          => $genre->id,
                'name'        => $genre->name,
                'books_count' => $genre->books_count,
            ]);

        return $this->successResponse($genres, 'Daftar genre buku berhasil diambil.');
    }

    public function publishers(): JsonResponse
    {
        $publishers = Publisher::withCount(['books' => fn ($q) => $q->where('is_published', true)])
            ->orderBy('name')
            ->get()
            ->map(fn ($publisher) => [
                'id'          => $publisher->id,
                'name'        => $publisher->name,
                'books_count' => $publisher->books_count,
            ]);

        return $this->successResponse($publishers, 'Daftar penerbit buku berhasil diambil.');
    }
}