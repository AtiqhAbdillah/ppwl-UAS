<?php

namespace App\Http\Controllers;

use App\Jobs\LogAdminActivityJob;
use App\Models\Publication;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class PublicationController extends Controller
{
    public function index(Request $request)
    {
        $categories = Cache::remember('publications.categories', 3600, function () {
            return Publication::where('status', 'published')
                ->pluck('category')
                ->unique()
                ->filter()
                ->values()
                ->toArray();
        });

        if (! $request->filled('q') && ! $request->filled('category')) {
            $allPublished = Cache::remember('publications.all.published', 600, function () {
                return Publication::where('status', 'published')
                    ->latest('published_at')
                    ->get()
                    ->toArray();
            });

            $perPage = 6;
            $page = max(1, (int) $request->query('page', 1));
            $offset = ($page - 1) * $perPage;
            $currentItems = array_slice($allPublished, $offset, $perPage);

            $articles = new LengthAwarePaginator(
                $currentItems,
                count($allPublished),
                $perPage,
                $page,
                [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ]
            );
        } else {
            $query = Publication::where('status', 'published');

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

            $articles = $query->latest('published_at')->paginate(6)->withQueryString();
        }

        return view('publications.index', compact('articles', 'categories'));
    }

    public function show($slug)
    {
        $publication = Publication::with(['user', 'galleryImages'])
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        $recentPosts = Publication::where('status', 'published')
            ->where('id', '!=', $publication->id)
            ->latest('published_at')
            ->take(4)
            ->get();

        return view('publications.show', compact('publication', 'recentPosts'));
    }

    public function indexAdmin(Request $request)
    {
        $query = Publication::with(['user', 'galleryImages']);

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
            if ($statusVal === 'Tayang') {
                $query->where('status', 'published');
            } elseif ($statusVal === 'Draf') {
                $query->where('status', 'draft');
            } else {
                $query->where('status', $statusVal);
            }
        }

        $articles = $query->latest('published_at')->paginate(6)->withQueryString();

        $defaultCategories = ['Kajian', 'Pendidikan', 'Sosial', 'Berita Komunitas', 'Opini & Literasi', 'Partnership', 'Liputan Media'];
        $dbCategories = Publication::pluck('category')->filter()->unique()->values()->toArray();
        $categories = array_values(array_unique(array_merge($defaultCategories, $dbCategories)));

        return view('admin.publications.index', compact('articles', 'categories'));
    }

    public function createAdmin()
    {
        if (! Auth::user()->canManage('publikasi')) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk menambah publikasi.');
        }

        $defaultCategories = ['Kajian', 'Pendidikan', 'Sosial', 'Berita Komunitas', 'Opini & Literasi', 'Partnership', 'Liputan Media'];
        $dbCategories = Publication::pluck('category')->filter()->unique()->values()->toArray();
        $categories = array_values(array_unique(array_merge($defaultCategories, $dbCategories)));

        return view('admin.publications.create', compact('categories'));
    }

    public function store(Request $request)
    {
        if (! Auth::user()->canManage('publikasi')) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'title'            => ['required', 'string', 'max:255'],
            'category'         => ['required', 'string', 'max:100'],
            'published_at'     => ['nullable', 'date'],
            'content'          => ['required', 'string'],
            'external_link'    => ['nullable', 'url', 'max:500'],
            'status'           => ['nullable', 'string', 'in:published,draft,Tayang,Draf'],
            'featured_image'   => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:10240'],
            'gallery_images'   => ['nullable', 'array', 'max:9'],
            'gallery_images.*' => ['image', 'mimes:jpg,jpeg,png,webp,avif', 'max:10240'],
        ]);

        $status = in_array($validated['status'] ?? 'published', ['published', 'Tayang'], true) ? 'published' : 'draft';

        $slugBase = Str::slug($validated['title']);
        $slug = $slugBase ?: 'publikasi-'.time();
        if (Publication::where('slug', $slug)->exists()) {
            $slug .= '-'.Str::random(5);
        }

        $dir = public_path('assets/images/publications');
        $imageName = null;
        if ($request->hasFile('featured_image')) {
            $imageName = $this->storePublicationFile($request->file('featured_image'), $dir);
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
            'created_by'          => Auth::id(),
        ]);

        if ($request->hasFile('gallery_images')) {
            foreach ($request->file('gallery_images') as $galleryFile) {
                $galleryFileName = $this->storePublicationFile($galleryFile, $dir, 'gallery');
                $publication->galleryImages()->create([
                    'image_path' => $galleryFileName,
                ]);
            }
        }

        LogAdminActivityJob::dispatch(
            Auth::user()->name,
            'Publikasi',
            'CREATE',
            $validated['title']
        );

        $this->clearPublicationCache();

        return redirect()->route('admin.publications.index')
            ->with('success', 'Publikasi "'.$publication->title.'" berhasil diterbitkan!');
    }

    public function editAdmin($id)
    {
        if (! Auth::user()->canManage('publikasi')) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk mengedit publikasi.');
        }

        $article = Publication::with('galleryImages')->findOrFail($id);

        $defaultCategories = ['Kajian', 'Pendidikan', 'Sosial', 'Berita Komunitas', 'Opini & Literasi', 'Partnership', 'Liputan Media'];
        $dbCategories = Publication::pluck('category')->filter()->unique()->values()->toArray();
        $categories = array_values(array_unique(array_merge($defaultCategories, $dbCategories)));

        return view('admin.publications.edit', compact('article', 'categories'));
    }

    public function update(Request $request, $id)
    {
        if (! Auth::user()->canManage('publikasi')) {
            abort(403, 'Akses ditolak.');
        }

        $publication = Publication::with('galleryImages')->findOrFail($id);

        $validated = $request->validate([
            'title'                   => ['required', 'string', 'max:255'],
            'category'                => ['required', 'string', 'max:100'],
            'published_at'            => ['nullable', 'date'],
            'content'                 => ['required', 'string'],
            'external_link'           => ['nullable', 'url', 'max:500'],
            'status'                  => ['nullable', 'string', 'in:published,draft,Tayang,Draf'],
            'featured_image'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:10240'],
            'remove_image'            => ['nullable', 'in:0,1'],
            'gallery_images'          => ['nullable', 'array', 'max:9'],
            'gallery_images.*'        => ['image', 'mimes:jpg,jpeg,png,webp,avif', 'max:10240'],
            'remove_gallery_images'   => ['nullable', 'array'],
            'remove_gallery_images.*' => ['integer'],
        ]);

        $removeIds = collect($validated['remove_gallery_images'] ?? [])->map(fn ($value) => (int) $value)->all();
        $imagesToRemove = $publication->galleryImages->whereIn('id', $removeIds);
        $galleryFiles = $request->file('gallery_images', []);

        if (($publication->galleryImages->count() - $imagesToRemove->count() + count($galleryFiles)) > 10) {
            return back()
                ->withErrors(['gallery_images' => 'Total foto dokumentasi pada satu publikasi maksimal 10 foto.'])
                ->withInput();
        }

        $status = in_array($validated['status'] ?? 'published', ['published', 'Tayang'], true) ? 'published' : 'draft';

        if ($publication->title !== $validated['title']) {
            $slugBase = Str::slug($validated['title']);
            $slug = $slugBase ?: 'publikasi-'.time();
            if (Publication::where('slug', $slug)->where('id', '!=', $publication->id)->exists()) {
                $slug .= '-'.Str::random(5);
            }
            $publication->slug = $slug;
        }

        $dir = public_path('assets/images/publications');

        if (($request->input('remove_image') === '1') && ! $request->hasFile('featured_image')) {
            if ($publication->featured_image_path && file_exists($dir.'/'.$publication->featured_image_path)) {
                @unlink($dir.'/'.$publication->featured_image_path);
            }
            $publication->featured_image_path = null;
        }

        if ($request->hasFile('featured_image')) {
            if ($publication->featured_image_path && file_exists($dir.'/'.$publication->featured_image_path)) {
                @unlink($dir.'/'.$publication->featured_image_path);
            }
            $publication->featured_image_path = $this->storePublicationFile($request->file('featured_image'), $dir);
        }

        foreach ($imagesToRemove as $image) {
            $path = $dir.'/'.$image->image_path;
            if (file_exists($path)) {
                @unlink($path);
            }
            $image->delete();
        }

        foreach ($galleryFiles as $galleryFile) {
            $galleryFileName = $this->storePublicationFile($galleryFile, $dir, 'gallery');
            $publication->galleryImages()->create([
                'image_path' => $galleryFileName,
            ]);
        }

        $publication->title = $validated['title'];
        $publication->category = $validated['category'];
        $publication->published_at = $validated['published_at'] ?? $publication->published_at ?? now()->toDateString();
        $publication->content = $validated['content'];
        $publication->excerpt = Str::limit(strip_tags($validated['content']), 150);
        $publication->status = $status;
        $publication->save();

        LogAdminActivityJob::dispatch(
            Auth::user()->name,
            'Publikasi',
            'UPDATE',
            $validated['title']
        );

        $this->clearPublicationCache();

        return redirect()->route('admin.publications.index')
            ->with('success', 'Perubahan publikasi berhasil disimpan!');
    }

    public function destroy($id)
    {
        if (! Auth::user()->canManage('publikasi')) {
            abort(403, 'Akses ditolak.');
        }

        $publication = Publication::with('galleryImages')->findOrFail($id);
        $title = $publication->title;

        if ($publication->featured_image_path && file_exists(public_path('assets/images/publications/'.$publication->featured_image_path))) {
            @unlink(public_path('assets/images/publications/'.$publication->featured_image_path));
        }

        $publication->delete();

        LogAdminActivityJob::dispatch(
            Auth::user()->name,
            'Publikasi',
            'DELETE',
            $title
        );

        $this->clearPublicationCache();

        return redirect()->route('admin.publications.index')
            ->with('success', 'Publikasi "'.$title.'" berhasil dihapus!');
    }

    private function storePublicationFile(UploadedFile $file, string $dir, string $prefix = ''): string
    {
        File::ensureDirectoryExists($dir);

        $baseName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image';
        $prefixPart = $prefix !== '' ? $prefix.'-' : '';
        $fileName = time().'-'.$prefixPart.Str::random(6).'-'.$baseName.'.'.$file->getClientOriginalExtension();
        $file->move($dir, $fileName);

        return $fileName;
    }

    private function clearPublicationCache(): void
    {
        Cache::forget('web.home.latest_publications');
        Cache::forget('publications.categories');
        Cache::forget('media_partners.articles');
        Cache::forget('publications.all.published');
    }
}