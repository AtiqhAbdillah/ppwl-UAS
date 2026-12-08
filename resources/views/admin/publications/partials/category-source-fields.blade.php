@php
    $selectedCategory = old('category', $article->category ?? null);
    $catLower = strtolower((string) $selectedCategory);
    $isExternalSelected = $catLower === 'liputan media' || str_contains($catLower, 'eksternal');
    $initialExternalLink = old('external_link', '');
    if ($initialExternalLink === '' && isset($article) && !empty($article->content)) {
        if (preg_match('/href=["\'](https?:\/\/[^"\']+)["\']/i', $article->content, $matches)) {
            $initialExternalLink = $matches[1];
        } elseif (preg_match('/(https?:\/\/[^\s<]+)/i', strip_tags($article->content), $matches)) {
            $initialExternalLink = $matches[1];
        }
    }
@endphp

<!-- 3 Kolom: Sumber Publikasi, Kategori Publikasi & Tanggal Publikasi -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
    <div>
        <label for="pub-source-select" class="block text-xs font-semibold text-slate-700 mb-1.5">Sumber Publikasi</label>
        <select id="pub-source-select" onchange="handlePubSourceChange(this.value)" class="pub-simple-field">
            <option value="internal" @selected(!$isExternalSelected)>Internal</option>
            <option value="external" @selected($isExternalSelected)>Eksternal</option>
        </select>
    </div>

    <div>
        <label for="pub-category-select" class="block text-xs font-semibold text-slate-700 mb-1.5">Kategori Publikasi <span class="text-rose-500">*</span></label>

        <select id="pub-category-select" name="category" required onchange="handlePubCategoryChange(this.value)" class="pub-simple-field">
            <option value="" disabled @selected($selectedCategory === null || $selectedCategory === '')>Pilih kategori</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat }}" data-cat-option="1" @selected($selectedCategory === $cat)>{{ $cat }}</option>
            @endforeach
            <option value="__custom__">+ Tambah kategori</option>
            <option value="__delete__">- Hapus kategori</option>
        </select>

        <div id="pub-category-add-box" class="pub-inline-box" style="display: none;">
            <input type="text" id="pub-category-input" maxlength="100" placeholder="Nama kategori baru" class="pub-simple-field" onkeydown="if (event.key === 'Enter') { event.preventDefault(); confirmAddPubCategory(); }">
            <button type="button" onclick="confirmAddPubCategory()" class="pub-simple-btn">Tambah</button>
            <button type="button" onclick="cancelPubCategoryAction()" class="pub-simple-btn" title="Batal">&times;</button>
        </div>

        <div id="pub-category-delete-box" class="pub-inline-box" style="display: none;">
            <select id="pub-category-delete-select" class="pub-simple-field"></select>
            <button type="button" onclick="confirmDeletePubCategory()" class="pub-simple-btn">Hapus</button>
            <button type="button" onclick="cancelPubCategoryAction()" class="pub-simple-btn" title="Batal">&times;</button>
        </div>
    </div>

    <div>
        <label for="pub-published-at" class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Publikasi <span class="text-rose-500">*</span></label>
        <input
            id="pub-published-at"
            type="date"
            name="published_at"
            required
            value="{{ old('published_at', isset($article) && $article->published_at ? \Carbon\Carbon::parse($article->published_at)->format('Y-m-d') : now()->format('Y-m-d')) }}"
            class="pub-simple-field"
        >
    </div>
</div>

<!-- Link Berita Eksternal (hanya tampil saat Sumber Publikasi = Eksternal) -->
<div id="pub-external-link-wrapper" style="{{ $isExternalSelected ? '' : 'display: none;' }}">
    <label for="pub-external-link-input" class="block text-xs font-semibold text-slate-700 mb-1.5">Link Berita Eksternal <span class="text-rose-500">*</span></label>
    <input
        id="pub-external-link-input"
        type="url"
        name="external_link"
        value="{{ $initialExternalLink }}"
        placeholder="https://contoh-media.com/berita-eksternal"
        class="pub-simple-field"
        @if($isExternalSelected) required @endif
    >
</div>

