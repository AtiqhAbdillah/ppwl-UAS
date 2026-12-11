@extends('layouts.app', ['title' => $publication->title])

@section('content')
<section class="publication-detail-section">
    <div class="container">
        <nav class="page-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('publications.index') }}">Publication</a>
            <span aria-hidden="true">&gt;</span>
            <span aria-current="page">Detail</span>
        </nav>
        <div class="publication-detail-layout">
            <article class="publication-article">
                <img class="publication-feature-image" src="{{ $publication->featured_image_path ? asset('assets/images/publications/'.$publication->featured_image_path) : 'https://placehold.co/800x400?text=No+Image' }}" alt="{{ $publication->title }}" fetchpriority="high">
                @if ($publication->galleryImages->isNotEmpty())
                    <section class="publication-gallery" aria-labelledby="publication-gallery-title">
                        <div class="publication-gallery-heading">
                            <div>
                                <span class="publication-gallery-eyebrow">Dokumentasi</span>
                                <h2 id="publication-gallery-title">Galeri Kegiatan</h2>
                            </div>
                            <span>{{ $publication->galleryImages->count() }} foto</span>
                        </div>
                        <div class="publication-gallery-grid">
                            @foreach ($publication->galleryImages as $image)
                                <button
                                    class="publication-gallery-item"
                                    type="button"
                                    data-gallery-image="{{ asset('assets/images/publications/'.$image->image_path) }}"
                                    aria-label="Lihat foto {{ $loop->iteration }} dari {{ $publication->title }}"
                                >
                                    <img
                                        src="{{ asset('assets/images/publications/'.$image->image_path) }}"
                                        alt="{{ $publication->title }} — foto {{ $loop->iteration }}"
                                        loading="lazy"
                                        decoding="async"
                                    >
                                    <span><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></span>
                                </button>
                            @endforeach
                        </div>
                    </section>
                @endif
                <div class="publication-share">
                    <span>Bagikan:</span>
                    <div>
                        <a class="share-whatsapp" href="https://wa.me/?text={{ urlencode(request()->url()) }}" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> WhatsApp</a>
                        <a class="share-facebook" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(request()->url()) }}" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-facebook-f" aria-hidden="true"></i> Facebook</a>
                        <a class="share-instagram" href="https://www.instagram.com/" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-instagram" aria-hidden="true"></i> Instagram</a>
                        <button class="share-copy" type="button" data-copy-link><i class="fa-solid fa-link" aria-hidden="true"></i> Copy Link</button>
                    </div>
                    <span class="copy-feedback" aria-live="polite"></span>
                </div>
                <h1>{{ $publication->title }}</h1>
                <p class="publication-article-date"><i class="fa-regular fa-calendar" aria-hidden="true"></i> {{ \Carbon\Carbon::parse($publication->published_at)->translatedFormat('l, d F Y') }}</p>
                <div class="publication-article-copy">
                    {!! strip_tags($publication->content) !== $publication->content ? $publication->content : nl2br(e($publication->content)) !!}
                </div>
                @if ($relatedPosts->isNotEmpty())
                    <section class="publication-related" data-related-carousel aria-labelledby="publication-related-title">
                        <div class="publication-related-heading">
                            <div>
                                <span class="publication-gallery-eyebrow">Jelajahi lainnya</span>
                                <h2 id="publication-related-title">Publikasi Terkait</h2>
                            </div>
                            <div class="publication-related-controls">
                                <button type="button" data-related-scroll="prev" aria-controls="publication-related-track" aria-label="Geser publikasi ke kiri">
                                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                </button>
                                <button type="button" data-related-scroll="next" aria-controls="publication-related-track" aria-label="Geser publikasi ke kanan">
                                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                        <div class="publication-related-track" id="publication-related-track" data-related-track tabindex="0" aria-label="Daftar publikasi terkait">
                            @foreach ($relatedPosts as $related)
                                @php
                                    $relatedImage = $related->featured_image_path
                                        ? asset('assets/images/publications/'.$related->featured_image_path)
                                        : 'https://placehold.co/600x400?text=No+Image';
                                @endphp
                                <article class="publication-related-card">
                                    <button
                                        class="publication-related-image"
                                        type="button"
                                        data-gallery-image="{{ $relatedImage }}"
                                        aria-label="Lihat gambar {{ $related->title }}"
                                    >
                                        <img src="{{ $relatedImage }}" alt="{{ $related->title }}" loading="lazy" decoding="async">
                                        <span><i class="fa-solid fa-up-right-and-down-left-from-center" aria-hidden="true"></i></span>
                                    </button>
                                    <div class="publication-related-card-body">
                                        @if ($related->published_at)
                                            <time datetime="{{ $related->published_at->format('Y-m-d') }}">
                                                {{ $related->published_at->translatedFormat('d F Y') }}
                                            </time>
                                        @endif
                                        <h3><a href="{{ route('publications.show', $related->slug) }}">{{ $related->title }}</a></h3>
                                        <a class="publication-related-link" href="{{ route('publications.show', $related->slug) }}">
                                            Baca berita <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif
            </article>
            <aside class="publication-sidebar">
                <section class="sidebar-box">
                    <h2>Pencarian</h2>
                    <form action="{{ route('publications.index') }}" method="GET" role="search">
                        <label class="sr-only" for="detail-search">Cari kata kunci</label>
                        <input id="detail-search" type="search" name="q" placeholder="Kata Kunci ...">
                    </form>
                </section>
                <section class="sidebar-box recent-posts">
                    <h2>Berita Terbaru</h2>
                    @foreach ($recentPosts as $recent)
                        <a class="recent-post" href="{{ route('publications.show', $recent->slug) }}">
                            <img src="{{ $recent->featured_image_path ? asset('assets/images/publications/'.$recent->featured_image_path) : 'https://placehold.co/150x150?text=No+Image' }}" alt="{{ $recent->title }}" loading="lazy" decoding="async">
                            <span><strong>{{ $recent->title }}</strong><small>{{ \Carbon\Carbon::parse($recent->published_at)->translatedFormat('l, d F Y') }}</small></span>
                        </a>
                    @endforeach
                </section>
            </aside>
        </div>
    </div>
</section>

<dialog class="publication-lightbox" id="publication-lightbox" aria-label="Foto galeri">
    <button class="publication-lightbox-close" type="button" aria-label="Tutup foto">
        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
    </button>
    <img src="" alt="" id="publication-lightbox-image">
</dialog>

<script>
    const publicationLightbox = document.getElementById('publication-lightbox');
    const publicationLightboxImage = document.getElementById('publication-lightbox-image');

    document.querySelectorAll('[data-gallery-image]').forEach((button) => {
        button.addEventListener('click', () => {
            publicationLightboxImage.src = button.dataset.galleryImage;
            publicationLightboxImage.alt = button.getAttribute('aria-label') || 'Foto galeri publikasi';
            publicationLightbox.showModal();
        });
    });

    publicationLightbox.querySelector('.publication-lightbox-close').addEventListener('click', () => {
        publicationLightbox.close();
    });

    publicationLightbox.addEventListener('click', (event) => {
        if (event.target === publicationLightbox) {
            publicationLightbox.close();
        }
    });
</script>
@endsection