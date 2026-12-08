@extends('layouts.admin')

@section('title', 'Kelola Digital Library')
@section('page_title', 'Digital Library')

@section('content')
    @php
        $canManageLibrary = Auth::user()->canManage('digital_library');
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
                Katalog Digital Library
            </h1>
            @unless ($canManageLibrary)
                <p class="text-xs text-slate-500 mt-1">Mode lihat saja (Anda tidak memiliki izin untuk menambah, mengubah, atau menghapus data ini).</p>
            @endunless
        </div>

        @if ($canManageLibrary)
            <div class="flex items-center gap-2.5">
                <a 
                    href="{{ route('admin.library.create') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#0A2373] text-white text-xs sm:text-sm font-semibold hover:bg-[#071a57] active:scale-[0.98] transition shadow-xs cursor-pointer"
                >
                    <i class="fa-solid fa-plus text-xs"></i>
                    <span>Tambah Buku</span>
                </a>
            </div>
        @endif
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-xs mb-6">
        <form method="GET" action="{{ route('admin.library.index') }}" class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4">
            <!-- Search Input -->
            <div class="relative flex-1">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input 
                    type="search" 
                    name="q" 
                    value="{{ request('q') }}" 
                    placeholder="Cari berdasarkan judul buku, penulis, atau penerbit..." 
                    class="w-full pl-9 pr-4 py-2 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#0A2373] focus:ring-1 focus:ring-[#0A2373]/20 transition"
                >
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 sm:gap-3">
                <select 
                    name="genre" 
                    onchange="this.form.submit()" 
                    class="admin-simple-select"
                >
                    <option value="">Semua Genre</option>
                    @foreach ($genres as $genreName)
                        <option value="{{ $genreName }}" @selected(request('genre') === $genreName)>{{ $genreName }}</option>
                    @endforeach
                </select>

                <!-- Filter Penerbit Searchable (HTML & CSS sederhana) -->
                <div class="lib-search-dd" id="publisher-dropdown-container">
                    <input type="hidden" name="publisher" id="filter-publisher-input" value="{{ request('publisher') }}">
                    <button
                        type="button"
                        id="publisher-dropdown-btn"
                        onclick="togglePublisherDropdown()"
                        class="admin-simple-select lib-search-dd-btn"
                    >
                        <span id="publisher-selected-label">{{ request('publisher') ?: 'Semua Penerbit' }}</span>
                        <span class="lib-search-dd-caret">&#9662;</span>
                    </button>

                    <div id="publisher-dropdown-panel" class="lib-search-dd-panel" style="display: none;">
                        <input
                            type="text"
                            id="publisher-search-input"
                            placeholder="Cari penerbit..."
                            oninput="filterPublisherOptions(this.value)"
                            class="lib-search-dd-input"
                        >
                        <div id="publisher-options-list" class="lib-search-dd-list">
                            <div
                                onclick="selectPublisher('')"
                                class="publisher-option lib-search-dd-opt {{ !request('publisher') ? 'is-selected' : '' }}"
                                data-name="semua penerbit"
                            >
                                <span>Semua Penerbit</span>
                                @if(!request('publisher'))<span>&#10003;</span>@endif
                            </div>
                            @foreach ($publishers as $pubName)
                                <div
                                    onclick="selectPublisher('{{ addslashes($pubName) }}')"
                                    class="publisher-option lib-search-dd-opt {{ request('publisher') === $pubName ? 'is-selected' : '' }}"
                                    data-name="{{ strtolower($pubName) }}"
                                >
                                    <span>{{ $pubName }}</span>
                                    @if(request('publisher') === $pubName)<span>&#10003;</span>@endif
                                </div>
                            @endforeach
                            <div id="publisher-no-results" class="lib-search-dd-empty" style="display: none;">
                                Penerbit tidak ditemukan
                            </div>
                        </div>
                    </div>
                </div>

                @if(request('q') || request('genre') || request('publisher'))
                    <a href="{{ route('admin.library.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs text-rose-600 hover:bg-rose-50 transition flex items-center gap-1.5" title="Reset filter">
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
                Total Koleksi: <span class="text-[#0A2373] font-bold">{{ $books->total() }}</span> buku
                @if(request('q') || request('genre') || request('publisher'))
                    <span class="text-xs text-slate-400 font-normal">(difilter)</span>
                @endif
            </div>
            <div class="text-xs text-slate-500">
                Halaman {{ $books->currentPage() }} dari {{ max(1, $books->lastPage()) }}
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 text-slate-500 font-medium border-b border-slate-200/80">
                    <tr>
                        <th class="px-4 sm:px-6 py-3.5 w-14 text-center">No</th>
                        <th class="px-4 sm:px-6 py-3.5">Buku &amp; Penulis</th>
                        <th class="px-4 sm:px-6 py-3.5 w-40">Genre</th>
                        <th class="px-4 sm:px-6 py-3.5 w-36">Penerbit</th>
                        <th class="px-4 sm:px-6 py-3.5 w-36 text-center">Kondisi</th>
                        @if ($canManageLibrary)
                            <th class="px-4 sm:px-6 py-3.5 w-28 text-center">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($books as $index => $book)
                        <tr class="hover:bg-slate-50/60 transition group">
                            <!-- No Urut Sesuai Halaman -->
                            <td class="px-4 sm:px-6 py-4 text-center font-['Poppins'] font-bold text-xs text-slate-400">
                                {{ sprintf('%02d', ($books->firstItem() ?? 1) + $index) }}
                            </td>

                            <!-- Book Cover & Info -->
                            <td class="px-4 sm:px-6 py-4">
                                <div class="flex items-center gap-3.5 max-w-md">
                                    <div class="w-11 h-14 bg-slate-100 rounded-md border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center p-0.5">
                                        <img 
                                            src="{{ $book->cover_path ? asset('assets/images/books/'.$book->cover_path) : 'https://placehold.co/400x600?text=No+Cover' }}" 
                                            alt="{{ $book->title }}" 
                                            class="w-full h-full object-contain"
                                            loading="lazy"
                                        >
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-semibold text-slate-900 group-hover:text-[#0A2373] transition line-clamp-1">
                                            {{ $book->title }}
                                        </div>
                                        <div class="text-xs text-slate-500 mt-0.5 flex items-center gap-2">
                                            <span><i class="fa-regular fa-user text-[11px] text-slate-400"></i> {{ $book->author->name ?? '-' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Genre -->
                            <td class="px-4 sm:px-6 py-4 text-xs font-medium text-slate-700 whitespace-nowrap">
                                {{ $book->genre->name ?? '-' }}
                            </td>

                            <!-- Publisher -->
                            <td class="px-4 sm:px-6 py-4 text-xs text-slate-600 whitespace-nowrap">
                                <i class="fa-solid fa-building text-[11px] text-slate-400 mr-1.5"></i>
                                {{ $book->publisher->name ?? '-' }}
                            </td>

                            <!-- Kondisi Fisik -->
                            <td class="px-4 sm:px-6 py-4 text-center whitespace-nowrap">
                                @php
                                    $cond = $book->condition ?? 'Baik';
                                    $condBadge = match($cond) {
                                        'Baik' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'Tidak Tersedia' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        default => 'bg-amber-50 text-amber-700 border-amber-200',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full border text-[11px] font-semibold {{ $condBadge }}">
                                    {{ $cond }}
                                </span>
                            </td>

                            <!-- Actions -->
                            @if ($canManageLibrary)
                                <td class="px-4 sm:px-6 py-4 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <a 
                                            href="{{ route('admin.library.edit', $book->id) }}" 
                                            class="p-2 rounded-lg text-slate-400 hover:text-[#0A2373] hover:bg-slate-100 transition" 
                                            title="Edit buku (Halaman Detail)"
                                        >
                                            <i class="fa-regular fa-pen-to-square text-xs"></i>
                                        </a>
                                        <button 
                                            type="button" 
                                            onclick="confirmDeleteBook({{ $book->id }}, '{{ addslashes($book->title) }}')" 
                                            class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer" 
                                            title="Hapus buku"
                                        >
                                            <i class="fa-regular fa-trash-can text-xs"></i>
                                        </button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManageLibrary ? 6 : 5 }}" class="px-6 py-12 text-center text-slate-400 text-xs sm:text-sm">
                                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                    <i class="fa-solid fa-book-open text-lg"></i>
                                </div>
                                Tidak ada koleksi buku yang sesuai kriteria pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Interaktif -->
        @if ($books->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
                <div>
                    Menampilkan {{ $books->firstItem() ?? 0 }} sampai {{ $books->lastItem() ?? 0 }} dari {{ $books->total() }} entri
                </div>
                <div class="flex items-center gap-1 self-end sm:self-auto">
                    @if ($books->onFirstPage())
                        <span class="min-w-[36px] h-[36px] px-2.5 rounded-md border border-slate-200 text-slate-400 cursor-not-allowed text-[22px] leading-none font-medium inline-flex items-center justify-center">
                            &lsaquo;
                        </span>
                    @else
                        <a 
                            href="{{ $books->previousPageUrl() }}" 
                            class="min-w-[36px] h-[36px] px-2.5 rounded-md border border-slate-300 text-slate-900 bg-white hover:border-[#1f237e] hover:text-[#1f237e] transition text-[22px] leading-none font-medium inline-flex items-center justify-center"
                            title="Halaman sebelumnya"
                        >
                            &lsaquo;
                        </a>
                    @endif

                    @for ($p = 1; $p <= $books->lastPage(); $p++)
                        @if ($p == $books->currentPage())
                            <span class="min-w-[36px] h-[36px] px-2.5 rounded-md border border-[#1f237e] bg-[#1f237e] text-white font-['Poppins'] font-semibold text-xs inline-flex items-center justify-center">
                                {{ $p }}
                            </span>
                        @else
                            <a 
                                href="{{ $books->url($p) }}" 
                                class="min-w-[36px] h-[36px] px-2.5 rounded-md border border-slate-300 text-slate-900 bg-white hover:border-[#1f237e] hover:text-[#1f237e] transition font-['Poppins'] font-semibold text-xs inline-flex items-center justify-center"
                            >
                                {{ $p }}
                            </a>
                        @endif
                    @endfor

                    @if ($books->hasMorePages())
                        <a 
                            href="{{ $books->nextPageUrl() }}" 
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
                Menampilkan seluruh {{ $books->total() }} entri buku
            </div>
        @endif
    </div>

    <!-- Hidden Delete Form -->
    @if ($canManageLibrary)
        <form id="delete-book-form" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endif

@endsection

@push('scripts')
<style>
    .lib-search-dd { position: relative; display: inline-block; }
    .lib-search-dd-btn { display: inline-flex; align-items: center; justify-content: space-between; gap: 8px; min-width: 150px; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; color: #1e293b; font-size: 13px; cursor: pointer; text-align: left; }
    .lib-search-dd-caret { font-size: 11px; color: #64748b; }
    .lib-search-dd-panel { position: absolute; right: 0; top: 100%; margin-top: 2px; width: 220px; background: #fff; border: 1px solid #cbd5e1; border-radius: 4px; padding: 4px; z-index: 40; }
    .lib-search-dd-input { width: 100%; padding: 6px 8px; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 12px; color: #1e293b; margin-bottom: 4px; }
    .lib-search-dd-input:focus { outline: none; border-color: #64748b; }
    .lib-search-dd-list { max-height: 180px; overflow-y: auto; }
    .lib-search-dd-opt { display: flex; align-items: center; justify-content: space-between; padding: 5px 8px; font-size: 12px; color: #1e293b; cursor: pointer; }
    .lib-search-dd-opt:hover { background: #f1f5f9; }
    .lib-search-dd-opt.is-selected { font-weight: 600; }
    .lib-search-dd-empty { padding: 8px; text-align: center; font-size: 11px; color: #94a3b8; }
</style>
<script>
    function togglePublisherDropdown() {
        const panel = document.getElementById('publisher-dropdown-panel');
        const searchInput = document.getElementById('publisher-search-input');
        if (!panel) return;
        const isOpen = panel.style.display !== 'none';
        panel.style.display = isOpen ? 'none' : 'block';
        if (!isOpen && searchInput) {
            searchInput.value = '';
            filterPublisherOptions('');
            searchInput.focus();
        }
    }

    function filterPublisherOptions(keyword) {
        keyword = (keyword || '').toLowerCase().trim();
        const options = document.querySelectorAll('.publisher-option');
        let visibleCount = 0;
        options.forEach(opt => {
            const name = opt.getAttribute('data-name') || '';
            if (!keyword || name.includes(keyword)) {
                opt.style.display = 'flex';
                visibleCount++;
            } else {
                opt.style.display = 'none';
            }
        });
        const noRes = document.getElementById('publisher-no-results');
        if (noRes) {
            noRes.style.display = visibleCount > 0 ? 'none' : 'block';
        }
    }

    function selectPublisher(name) {
        const input = document.getElementById('filter-publisher-input');
        if (input) {
            input.value = name;
            const panel = document.getElementById('publisher-dropdown-panel');
            if (panel) panel.style.display = 'none';
            input.closest('form').submit();
        }
    }

    document.addEventListener('click', function (e) {
        const container = document.getElementById('publisher-dropdown-container');
        const panel = document.getElementById('publisher-dropdown-panel');
        if (container && panel && !container.contains(e.target)) {
            panel.style.display = 'none';
        }
    });

    function confirmDeleteBook(id, title) {
        if (confirm(`Apakah Anda yakin ingin menghapus buku "${title}" dari katalog? Data akan dihapus secara permanen.`)) {
            const form = document.getElementById('delete-book-form');
            if (!form) return;
            form.action = '{{ url('/admin/library') }}/' + id;
            form.submit();
        }
    }
</script>
@endpush