<!-- 2 Kolom: Genre (Searchable) & Kondisi Fisik -->
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <!-- Genre Buku (Searchable Dropdown + In-Place Add/Delete, HTML & CSS sederhana) -->
    <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Genre Buku <span class="text-rose-500">*</span></label>
        @php
            $genreOptions = collect($genres)->filter()->unique()->values()->toArray();
            if ($selectedGenre && !in_array($selectedGenre, ['__custom__', '__delete__']) && !in_array($selectedGenre, $genreOptions)) {
                $genreOptions[] = $selectedGenre;
            }
        @endphp

        <div class="lib-search-dd-full" id="genre-dropdown-container">
            <input type="hidden" id="genre-value-input" name="genre_name" value="{{ $selectedGenre }}" required>

            <button
                type="button"
                id="genre-dropdown-btn"
                onclick="toggleGenreDropdown()"
                class="lib-simple-input lib-dd-trigger"
            >
                <span id="genre-selected-label" style="{{ $selectedGenre ? '' : 'color: #94a3b8;' }}">
                    {{ $selectedGenre ?: 'Pilih genre buku...' }}
                </span>
                <span style="font-size: 11px; color: #64748b;">&#9662;</span>
            </button>

            <div id="genre-dropdown-panel" class="lib-dd-panel" style="display: none;">
                <input
                    type="text"
                    id="genre-search-input"
                    placeholder="Cari genre..."
                    oninput="filterGenreOptions(this.value)"
                    class="lib-dd-search"
                >

                <div id="genre-options-list" class="lib-dd-list">
                    @foreach ($genreOptions as $g)
                        <div
                            onclick="selectGenreOption('{{ addslashes($g) }}')"
                            class="genre-option lib-dd-item {{ $selectedGenre === $g ? 'is-selected' : '' }}"
                            data-name="{{ strtolower($g) }}"
                            data-value="{{ $g }}"
                        >
                            <span>{{ $g }}</span>
                            @if($selectedGenre === $g)<span>&#10003;</span>@endif
                        </div>
                    @endforeach
                    <div id="genre-no-results" class="lib-dd-empty" style="display: none;">
                        Genre tidak ditemukan
                    </div>
                </div>

                <div class="lib-dd-actions">
                    <button type="button" onclick="openGenreCustomMode()" class="lib-dd-action-btn">+ Tambah genre</button>
                    <button type="button" id="genre-open-delete-btn" onclick="openGenreDeleteMode()" class="lib-dd-action-btn" style="{{ count($genreOptions) ? '' : 'display: none;' }}">- Hapus genre</button>
                </div>
            </div>
        </div>

        <div id="genre-custom-wrapper" class="hidden lib-inline-box">
            <input
                type="text"
                id="genre-custom-input"
                maxlength="50"
                disabled
                placeholder="Ketik genre buku baru..."
                class="lib-simple-input"
            >
            <button type="button" onclick="resetGenreDropdown()" title="Batal" class="lib-simple-btn">&times;</button>
        </div>

        <div id="genre-delete-wrapper" class="hidden lib-inline-box">
            <select id="genre-delete-select" class="admin-simple-select" style="width: 100%;"></select>
            <button type="button" id="genre-delete-btn" onclick="confirmDeleteGenre()" class="lib-simple-btn">Hapus</button>
            <button type="button" onclick="resetGenreDropdown()" title="Batal" class="lib-simple-btn">&times;</button>
        </div>

        <p id="genre-feedback" class="hidden text-[11px] mt-1"></p>
    </div>

    <!-- Kondisi Fisik Buku (Native Select + In-Place Add/Delete) -->
    <div>
        <label for="condition-select" class="block text-xs font-semibold text-slate-700 mb-1.5">Kondisi Fisik Buku <span class="text-rose-500">*</span></label>
        @php
            $conditionOptions = $conditions ?? \App\Models\Book::CONDITIONS;
            if ($selectedCondition && !in_array($selectedCondition, ['__custom__', '__delete__']) && !in_array($selectedCondition, $conditionOptions)) {
                $conditionOptions[] = $selectedCondition;
            }
        @endphp
        <select
            name="condition"
            id="condition-select"
            required
            onchange="handleEditableSelect('condition', this.value)"
            class="admin-simple-select"
            style="width: 100%;"
        >
            <option value="" disabled @selected(!$selectedCondition)>Pilih kondisi fisik...</option>
            @foreach ($conditionOptions as $cond)
                <option value="{{ $cond }}" data-option-item="1" @selected($selectedCondition === $cond)>{{ $cond }}</option>
            @endforeach
            <option value="__custom__">+ Tambah kondisi</option>
            <option value="__delete__">- Hapus kondisi</option>
        </select>

        <div id="condition-custom-wrapper" class="hidden lib-inline-box">
            <input
                type="text"
                id="condition-custom-input"
                maxlength="50"
                disabled
                placeholder="Ketik kondisi fisik buku..."
                class="lib-simple-input"
            >
            <button type="button" onclick="resetEditableSelect('condition')" title="Batal" class="lib-simple-btn">&times;</button>
        </div>

        <div id="condition-delete-wrapper" class="hidden lib-inline-box">
            <select id="condition-delete-select" class="admin-simple-select" style="width: 100%;"></select>
            <button type="button" id="condition-delete-btn" onclick="confirmDeleteOption('condition')" class="lib-simple-btn">Hapus</button>
            <button type="button" onclick="resetEditableSelect('condition')" title="Batal" class="lib-simple-btn">&times;</button>
        </div>

        <p id="condition-feedback" class="hidden text-[11px] mt-1"></p>
    </div>
