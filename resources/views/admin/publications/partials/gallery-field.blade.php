@php
    $galleryImages = isset($article) ? $article->galleryImages : collect();
@endphp

<section class="rounded-xl border border-slate-200 p-4 sm:p-5" aria-labelledby="publication-gallery-title">
    <div class="mb-4">
        <h2 id="publication-gallery-title" class="text-sm font-semibold text-slate-800">Galeri Foto</h2>
        <p class="mt-1 text-xs text-slate-500">Tambahkan sampai 12 foto untuk ditampilkan bersama artikel. Maksimal 10 MB per foto.</p>
    </div>

    @if ($galleryImages->isNotEmpty())
        <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($galleryImages as $image)
                <label class="group overflow-hidden rounded-lg border border-slate-200 bg-white">
                    <img
                        src="{{ asset('assets/images/publications/'.$image->image_path) }}"
                        alt="Foto galeri {{ $loop->iteration }}"
                        class="aspect-[4/3] w-full object-cover"
                        loading="lazy"
                    >
                    <span class="flex items-center gap-2 px-3 py-2 text-xs text-slate-600 group-has-[:checked]:bg-rose-50 group-has-[:checked]:text-rose-700">
                        <input type="checkbox" name="remove_gallery_images[]" value="{{ $image->id }}" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                        Hapus foto ini
                    </span>
                </label>
            @endforeach
        </div>
    @endif

    <label for="gallery-images-input" class="flex cursor-pointer flex-col items-center justify-center rounded-lg border border-dashed border-slate-300 bg-slate-50/60 px-5 py-7 text-center transition hover:border-[#0A2373] hover:bg-[#0A2373]/[0.03]">
        <i class="fa-regular fa-images mb-2 text-2xl text-[#0A2373]" aria-hidden="true"></i>
        <span class="text-xs font-semibold text-slate-700">Pilih foto galeri</span>
        <span class="mt-1 text-[11px] text-slate-500">JPG, PNG, WebP, atau AVIF</span>
    </label>
    <input
        id="gallery-images-input"
        type="file"
        name="gallery_images[]"
        accept="image/jpeg,image/png,image/webp,image/avif"
        multiple
        class="sr-only"
    >
    <div id="gallery-images-preview" class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4" aria-live="polite"></div>
</section>

<script>
    document.getElementById('gallery-images-input')?.addEventListener('change', function () {
        const preview = document.getElementById('gallery-images-preview');
        preview.replaceChildren();

        Array.from(this.files || []).forEach((file) => {
            const figure = document.createElement('figure');
            figure.className = 'overflow-hidden rounded-lg border border-slate-200 bg-white';

            const image = document.createElement('img');
            image.src = URL.createObjectURL(file);
            image.alt = file.name;
            image.className = 'aspect-[4/3] w-full object-cover';

            const caption = document.createElement('figcaption');
            caption.className = 'truncate px-2 py-1.5 text-[11px] text-slate-600';
            caption.textContent = file.name;

            figure.append(image, caption);
            preview.append(figure);
        });
    });
</script>
