@extends('layouts.app', ['title' => 'Publikasi & Kabar Komunitas'])

@section('content')
<section class="publication-list-section">
    <div class="container">
        <header class="publication-heading">
            <h1>Publikasi &amp; Kabar Komunitas</h1>
            <p>Temukan liputan kegiatan, artikel literasi, publikasi internal, serta liputan media eksternal seputar<br class="desktop-only"> Komunitas Literasi Remaja Tambun Selatan.</p>
            <form class="publication-search" action="{{ route('publications.index') }}" method="GET" role="search">
                <label class="sr-only" for="publication-search">Cari berita</label>
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <input id="publication-search" type="search" name="q" value="{{ request('q') }}" placeholder="Cari Berita...">
                <input type="hidden" name="source" id="publication-search-source-input" value="{{ request('source', 'all') }}">
                <button class="btn btn-primary" type="submit">Cari</button>
            </form>
        </header>

        @php
            $externalNews = require resource_path('views/partials/external-news.php');

            $dbItems = collect($articles->items())->map(function ($article) {
                $dateObj = $article->published_at ? \Carbon\Carbon::parse($article->published_at) : ($article->updated_at ?? now());
                $catLower = strtolower((string) ($article->category ?? ''));
                $isExternal = $catLower === 'liputan media' || str_contains($catLower, 'eksternal');

                $externalUrl = null;
                if ($isExternal && !empty($article->content)) {
                    if (preg_match('/href=["\'](https?:\/\/[^"\']+)["\']/i', $article->content, $matches)) {
                        $externalUrl = $matches[1];
                    } elseif (preg_match('/(https?:\/\/[^\s<]+)/i', strip_tags($article->content), $matches)) {
                        $externalUrl = $matches[1];
                    }
                }

                $rawPlain = trim(strip_tags(str_replace('</p>', ' ', (string) $article->content)));
                if ($externalUrl) {
                    $rawPlain = trim(str_replace($externalUrl, '', $rawPlain));
                }
                $summary = $rawPlain !== '' ? \Illuminate\Support\Str::limit($rawPlain, 150) : '';

                $mediaLabel = $article->category ?: 'Liputan Media';
                if ($externalUrl) {
                    $host = parse_url($externalUrl, PHP_URL_HOST);
                    if ($host) {
                        $mediaLabel = preg_replace('/^www\./i', '', $host);
                    }
                }

                return [
                    'id' => 'db-' . $article->id,
                    'source' => $isExternal ? 'external' : 'internal',
                    'media' => $mediaLabel,
                    'category' => $article->category,
                    'date_raw' => $dateObj->format('Y-m-d'),
                    'date_label' => $dateObj->translatedFormat('d F Y'),
                    'title' => $article->title,
                    'summary' => $summary,
                    'url' => $isExternal && $externalUrl ? $externalUrl : route('publications.show', $article->slug),
                    'image' => $article->featured_image_path ? asset('assets/images/publications/'.$article->featured_image_path) : 'https://placehold.co/600x400?text=No+Image',
                    'gallery_count' => $article->gallery_images_count,
                    'timestamp' => $dateObj->timestamp,
                ];
            });

            $externalItems = collect($externalNews)->map(function ($ext) {
                $dateObj = \Carbon\Carbon::parse($ext['date_raw']);
                // Only include external items if no specific internal-only category filter or keyword blocks them
                return array_merge($ext, [
                    'timestamp' => $dateObj->timestamp,
                ]);
            });

            // Filter external items by search query or category if user filtered
            $qFilter = strtolower(trim((string) request('q', '')));
            $catFilter = trim((string) request('category', ''));

            if ($qFilter !== '') {
                $externalItems = $externalItems->filter(function ($item) use ($qFilter) {
                    return str_contains(strtolower($item['title']), $qFilter)
                        || str_contains(strtolower($item['summary']), $qFilter)
                        || str_contains(strtolower($item['media']), $qFilter);
                });
            }

            if ($catFilter !== '') {
                $externalItems = $externalItems->filter(function ($item) use ($catFilter) {
                    return strcasecmp($item['category'], $catFilter) === 0;
                });
            }

            $allMergedItems = $dbItems
                ->concat($externalItems)
                ->sortByDesc('timestamp')
                ->values();
        @endphp

        <!-- Tab Pemisah Publikasi Internal & Liputan Eksternal -->
        <div class="publication-source-tabs" role="tablist" aria-label="Sumber publikasi">
            <button type="button" class="pub-tab active" data-target="all" onclick="switchPublicationSource('all', this)">Semua</button>
            <button type="button" class="pub-tab" data-target="internal" onclick="switchPublicationSource('internal', this)">Publikasi Internal</button>
            <button type="button" class="pub-tab" data-target="external" onclick="switchPublicationSource('external', this)">Liputan Media Eksternal</button>
        </div>

        <form class="publication-filter-bar" action="{{ route('publications.index') }}" method="GET">
            <span>Menampilkan <strong id="publication-visible-count">{{ $allMergedItems->count() }}</strong> publikasi</span>
            <label for="publication-category">Jenis Kategori</label>
            <select id="publication-category" name="category" onchange="this.form.submit()">
                <option value="">Semua kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
            <input type="hidden" name="source" id="publication-source-input" value="{{ request('source', 'all') }}">
            @if (request('q'))
                <input type="hidden" name="q" value="{{ request('q') }}">
            @endif
        </form>

        <!-- Daftar Publikasi (3x3 = 9 kartu per halaman) -->
        <div id="publication-list-wrap">
            <div class="publication-grid" id="publication-grid"></div>

            <p class="publication-empty hidden" id="publication-empty-state">Berita dengan kata kunci tersebut belum ditemukan.</p>

            <!-- Pagination Standar (tampil jika berita > 3x3 = 9) -->
            <nav class="publication-pagination" id="publication-pagination-controls" aria-label="Navigasi halaman publikasi"></nav>
        </div>

        <!-- Template Pool of All Cards (sorted newest first) -->
        <template id="publication-cards-pool">
            @foreach ($allMergedItems as $item)
                @if ($item['source'] === 'internal')
                    <a class="publication-card" data-source="internal" data-id="{{ $item['id'] ?? $item['url'] }}" data-timestamp="{{ $item['timestamp'] }}" href="{{ $item['url'] }}">
                        <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy" decoding="async">
                        <div class="publication-card-body">
                            <span class="publication-category">{{ $item['category'] }}</span>
                            <span class="card-date">{{ $item['date_label'] }}</span>
                            @if (($item['gallery_count'] ?? 0) > 0)
                                <span class="publication-card-gallery"><i class="fa-solid fa-images" aria-hidden="true"></i> {{ $item['gallery_count'] }} foto</span>
                            @endif
                            <h2>{{ $item['title'] }}</h2>
                            @if (!empty($item['summary']))
                                <p>{{ $item['summary'] }}</p>
                            @endif
                        </div>
                    </a>
                @else
                    <a class="publication-card external-media-card" data-source="external" data-id="{{ $item['id'] ?? $item['url'] }}" data-timestamp="{{ $item['timestamp'] }}" href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer">
                        <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy" decoding="async">
                        <div class="publication-card-body">
                            <div class="external-media-meta">
                                <span class="external-media-badge"><i class="fa-solid fa-newspaper" aria-hidden="true"></i> {{ $item['media'] }}</span>
                                <span class="card-date">{{ $item['date_label'] }}</span>
                            </div>
                            <h2>{{ $item['title'] }}</h2>
                            @if (!empty($item['summary']))
                                <p>{{ $item['summary'] }}</p>
                            @endif
                            <span class="external-media-link">Baca di {{ $item['media'] }} <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></span>
                        </div>
                    </a>
                @endif
            @endforeach
        </template>
    </div>