</div>

<style>
    .lib-search-dd-full { position: relative; width: 100%; }
    .lib-dd-trigger { display: flex; align-items: center; justify-content: space-between; cursor: pointer; text-align: left; }
    .lib-dd-panel { position: absolute; left: 0; right: 0; top: 100%; margin-top: 2px; background: #fff; border: 1px solid #cbd5e1; border-radius: 4px; padding: 4px; z-index: 40; }
    .lib-dd-search { width: 100%; padding: 6px 8px; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 12px; color: #1e293b; margin-bottom: 4px; }
    .lib-dd-search:focus { outline: none; border-color: #64748b; }
    .lib-dd-list { max-height: 150px; overflow-y: auto; }
    .lib-dd-item { display: flex; align-items: center; justify-content: space-between; padding: 5px 8px; font-size: 12px; color: #1e293b; cursor: pointer; }
    .lib-dd-item:hover { background: #f1f5f9; }
    .lib-dd-item.is-selected { font-weight: 600; }
    .lib-dd-empty { padding: 8px; text-align: center; font-size: 11px; color: #94a3b8; }
    .lib-dd-actions { border-top: 1px solid #e2e8f0; margin-top: 4px; padding-top: 4px; }
    .lib-dd-action-btn { display: block; width: 100%; text-align: left; padding: 5px 8px; font-size: 12px; color: #1e293b; background: transparent; border: 0; cursor: pointer; }
    .lib-dd-action-btn:hover { background: #f1f5f9; }
    .lib-inline-box {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .lib-inline-box.hidden {
        display: none;
    }
    .lib-simple-input {
        width: 100%;
        padding: 8px 10px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        background-color: #ffffff;
        color: #1e293b;
        font-size: 13px;
    }
    .lib-simple-input:focus {
        outline: none;
        border-color: #64748b;
    }
    .lib-simple-btn {
        padding: 8px 10px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        background-color: #f8fafc;
        color: #334155;
        font-size: 12px;
        cursor: pointer;
        white-space: nowrap;
    }
    .lib-simple-btn:hover {
        background-color: #f1f5f9;
    }
</style>
