
const menuButton = document.querySelector('.mobile-menu-button');
const nav = document.querySelector('.site-nav');

if (menuButton && nav) {
    const closeMenu = () => {
        nav.classList.remove('open');
        menuButton.setAttribute('aria-expanded', 'false');
        menuButton.setAttribute('aria-label', 'Buka menu');
    };

    menuButton.addEventListener('click', () => {
        const isOpen = nav.classList.toggle('open');
        menuButton.setAttribute('aria-expanded', String(isOpen));
        menuButton.setAttribute('aria-label', isOpen ? 'Tutup menu' : 'Buka menu');
    });

    nav.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest('a')) {
            closeMenu();
        }
    });

    document.addEventListener('click', (event) => {
        if (!nav.contains(event.target) && !menuButton.contains(event.target)) {
            closeMenu();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeMenu();
        }
    });

    window.matchMedia('(min-width: 701px)').addEventListener('change', (event) => {
        if (event.matches) {
            closeMenu();
        }
    });
}

const partnerCarousel = document.querySelector('[data-partner-carousel]');

const motionTargets = document.querySelectorAll(
    '.hero-content > h1, .hero-content > p, .hero-content > .hero-actions, main > section:not(.hero), main > section > .container > h2, main > section > .container > .section-subtitle, main > section > .container > .stats-grid, main > section > .container > .card-grid, main > section > .container > .partner-carousel, main > section > .container > .publication-detail-grid, main > section > .container > .join-choice-grid, main > section > .container > .event-card, main > section > .container > .event-detail-card, main > section > .container > .publication-article, main > section > .container > .book-detail-card, .publication-grid > .publication-card, .book-catalog-grid > .book-catalog-card, .library-section .card-grid > .book-card, .publication-section .card-grid > .publication-card, .stat-card'
);

if (motionTargets.length > 0 && 'IntersectionObserver' in window) {
    const motionObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.05 });

    motionTargets.forEach((target) => {
        target.classList.add('scroll-motion');

        if (target.matches('.hero-content > h1')) {
            target.style.setProperty('--motion-delay', '0ms');
        } else if (target.matches('.hero-content > p')) {
            target.style.setProperty('--motion-delay', '120ms');
        } else if (target.matches('.hero-content > .hero-actions')) {
            target.style.setProperty('--motion-delay', '240ms');
        } else if (target.matches('.publication-card, .book-card, .book-catalog-card, .stat-card')) {
            const siblings = Array.from(target.parentElement.children);
            const index = siblings.indexOf(target);
            target.style.setProperty('--motion-delay', `${Math.min(index, 5) * 80}ms`);
        }

        motionObserver.observe(target);
    });
}

const statisticCounters = document.querySelectorAll('[data-count-to]');

if (statisticCounters.length > 0) {
    const showFinalCount = (counter) => {
        counter.textContent = Number(counter.dataset.countTo).toLocaleString('id-ID');
    };

    const animateCount = (counter) => {
        const target = Number(counter.dataset.countTo);

        if (!Number.isFinite(target) || target < 0) {
            showFinalCount(counter);
            return;
        }

        const duration = 1400;
        const startTime = performance.now();
        const updateCount = (currentTime) => {
            const progress = Math.min((currentTime - startTime) / duration, 1);
            const easedProgress = 1 - ((1 - progress) ** 3);

            counter.textContent = Math.floor(target * easedProgress).toLocaleString('id-ID');

            if (progress < 1) {
                requestAnimationFrame(updateCount);
            } else {
                showFinalCount(counter);
            }
        };

        requestAnimationFrame(updateCount);
    };

    const counterObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                animateCount(entry.target);
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.15 });

    statisticCounters.forEach((counter) => counterObserver.observe(counter));
}

document.querySelectorAll('[data-copy-link]').forEach((button) => {
    button.addEventListener('click', async () => {
        const feedback = button.closest('.publication-share')?.querySelector('.copy-feedback');

        try {
            await navigator.clipboard.writeText(window.location.href);
            if (feedback) {
                feedback.textContent = 'Tautan berhasil disalin.';
            }
        } catch {
            if (feedback) {
                feedback.textContent = 'Salin tautan dari bilah alamat browser.';
            }
        }
    });
});

