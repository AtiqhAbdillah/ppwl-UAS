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
                                    data-gallery-index="{{ $loop->index }}"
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

<div class="gallery-overlay" id="publication-lightbox" role="dialog" aria-modal="true" aria-label="Foto galeri kegiatan">
    <button class="gallery-overlay-close" type="button" data-gallery-close aria-label="Tutup foto">
        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
    </button>

    <div class="gallery-overlay-stage" data-gallery-stage>
        <img src="" alt="" id="publication-lightbox-image">

        <div class="gallery-overlay-controls" id="publication-lightbox-controls">
            <button class="gallery-overlay-nav" type="button" data-gallery-prev aria-label="Foto sebelumnya">
                <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
            </button>
            <span class="gallery-overlay-counter" id="publication-lightbox-counter">1 / 1</span>
            <button class="gallery-overlay-nav" type="button" data-gallery-next aria-label="Foto berikutnya">
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            </button>
        </div>
    </div>
</div>

<script>
    (() => {
        const overlay = document.getElementById('publication-lightbox');
        const overlayImage = document.getElementById('publication-lightbox-image');
        const controls = document.getElementById('publication-lightbox-controls');
        const counter = document.getElementById('publication-lightbox-counter');
        const triggers = Array.from(document.querySelectorAll('[data-gallery-image]'));

        if (!overlay || !overlayImage || triggers.length === 0) {
            return;
        }

        const items = triggers.map((btn) => ({
            src: btn.dataset.galleryImage,
            alt: btn.getAttribute('aria-label') || 'Foto galeri publikasi',
        }));

        let currentIndex = 0;

        function renderSlide(index) {
            const total = items.length;
            currentIndex = ((index % total) + total) % total;
            overlayImage.src = items[currentIndex].src;
            overlayImage.alt = items[currentIndex].alt;
            counter.textContent = `${currentIndex + 1} / ${total}`;
            controls.hidden = total <= 1;
        }

        function openLightbox(index) {
            renderSlide(index);
            overlay.classList.add('is-open');
            document.documentElement.style.overflow = 'hidden';
            document.body.style.overflow = 'hidden';
        }

        function closeLightbox() {
            overlay.classList.remove('is-open');
            document.documentElement.style.overflow = '';
            document.body.style.overflow = '';
            overlayImage.src = '';
        }

        triggers.forEach((button, idx) => {
            button.addEventListener('click', (event) => {
                event.preventDefault();
                openLightbox(idx);
            });
        });

        overlay.querySelector('[data-gallery-close]')?.addEventListener('click', closeLightbox);

        overlay.querySelector('[data-gallery-prev]')?.addEventListener('click', (event) => {
            event.stopPropagation();
            renderSlide(currentIndex - 1);
        });

        overlay.querySelector('[data-gallery-next]')?.addEventListener('click', (event) => {
            event.stopPropagation();
            renderSlide(currentIndex + 1);
        });

        overlay.addEventListener('click', (event) => {
            if (event.target === overlay || event.target.hasAttribute('data-gallery-stage')) {
                closeLightbox();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (!overlay.classList.contains('is-open')) {
                return;
            }
            if (event.key === 'Escape') {
                closeLightbox();
            } else if (event.key === 'ArrowLeft') {
                renderSlide(currentIndex - 1);
            } else if (event.key === 'ArrowRight') {
                renderSlide(currentIndex + 1);
            }
        });
    })();
</script>
@endsection