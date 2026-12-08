@extends('layouts.admin')

@section('title', 'Kelola Publikasi')
@section('page_title', 'Publication')

@section('content')
    @php
        $canManagePublications = Auth::user()->canManage('publikasi');
    @endphp

    <!-- Flash Messages -->
    @if (session('success'))
        <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>
    @endif

    @if (isset($errors) && $errors->any())
        <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm shadow-xs">
            <div class="font-semibold mb-1.5 flex items-center gap-2">
                <i class="fa-solid fa-circle-exclamation text-rose-600 text-base"></i>
                <span>Terdapat kesalahan pada formulir:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 text-xs text-rose-700 ml-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Page Header & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 sm:mb-8">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                Publikasi &amp; Kabar Komunitas
            </h1>
            @unless ($canManagePublications)
                <p class="text-xs text-slate-500 mt-1">Mode lihat saja (Anda tidak memiliki izin untuk menambah, mengubah, atau menghapus data ini).</p>
            @endunless
        </div>

        @if ($canManagePublications)
            <div class="flex items-center gap-2.5">
                <a 
                    href="{{ route('admin.publications.create') }}" 
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#0A2373] text-white text-xs sm:text-sm font-semibold hover:bg-[#071a57] active:scale-[0.98] transition shadow-xs cursor-pointer whitespace-nowrap"
                >
                    <i class="fa-solid fa-plus text-xs"></i>
                    <span>Tambah Publikasi</span>
                </a>
            </div>
        @endif
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-xs mb-6">
        <form method="GET" action="{{ route('admin.publications.index') }}" class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4">
            <!-- Search Input -->
            <div class="relative flex-1">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input 
                    type="search" 
                    name="q" 
                    value="{{ request('q') }}" 
                    placeholder="Cari berdasarkan judul, cuplikan berita, atau kategori..." 
                    class="w-full pl-9 pr-4 py-2 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#0A2373] focus:ring-1 focus:ring-[#0A2373]/20 transition"
                >
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 sm:gap-3">
                <select 
                    id="admin-pub-source-filter"
                    name="source" 
                    onchange="filterAdminPubSource(this.value)" 
                    class="admin-simple-select"
                >
                    <option value="" @selected(request('source', '') === '')>Semua Sumber</option>
                    <option value="internal" @selected(request('source') === 'internal')>Internal</option>
                    <option value="external" @selected(request('source') === 'external')>Eksternal</option>
                </select>

                <select 
                    name="category" 
                    onchange="this.form.submit()" 
                    class="admin-simple-select"
                >
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>

                <select 
                    name="status" 
                    onchange="this.form.submit()" 
                    class="admin-simple-select"
                >
                    <option value="">Semua Status</option>
                    <option value="Tayang" @selected(request('status') === 'Tayang' || request('status') === 'published')>Tayang</option>
                    <option value="Draf" @selected(request('status') === 'Draf' || request('status') === 'draft')>Draf</option>
                </select>

                @if(request('q') || request('category') || request('status'))
                    <a href="{{ route('admin.publications.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs text-rose-600 hover:bg-rose-50 transition flex items-center gap-1.5" title="Reset filter">
                        <i class="fa-solid fa-xmark"></i>
                        <span class="hidden sm:inline">Reset</span>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Data Table Card -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between">
            <div class="text-xs sm:text-sm font-semibold text-slate-800">
                Total Publikasi: <span class="text-[#0A2373] font-bold">{{ $articles->total() }}</span> artikel
                @if(request('q') || request('category') || request('status'))
                    <span class="text-xs text-slate-400 font-normal">(difilter)</span>
                @endif
            </div>
            <div class="text-xs text-slate-500 font-['Poppins']">
                Halaman {{ $articles->currentPage() }} dari {{ max(1, $articles->lastPage()) }}
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 text-slate-500 font-medium border-b border-slate-200/80">
                    <tr>
                        <th class="px-4 sm:px-6 py-3.5 w-14 text-center">No</th>
                        <th class="px-4 sm:px-6 py-3.5">Artikel</th>
                        <th class="px-4 sm:px-6 py-3.5 w-36">Kategori</th>
                        <th class="px-4 sm:px-6 py-3.5 w-36">Tanggal</th>
                        <th class="px-4 sm:px-6 py-3.5 w-28 text-center">Status</th>
                        @if ($canManagePublications)
                            <th class="px-4 sm:px-6 py-3.5 w-28 text-center">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @php
                        $adminExternalItems = collect(require resource_path('views/partials/external-news.php'))->filter(function ($item) {
                            $q = strtolower(trim((string) request('q', '')));
                            $cat = trim((string) request('category', ''));
                            $status = trim((string) request('status', ''));

                            if ($q !== '' && !str_contains(strtolower($item['title']), $q) && !str_contains(strtolower($item['summary']), $q) && !str_contains(strtolower($item['media']), $q)) {
                                return false;
                            }
                            if ($cat !== '' && strcasecmp($item['category'], $cat) !== 0) {
                                return false;
                            }
                            if ($status !== '' && !in_array($status, ['Tayang', 'published'])) {
                                return false;
                            }
                            return true;
                        })->values();
                    @endphp

                    @foreach ($adminExternalItems as $ext)
                        <tr class="hover:bg-slate-50/60 transition group admin-pub-row {{ $articles->currentPage() === 1 ? '' : 'hidden' }}" data-source="external" data-static-external="1" data-ext-key="{{ $ext['key'] }}">
                                <td class="px-4 sm:px-6 py-4 text-center font-['Poppins'] font-bold text-xs text-slate-400">
                                    EK
                                </td>
                                <td class="px-4 sm:px-6 py-4">
                                    <div class="flex items-start gap-3.5 max-w-lg">
                                        <img
                                            src="{{ $ext['image'] }}"
                                            alt="Sampul artikel eksternal"
                                            class="w-14 h-14 rounded-lg object-cover border border-slate-200 shrink-0 bg-slate-100"
                                            onerror="this.src='https://placehold.co/600x400?text=No+Image'"
                                        >
                                        <div class="min-w-0">
                                            <div class="font-semibold text-slate-900 group-hover:text-[#0A2373] transition line-clamp-1">
                                                {{ $ext['title'] }}
                                            </div>
                                            <p class="text-xs text-slate-500 mt-1 line-clamp-1">
                                                {{ $ext['summary'] }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 sm:px-6 py-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-orange-50 text-orange-700">
                                        {{ $ext['media'] }} ({{ $ext['category'] }})
                                    </span>
                                </td>
                                <td class="px-4 sm:px-6 py-4 text-xs text-slate-500 whitespace-nowrap">
                                    {{ $ext['date_label'] }}
                                </td>
                                <td class="px-4 sm:px-6 py-4 text-center">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Tayang
                                    </span>
                                </td>
                                @if ($canManagePublications)
                                    <td class="px-4 sm:px-6 py-4 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1">
                                            <button
                                                type="button"
                                                onclick="editStaticExternal(@js($ext))"
                                                class="p-2 rounded-lg text-slate-400 hover:text-[#0A2373] hover:bg-slate-100 transition cursor-pointer"
                                                title="Edit publikasi"
                                            >
                                                <i class="fa-regular fa-pen-to-square text-xs"></i>
                                            </button>
                                            <button
                                                type="button"
                                                onclick="deleteStaticExternal(@js($ext['key']), @js($ext['title']))"
                                                class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                                title="Hapus artikel"
                                            >
                                                <i class="fa-regular fa-trash-can text-xs"></i>
                                            </button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach

                    @forelse ($articles as $index => $article)
                        @php
                            $rowNumber = ($articles->currentPage() - 1) * $articles->perPage() + $loop->iteration;
                            $articleImage = $article->featured_image_path ? asset('assets/images/publications/'.$article->featured_image_path) : 'https://placehold.co/600x400?text=No+Image';
                            $formattedDate = $article->published_at ? \Carbon\Carbon::parse($article->published_at)->translatedFormat('d F Y') : '-';
                            $isPublished = in_array($article->status, ['published', 'Tayang']);
                            $catLower = strtolower($article->category ?? '');
                            $pubSource = ($catLower === 'liputan media' || str_contains($catLower, 'eksternal')) ? 'external' : 'internal';
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition group admin-pub-row" data-source="{{ $pubSource }}">
                            <!-- No -->
                            <td class="px-4 sm:px-6 py-4 text-center font-['Poppins'] font-bold text-xs text-slate-400">
                                {{ sprintf('%02d', $rowNumber) }}
                            </td>

                            <!-- Article Info -->
                            <td class="px-4 sm:px-6 py-4">
                                <div class="flex items-start gap-3.5 max-w-lg">
                                    <img 
                                        src="{{ $articleImage }}" 
                                        alt="Sampul artikel" 
                                        class="w-14 h-14 rounded-lg object-cover border border-slate-200 shrink-0 bg-slate-100"
                                        onerror="this.src='https://placehold.co/600x400?text=No+Image'"
                                    >
                                    <div class="min-w-0">
                                        <div class="font-semibold text-slate-900 group-hover:text-[#0A2373] transition line-clamp-1">
                                            {{ $article->title }}
                                        </div>
                                        <p class="text-xs text-slate-500 mt-1 line-clamp-1">
                                            {{ $article->excerpt ?: Str::limit(strip_tags($article->content), 80) }}
                                        </p>
                                        @if ($article->gallery_images_count > 0)
                                            <span class="mt-1 inline-flex items-center gap-1 text-[11px] font-medium text-[#0A2373]">
                                                <i class="fa-regular fa-images" aria-hidden="true"></i>
                                                {{ $article->gallery_images_count }} foto galeri
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <!-- Category -->
                            <td class="px-4 sm:px-6 py-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-[#E8EEF8] text-[#0A2373]">
                                    {{ $article->category }}
                                </span>
                            </td>

                            <!-- Date -->
                            <td class="px-4 sm:px-6 py-4 text-xs text-slate-500 whitespace-nowrap">
                                {{ $formattedDate }}
                            </td>

                            <!-- Status Badge -->
                            <td class="px-4 sm:px-6 py-4 text-center">
                                @if($isPublished)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Tayang
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        Draf
                                    </span>
                                @endif
                            </td>

                            <!-- Actions -->
                            @if ($canManagePublications)
                                <td class="px-4 sm:px-6 py-4 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <a 
                                            href="{{ route('admin.publications.edit', $article->id) }}" 
                                            class="p-2 rounded-lg text-slate-400 hover:text-[#0A2373] hover:bg-slate-100 transition" 
                                            title="Edit publikasi (Halaman Detail)"
                                        >
                                            <i class="fa-regular fa-pen-to-square text-xs"></i>
                                        </a>
                                        <form action="{{ route('admin.publications.destroy', $article->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus publikasi &quot;{{ addslashes($article->title) }}&quot;?')">
                                            @csrf
                                            @method('DELETE')
                                            <button 
                                                type="submit" 
                                                class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer" 
                                                title="Hapus artikel"
                                            >
                                                <i class="fa-regular fa-trash-can text-xs"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        @if ($adminExternalItems->isEmpty())
                            <tr>
                                <td colspan="{{ $canManagePublications ? 6 : 5 }}" class="px-6 py-12 text-center text-slate-400 text-xs sm:text-sm">
                                    <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                        <i class="fa-solid fa-file-circle-question text-lg"></i>
                                    </div>
                                    Tidak ada data publikasi yang sesuai kriteria pencarian.
                                </td>
                            </tr>
                        @endif
                    @endforelse
                    <tr id="admin-pub-source-empty" class="hidden">
                        <td colspan="{{ $canManagePublications ? 6 : 5 }}" class="px-6 py-12 text-center text-slate-400 text-xs sm:text-sm">
                            Belum ada publikasi dengan sumber tersebut.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination Interaktif -->
        @if ($articles->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
                <div>
                    Menampilkan {{ $articles->firstItem() ?? 0 }} sampai {{ $articles->lastItem() ?? 0 }} dari {{ $articles->total() }} entri
                </div>
                <div class="flex items-center gap-1 self-end sm:self-auto">
                    @if ($articles->onFirstPage())
                        <span class="min-w-[36px] h-[36px] px-2.5 rounded-md border border-slate-200 text-slate-400 cursor-not-allowed text-[22px] leading-none font-medium inline-flex items-center justify-center">
                            &lsaquo;
                        </span>
                    @else
                        <a 
                            href="{{ $articles->previousPageUrl() }}" 
                            class="min-w-[36px] h-[36px] px-2.5 rounded-md border border-slate-300 text-slate-900 bg-white hover:border-[#1f237e] hover:text-[#1f237e] transition text-[22px] leading-none font-medium inline-flex items-center justify-center"
                            title="Halaman sebelumnya"
                        >
                            &lsaquo;
                        </a>
                    @endif

                    @for ($p = 1; $p <= $articles->lastPage(); $p++)
                        @if ($p == $articles->currentPage())
                            <span class="min-w-[36px] h-[36px] px-2.5 rounded-md border border-[#1f237e] bg-[#1f237e] text-white font-['Poppins'] font-semibold text-xs inline-flex items-center justify-center">
                                {{ $p }}
                            </span>
                        @else
                            <a 
                                href="{{ $articles->url($p) }}" 
                                class="min-w-[36px] h-[36px] px-2.5 rounded-md border border-slate-300 text-slate-900 bg-white hover:border-[#1f237e] hover:text-[#1f237e] transition font-['Poppins'] font-semibold text-xs inline-flex items-center justify-center"
                            >
                                {{ $p }}
                            </a>
                        @endif
                    @endfor

                    @if ($articles->hasMorePages())
                        <a 
                            href="{{ $articles->nextPageUrl() }}" 
                            class="min-w-[36px] h-[36px] px-2.5 rounded-md border border-slate-300 text-slate-900 bg-white hover:border-[#1f237e] hover:text-[#1f237e] transition text-[22px] leading-none font-medium inline-flex items-center justify-center"
                            title="Halaman berikutnya"
                        >
                            &rsaquo;
                        </a>
                    @else
                        <span class="min-w-[36px] h-[36px] px-2.5 rounded-md border border-slate-200 text-slate-400 cursor-not-allowed text-[22px] leading-none font-medium inline-flex items-center justify-center">
                            &rsaquo;
                        </span>
                    @endif
                </div>
            </div>
        @else
            <div class="p-4 sm:p-5 border-t border-slate-100 text-xs text-slate-500">
                Menampilkan seluruh {{ $articles->total() }} entri publikasi
            </div>
        @endif
    </div>

    <script>
        const ADMIN_PUB_PAGE = {{ (int) $articles->currentPage() }};
        const HIDDEN_EXT_KEY = 'pub_hidden_static_external_v1';

        function getHiddenStaticExternals() {
            try {
                const raw = localStorage.getItem(HIDDEN_EXT_KEY);
                const parsed = raw ? JSON.parse(raw) : [];
                return Array.isArray(parsed) ? parsed : [];
            } catch (e) {
                return [];
            }
        }

        function editStaticExternal(item) {
            try {
                sessionStorage.setItem('pub_prefill_external', JSON.stringify(item));
            } catch (e) {}
            window.location.href = @json(route('admin.publications.create'));
        }

        function deleteStaticExternal(key, title) {
            if (!confirm('Apakah Anda yakin ingin menghapus publikasi "' + title + '"?')) return;
            const hidden = getHiddenStaticExternals();
            if (!hidden.includes(key)) {
                hidden.push(key);
                try {
                    localStorage.setItem(HIDDEN_EXT_KEY, JSON.stringify(hidden));
                } catch (e) {}
            }
            const sourceSelect = document.getElementById('admin-pub-source-filter');
            filterAdminPubSource(sourceSelect ? sourceSelect.value : '');
        }

        function filterAdminPubSource(source) {
            const rows = document.querySelectorAll('tr.admin-pub-row');
            const emptyRow = document.getElementById('admin-pub-source-empty');
            const hiddenKeys = getHiddenStaticExternals();
            let visibleCount = 0;

            rows.forEach(row => {
                const rowSource = row.getAttribute('data-source');
                const isStaticExternal = row.getAttribute('data-static-external') === '1';
                const extKey = row.getAttribute('data-ext-key');
                let show = !source || rowSource === source;
                if (isStaticExternal && extKey && hiddenKeys.includes(extKey)) {
                    show = false;
                }
                if (!source && isStaticExternal && ADMIN_PUB_PAGE !== 1) {
                    show = false;
                }
                row.classList.toggle('hidden', !show);
                if (show) visibleCount++;
            });

            if (emptyRow && rows.length > 0) {
                emptyRow.classList.toggle('hidden', visibleCount > 0);
            }

            const url = new URL(window.location.href);
            if (!source) {
                url.searchParams.delete('source');
            } else {
                url.searchParams.set('source', source);
            }
            window.history.replaceState({}, '', url.toString());
        }

        document.addEventListener('DOMContentLoaded', () => {
            const sourceSelect = document.getElementById('admin-pub-source-filter');
            filterAdminPubSource(sourceSelect ? sourceSelect.value : '');
        });
    </script>
@endsection