</section>

@php
    $backendPageUrls = collect(range(2, max(1, $articles->lastPage())))
        ->filter(fn ($p) => $p >= 2 && $p !== $articles->currentPage())
        ->map(fn ($p) => $articles->url($p))
        ->values()
        ->all();
    $initialPubSource = in_array(request('source'), ['all', 'internal', 'external']) ? request('source') : 'all';
@endphp

<script>
    const PUB_PER_PAGE = 9; // 3x3 grid
    const BACKEND_PAGE_URLS = @json($backendPageUrls);
    let activePubSource = @json($initialPubSource);
    let currentPubPage = 1;
    let totalPubPages = 1;

    function getSortedPoolCards() {
        const pool = document.getElementById('publication-cards-pool');
        if (!pool) return [];
        const cards = Array.from(pool.content.children);
        cards.sort((a, b) => {
            const ta = Number(a.getAttribute('data-timestamp') || 0);
            const tb = Number(b.getAttribute('data-timestamp') || 0);
            return tb - ta;
        });
        return cards;
    }

    function renderPublicationPage(source, keepPage = false) {
        activePubSource = source;
        if (!keepPage) {
            currentPubPage = 1;
        }

        const grid = document.getElementById('publication-grid');
        const controls = document.getElementById('publication-pagination-controls');
        const emptyState = document.getElementById('publication-empty-state');
        const countEl = document.getElementById('publication-visible-count');

        if (!grid || !controls) return;

        const allCards = getSortedPoolCards();
        let hiddenStaticIds = [];
        try {
            const rawHidden = localStorage.getItem('pub_hidden_static_external_v1');
            const parsed = rawHidden ? JSON.parse(rawHidden) : [];
            if (Array.isArray(parsed)) hiddenStaticIds = parsed;
        } catch (e) {}

        const filteredCards = allCards.filter(card => {
            const cardId = card.getAttribute('data-id');
            if (cardId && hiddenStaticIds.includes(cardId)) return false;
            if (source === 'all') return true;
            return card.getAttribute('data-source') === source;
        });

        if (countEl) countEl.textContent = filteredCards.length;

        grid.innerHTML = '';
        controls.innerHTML = '';

        if (filteredCards.length === 0) {
            emptyState.classList.remove('hidden');
            return;
        }
        emptyState.classList.add('hidden');

        totalPubPages = Math.ceil(filteredCards.length / PUB_PER_PAGE);
        if (currentPubPage > totalPubPages) {
            currentPubPage = Math.max(1, totalPubPages);
        }

        const start = (currentPubPage - 1) * PUB_PER_PAGE;
        const pageCards = filteredCards.slice(start, start + PUB_PER_PAGE);
        pageCards.forEach(card => grid.appendChild(card.cloneNode(true)));

        if (totalPubPages > 1) {
            const prevBtn = document.createElement('button');
            prevBtn.type = 'button';
            prevBtn.className = 'pub-page-btn pub-page-arrow' + (currentPubPage <= 1 ? ' disabled' : '');
            prevBtn.setAttribute('aria-label', 'Halaman sebelumnya');
            prevBtn.innerHTML = '&lsaquo;';
            if (currentPubPage <= 1) {
                prevBtn.disabled = true;
            } else {
                prevBtn.onclick = () => goToPubPage(currentPubPage - 1);
            }
            controls.appendChild(prevBtn);

            for (let i = 1; i <= totalPubPages; i++) {
                const pageBtn = document.createElement('button');
                pageBtn.type = 'button';
                pageBtn.className = 'pub-page-btn' + (i === currentPubPage ? ' current' : '');
                pageBtn.textContent = String(i);
                pageBtn.setAttribute('aria-label', 'Halaman ' + i);
                pageBtn.onclick = () => goToPubPage(i);
                controls.appendChild(pageBtn);
            }

            const nextBtn = document.createElement('button');
            nextBtn.type = 'button';
            nextBtn.className = 'pub-page-btn pub-page-arrow' + (currentPubPage >= totalPubPages ? ' disabled' : '');
            nextBtn.setAttribute('aria-label', 'Halaman berikutnya');
            nextBtn.innerHTML = '&rsaquo;';
            if (currentPubPage >= totalPubPages) {
                nextBtn.disabled = true;
            } else {
                nextBtn.onclick = () => goToPubPage(currentPubPage + 1);
            }
            controls.appendChild(nextBtn);
        }
    }

    function goToPubPage(page) {
        if (page < 1) page = 1;
        if (page > totalPubPages) page = totalPubPages;
        currentPubPage = page;
        renderPublicationPage(activePubSource, true);

        const wrap = document.getElementById('publication-list-wrap');
        if (wrap) {
            wrap.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function switchPublicationSource(target, btn) {
        document.querySelectorAll('.publication-source-tabs .pub-tab').forEach(tab => {
            tab.classList.toggle('active', tab.getAttribute('data-target') === target);
        });
        const sourceInput = document.getElementById('publication-source-input');
        if (sourceInput) sourceInput.value = target;
        const searchSourceInput = document.getElementById('publication-search-source-input');
        if (searchSourceInput) searchSourceInput.value = target;

        const url = new URL(window.location.href);
        if (target === 'all') {
            url.searchParams.delete('source');
        } else {
            url.searchParams.set('source', target);
        }
        window.history.replaceState({}, '', url.toString());

        renderPublicationPage(target, false);
    }

    async function loadRemainingInternalPages() {
        if (!BACKEND_PAGE_URLS || BACKEND_PAGE_URLS.length === 0) return;
        const pool = document.getElementById('publication-cards-pool');
        if (!pool) return;

        const existingIds = new Set(
            Array.from(pool.content.children).map(el => el.getAttribute('data-id') || el.getAttribute('href'))
        );

        try {
            const responses = await Promise.all(
                BACKEND_PAGE_URLS.map(u => fetch(u, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(r => r.text()))
            );
            const parser = new DOMParser();
            let added = false;

            responses.forEach(html => {
                const doc = parser.parseFromString(html, 'text/html');
                const remotePool = doc.getElementById('publication-cards-pool');
                if (!remotePool) return;
                Array.from(remotePool.content.children).forEach(card => {
                    const cardKey = card.getAttribute('data-id') || card.getAttribute('href');
                    if (cardKey && !existingIds.has(cardKey)) {
                        existingIds.add(cardKey);
                        pool.content.appendChild(document.importNode(card, true));
                        added = true;
                    }
                });
            });

            if (added) {
                renderPublicationPage(activePubSource, true);
            }
        } catch (e) {
            // Silent fallback: keep initially loaded cards
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const activeBtn = document.querySelector(`.publication-source-tabs .pub-tab[data-target="${activePubSource}"]`);
        if (activeBtn) {
            document.querySelectorAll('.publication-source-tabs .pub-tab').forEach(tab => tab.classList.remove('active'));
            activeBtn.classList.add('active');
        }
        renderPublicationPage(activePubSource, false);
        loadRemainingInternalPages();
    });
</script>
@endsection