document.querySelectorAll('[data-event-share]').forEach((button) => {
    button.addEventListener('click', async () => {
        const feedback = button.closest('.event-copy')?.querySelector('[data-event-feedback]');
        const shareData = {
            title: 'Membaca Bersama Gerobak Angkasa',
            text: 'Lihat informasi volunteer event Komunitas Literasi Remaja Tambun Selatan.',
            url: window.location.href,
        };

        try {
            if (navigator.share) {
                await navigator.share(shareData);
            } else {
                await navigator.clipboard.writeText(shareData.url);
                if (feedback) {
                    feedback.textContent = 'Tautan event berhasil disalin.';
                }
            }
        } catch {
            if (feedback) {
                feedback.textContent = 'Tautan event belum dapat dibagikan dari perangkat ini.';
            }
        }
    });
});

if (partnerCarousel) {
    const viewport = partnerCarousel.querySelector('[data-partner-viewport]');
    const track = partnerCarousel.querySelector('[data-partner-track]');
    const partnerSet = partnerCarousel.querySelector('[data-partner-set]');

    if (viewport && track && partnerSet) {
        const prepareCarousel = () => {
            track.querySelectorAll('[data-partner-clone]').forEach((clone) => clone.remove());

            const partnerSetWidth = partnerSet.getBoundingClientRect().width;

            if (partnerSetWidth === 0 || viewport.clientWidth === 0) {
                return;
            }

            while (track.scrollWidth < viewport.clientWidth * 2 + partnerSetWidth) {
                const clone = partnerSet.cloneNode(true);
                clone.removeAttribute('data-partner-set');
                clone.setAttribute('data-partner-clone', '');
                clone.setAttribute('aria-hidden', 'true');
                track.append(clone);
            }

            track.style.setProperty('--partner-distance', `-${partnerSetWidth}px`);
            track.style.setProperty('--partner-duration', `${Math.max(partnerSetWidth / 35, 12)}s`);
        };

        let resizeFrame;
        const resizeObserver = new ResizeObserver(() => {
            cancelAnimationFrame(resizeFrame);
            resizeFrame = requestAnimationFrame(prepareCarousel);
        });

        resizeObserver.observe(viewport);
        window.addEventListener('load', prepareCarousel);
        document.addEventListener('DOMContentLoaded', prepareCarousel);
        
        partnerCarousel.querySelectorAll('img').forEach((img) => {
            if (!img.complete) {
                img.addEventListener('load', prepareCarousel, { once: true });
            }
        });

        prepareCarousel();
    }
}

document.querySelectorAll('[data-related-carousel]').forEach((carousel) => {
    const track = carousel.querySelector('[data-related-track]');
    const controls = carousel.querySelectorAll('[data-related-scroll]');

    if (!track || controls.length === 0) {
        return;
    }

    const updateControls = () => {
        controls.forEach((button) => {
            const atStart = track.scrollLeft <= 1;
            const atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 1;
            button.disabled = track.scrollWidth <= track.clientWidth + 1
                || (button.dataset.relatedScroll === 'prev' && atStart)
                || (button.dataset.relatedScroll === 'next' && atEnd);
        });
    };

    controls.forEach((button) => {
        button.addEventListener('click', () => {
            const firstCard = track.querySelector('.publication-related-card');
            const gap = Number.parseFloat(getComputedStyle(track).columnGap) || 0;
            const distance = firstCard ? firstCard.getBoundingClientRect().width + gap : track.clientWidth;
            const direction = button.dataset.relatedScroll === 'prev' ? -1 : 1;

            track.scrollBy({ left: distance * direction, behavior: 'smooth' });
        });
    });

    track.addEventListener('scroll', updateControls, { passive: true });
    if ('ResizeObserver' in window) {
        new ResizeObserver(updateControls).observe(track);
    } else {
        window.addEventListener('resize', updateControls);
    }
    updateControls();
});