@push('scripts')
<style>
    .pub-simple-field {
        width: 100%;
        padding: 9px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        color: #1e293b;
        background-color: #ffffff;
    }
    .pub-simple-field:focus {
        outline: none;
        border-color: #64748b;
    }
    .pub-inline-box {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .pub-simple-btn {
        padding: 9px 10px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background-color: #f8fafc;
        color: #334155;
        font-size: 12px;
        cursor: pointer;
        white-space: nowrap;
    }
    .pub-simple-btn:hover {
        background-color: #f1f5f9;
    }
</style>
<script>
    (function () {
        const CUSTOM_KEY = 'pub_custom_categories_v1';
        const DELETED_KEY = 'pub_deleted_categories_v1';

        const sourceSelect = document.getElementById('pub-source-select');
        const categorySelect = document.getElementById('pub-category-select');
        const addBox = document.getElementById('pub-category-add-box');
        const addInput = document.getElementById('pub-category-input');
        const deleteBox = document.getElementById('pub-category-delete-box');
        const deleteSelect = document.getElementById('pub-category-delete-select');
        const externalLinkWrapper = document.getElementById('pub-external-link-wrapper');
        const externalLinkInput = document.getElementById('pub-external-link-input');
        const contentRequiredStar = document.getElementById('pub-content-required-star');

        let lastValidCategory = categorySelect.value || '';

        function readList(key) {
            try {
                const raw = localStorage.getItem(key);
                const parsed = raw ? JSON.parse(raw) : [];
                return Array.isArray(parsed) ? parsed : [];
            } catch (e) {
                return [];
            }
        }

        function writeList(key, items) {
            try {
                localStorage.setItem(key, JSON.stringify(items));
            } catch (e) {}
        }

        function insertCategoryOption(name) {
            const existing = Array.from(categorySelect.options).find(
                (opt) => opt.dataset.catOption === '1' && opt.value.toLowerCase() === name.toLowerCase()
            );
            if (existing) {
                return existing;
            }
            const opt = new Option(name, name);
            opt.dataset.catOption = '1';
            const customTrigger = categorySelect.querySelector('option[value="__custom__"]');
            categorySelect.insertBefore(opt, customTrigger);
            return opt;
        }

        function refreshDeleteTrigger() {
            const catOptions = Array.from(categorySelect.options).filter((opt) => opt.dataset.catOption === '1');
            const deleteTrigger = categorySelect.querySelector('option[value="__delete__"]');
            if (deleteTrigger) {
                deleteTrigger.hidden = catOptions.length === 0;
            }
        }

        function updateExternalModeUI() {
            const isExternal = sourceSelect.value === 'external';
            if (externalLinkWrapper && externalLinkInput) {
                externalLinkWrapper.style.display = isExternal ? '' : 'none';
                if (isExternal) {
                    externalLinkInput.setAttribute('required', 'required');
                } else {
                    externalLinkInput.removeAttribute('required');
                }
            }
            if (contentRequiredStar) {
                contentRequiredStar.style.display = isExternal ? 'none' : '';
            }
        }

        function syncSourceFromCategory(val) {
            const lower = (val || '').toLowerCase();
            if (lower === 'liputan media' || lower.includes('eksternal')) {
                sourceSelect.value = 'external';
            } else if (val && val !== '__custom__' && val !== '__delete__') {
                sourceSelect.value = 'internal';
            }
            updateExternalModeUI();
        }

        function showSelectMode() {
            addBox.style.display = 'none';
            deleteBox.style.display = 'none';
            addInput.removeAttribute('name');
            addInput.removeAttribute('required');
            categorySelect.setAttribute('name', 'category');
            categorySelect.setAttribute('required', 'required');
            categorySelect.style.display = '';
        }

        window.handlePubSourceChange = function (sourceVal) {
            showSelectMode();
            if (sourceVal === 'external') {
                const opt = insertCategoryOption('Liputan Media');
                const deleted = readList(DELETED_KEY).filter((item) => item.toLowerCase() !== 'liputan media');
                writeList(DELETED_KEY, deleted);
                categorySelect.value = opt.value;
                lastValidCategory = opt.value;
                refreshDeleteTrigger();
            } else {
                const lower = (categorySelect.value || '').toLowerCase();
                if (lower === 'liputan media' || lower.includes('eksternal')) {
                    categorySelect.value = '';
                    lastValidCategory = '';
                }
            }
            updateExternalModeUI();
        };

        window.handlePubCategoryChange = function (val) {
            if (val === '__custom__') {
                categorySelect.style.display = 'none';
                categorySelect.removeAttribute('name');
                categorySelect.removeAttribute('required');
                deleteBox.style.display = 'none';
                addBox.style.display = 'flex';
                addInput.setAttribute('name', 'category');
                addInput.setAttribute('required', 'required');
                addInput.value = '';
                addInput.focus();
                return;
            }

            if (val === '__delete__') {
                const catOptions = Array.from(categorySelect.options).filter((opt) => opt.dataset.catOption === '1');
                if (catOptions.length === 0) {
                    categorySelect.value = lastValidCategory;
                    return;
                }
                deleteSelect.innerHTML = '';
                catOptions.forEach((opt) => {
                    deleteSelect.add(new Option(opt.text, opt.value));
                });
                if (lastValidCategory && catOptions.some((opt) => opt.value === lastValidCategory)) {
                    deleteSelect.value = lastValidCategory;
                }
                categorySelect.style.display = 'none';
                addBox.style.display = 'none';
                deleteBox.style.display = 'flex';
                return;
            }

            lastValidCategory = val;
            syncSourceFromCategory(val);
        };

        window.confirmAddPubCategory = function () {
            const name = addInput.value.trim();
            if (!name) {
                addInput.focus();
                return;
            }
            const opt = insertCategoryOption(name);

            const custom = readList(CUSTOM_KEY);
            if (!custom.some((item) => item.toLowerCase() === name.toLowerCase())) {
                custom.push(name);
                writeList(CUSTOM_KEY, custom);
            }
            const deleted = readList(DELETED_KEY).filter((item) => item.toLowerCase() !== name.toLowerCase());
            writeList(DELETED_KEY, deleted);

            showSelectMode();
            categorySelect.value = opt.value;
            lastValidCategory = opt.value;
            syncSourceFromCategory(opt.value);
            refreshDeleteTrigger();
        };

        window.confirmDeletePubCategory = function () {
            const target = deleteSelect.value;
            if (!target) {
                cancelPubCategoryAction();
                return;
            }

            const optionToRemove = Array.from(categorySelect.options).find(
                (opt) => opt.dataset.catOption === '1' && opt.value === target
            );
            if (optionToRemove) {
                optionToRemove.remove();
            }

            const custom = readList(CUSTOM_KEY).filter((item) => item.toLowerCase() !== target.toLowerCase());
            writeList(CUSTOM_KEY, custom);

            const deleted = readList(DELETED_KEY);
            if (!deleted.some((item) => item.toLowerCase() === target.toLowerCase())) {
                deleted.push(target);
                writeList(DELETED_KEY, deleted);
            }

            if (lastValidCategory === target) {
                lastValidCategory = '';
            }

            showSelectMode();
            categorySelect.value = lastValidCategory;
            refreshDeleteTrigger();
            updateExternalModeUI();
        };

        window.cancelPubCategoryAction = function () {
            showSelectMode();
            categorySelect.value = lastValidCategory;
        };

        // Ensure external publication submits valid content even if editor is left empty
        const form = sourceSelect.closest('form');
        if (form) {
            form.addEventListener('submit', function () {
                const editor = document.getElementById('wysiwyg-editor');
                const hidden = document.getElementById('hidden-content');
                if (editor && hidden) {
                    hidden.value = editor.innerHTML;
                }
                if (sourceSelect.value === 'external' && hidden && externalLinkInput) {
                    const url = externalLinkInput.value.trim();
                    const plainText = (editor ? editor.textContent : hidden.value).trim();
                    if (url) {
                        const safeUrl = url.replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                        if (!plainText) {
                            hidden.value = '<p><a href="' + safeUrl + '" target="_blank" rel="noopener noreferrer">' + safeUrl + '</a></p>';
                        } else if (!hidden.value.includes(url)) {
                            hidden.value += '<p><a href="' + safeUrl + '" target="_blank" rel="noopener noreferrer">' + safeUrl + '</a></p>';
                        }
                    }
                }
            });
        }

        // Initialize persisted custom/deleted categories on load
        const initialDeleted = readList(DELETED_KEY).map((item) => item.toLowerCase());
        const currentValue = categorySelect.value;

        Array.from(categorySelect.options).forEach((opt) => {
            if (opt.dataset.catOption === '1' && initialDeleted.includes(opt.value.toLowerCase()) && opt.value !== currentValue) {
                opt.remove();
            }
        });

        readList(CUSTOM_KEY).forEach((name) => {
            if (!initialDeleted.includes(name.toLowerCase())) {
                insertCategoryOption(name);
            }
        });

        refreshDeleteTrigger();
        syncSourceFromCategory(categorySelect.value);

        // Prefill from static external item if clicked Edit in admin list
        try {
            const rawPrefill = sessionStorage.getItem('pub_prefill_external');
            if (rawPrefill) {
                sessionStorage.removeItem('pub_prefill_external');
                const item = JSON.parse(rawPrefill);
                const titleInput = document.querySelector('input[name="title"]');
                const dateInput = document.getElementById('pub-published-at');
                const editor = document.getElementById('wysiwyg-editor');
                const hidden = document.getElementById('hidden-content');

                if (titleInput && item.title) titleInput.value = item.title;
                if (dateInput && item.date_raw) dateInput.value = item.date_raw;
                sourceSelect.value = 'external';
                handlePubSourceChange('external');
                if (externalLinkInput && item.url) externalLinkInput.value = item.url;
                if (editor && item.summary) {
                    editor.innerHTML = '<p>' + item.summary + '</p>';
                    if (hidden) hidden.value = editor.innerHTML;
                }

                if (form && item.key) {
                    form.addEventListener('submit', function () {
                        const hiddenExt = readList('pub_hidden_static_external_v1');
                        if (!hiddenExt.includes(item.key)) {
                            hiddenExt.push(item.key);
                            writeList('pub_hidden_static_external_v1', hiddenExt);
                        }
                    });
                }
            }
        } catch (e) {}
    })();
</script>
@endpush
