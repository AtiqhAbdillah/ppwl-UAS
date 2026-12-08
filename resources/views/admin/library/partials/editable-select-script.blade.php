<script>
    const HIDDEN_CONDITIONS_KEY = 'lib_hidden_conditions_v1';

    const editableSelectConfigs = {
        condition: {
            fieldName: 'condition',
            deleteUrl: '{{ route('admin.library.conditions.destroy') }}',
            label: 'kondisi',
        },
    };

    // --- Searchable Genre Dropdown ---
    function toggleGenreDropdown() {
        const panel = document.getElementById('genre-dropdown-panel');
        const search = document.getElementById('genre-search-input');
        if (!panel) return;
        const isOpen = panel.style.display !== 'none';
        panel.style.display = isOpen ? 'none' : 'block';
        if (!isOpen && search) {
            search.value = '';
            filterGenreOptions('');
            search.focus();
        }
    }

    function filterGenreOptions(query) {
        const q = (query || '').toLowerCase().trim();
        const options = document.querySelectorAll('#genre-options-list .genre-option');
        let visibleCount = 0;

        options.forEach(opt => {
            const name = opt.getAttribute('data-name') || '';
            if (!q || name.includes(q)) {
                opt.style.display = 'flex';
                visibleCount++;
            } else {
                opt.style.display = 'none';
            }
        });

        const noRes = document.getElementById('genre-no-results');
        if (noRes) {
            noRes.style.display = visibleCount > 0 ? 'none' : 'block';
        }
    }

    function selectGenreOption(value) {
        const hiddenInput = document.getElementById('genre-value-input');
        const label = document.getElementById('genre-selected-label');
        const panel = document.getElementById('genre-dropdown-panel');

        if (hiddenInput) hiddenInput.value = value;
        if (label) {
            label.textContent = value;
            label.style.color = '#1e293b';
        }

        document.querySelectorAll('#genre-options-list .genre-option').forEach(opt => {
            const isMatch = opt.getAttribute('data-value') === value;
            opt.classList.toggle('is-selected', isMatch);
            const spans = opt.querySelectorAll('span');
            if (spans.length > 1) spans[1].remove();
            if (isMatch) {
                opt.insertAdjacentHTML('beforeend', '<span>&#10003;</span>');
            }
        });

        if (panel) panel.style.display = 'none';
    }

    function openGenreCustomMode() {
        const container = document.getElementById('genre-dropdown-container');
        const panel = document.getElementById('genre-dropdown-panel');
        const hiddenInput = document.getElementById('genre-value-input');
        const customWrapper = document.getElementById('genre-custom-wrapper');
        const customInput = document.getElementById('genre-custom-input');
        const deleteWrapper = document.getElementById('genre-delete-wrapper');
        const feedback = document.getElementById('genre-feedback');

        if (feedback) feedback.classList.add('hidden');
        if (panel) panel.style.display = 'none';
        if (container) container.style.display = 'none';
        if (deleteWrapper) deleteWrapper.classList.add('hidden');

        if (hiddenInput) {
            hiddenInput.disabled = true;
            hiddenInput.removeAttribute('name');
        }

        customWrapper.classList.remove('hidden');
        customInput.name = 'genre_name';
        customInput.disabled = false;
        customInput.required = true;
        customInput.focus();
    }

    function openGenreDeleteMode() {
        const container = document.getElementById('genre-dropdown-container');
        const panel = document.getElementById('genre-dropdown-panel');
        const customWrapper = document.getElementById('genre-custom-wrapper');
        const deleteWrapper = document.getElementById('genre-delete-wrapper');
        const deleteSelect = document.getElementById('genre-delete-select');
        const deleteBtn = document.getElementById('genre-delete-btn');
        const feedback = document.getElementById('genre-feedback');

        if (feedback) feedback.classList.add('hidden');
        if (panel) panel.style.display = 'none';

        const options = Array.from(document.querySelectorAll('#genre-options-list .genre-option'));
        deleteSelect.innerHTML = '';
        if (options.length === 0) {
            deleteSelect.add(new Option('Tidak ada genre yang dapat dihapus', ''));
            deleteSelect.disabled = true;
            deleteBtn.disabled = true;
        } else {
            options.forEach(opt => {
                const val = opt.getAttribute('data-value');
                deleteSelect.add(new Option(val, val));
            });
            deleteSelect.disabled = false;
            deleteBtn.disabled = false;
        }

        if (container) container.style.display = 'none';
        if (customWrapper) customWrapper.classList.add('hidden');
        if (deleteWrapper) deleteWrapper.classList.remove('hidden');
    }

    function resetGenreDropdown() {
        const container = document.getElementById('genre-dropdown-container');
        const hiddenInput = document.getElementById('genre-value-input');
        const customWrapper = document.getElementById('genre-custom-wrapper');
        const customInput = document.getElementById('genre-custom-input');
        const deleteWrapper = document.getElementById('genre-delete-wrapper');

        if (customWrapper) customWrapper.classList.add('hidden');
        if (customInput) {
            customInput.removeAttribute('name');
            customInput.disabled = true;
            customInput.required = false;
            customInput.value = '';
        }
        if (deleteWrapper) deleteWrapper.classList.add('hidden');
        if (container) container.style.display = '';
        if (hiddenInput) {
            hiddenInput.name = 'genre_name';
            hiddenInput.disabled = false;
        }
    }

    async function confirmDeleteGenre() {
        const deleteSelect = document.getElementById('genre-delete-select');
        const deleteBtn = document.getElementById('genre-delete-btn');
        const feedback = document.getElementById('genre-feedback');
        const hiddenInput = document.getElementById('genre-value-input');
        const label = document.getElementById('genre-selected-label');
        const openDeleteBtn = document.getElementById('genre-open-delete-btn');
        const targetValue = deleteSelect.value;

        if (!targetValue) return;

        deleteBtn.disabled = true;
        try {
            const response = await fetch('{{ route('admin.library.genres.destroy') }}', {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify({ name: targetValue }),
            });
            const data = await response.json();

            if (!response.ok) {
                feedback.textContent = data.message || 'Gagal menghapus genre.';
                feedback.className = 'text-[11px] mt-1 text-rose-600';
                feedback.classList.remove('hidden');
                return;
            }

            document.querySelectorAll('#genre-options-list .genre-option').forEach(opt => {
                if (opt.getAttribute('data-value') === targetValue) opt.remove();
            });

            const remaining = document.querySelectorAll('#genre-options-list .genre-option');
            if (hiddenInput && hiddenInput.value === targetValue) {
                if (remaining.length > 0) {
                    selectGenreOption(remaining[0].getAttribute('data-value'));
                } else {
                    hiddenInput.value = '';
                    if (label) {
                        label.textContent = 'Pilih genre buku...';
                        label.style.color = '#94a3b8';
                    }
                }
            }
            if (openDeleteBtn && remaining.length === 0) {
                openDeleteBtn.style.display = 'none';
            }

            resetGenreDropdown();
            feedback.textContent = data.message || 'Genre berhasil dihapus.';
            feedback.className = 'text-[11px] mt-1 text-emerald-600';
            feedback.classList.remove('hidden');
        } catch (err) {
            feedback.textContent = 'Terjadi kesalahan saat menghapus genre.';
            feedback.className = 'text-[11px] mt-1 text-rose-600';
            feedback.classList.remove('hidden');
        } finally {
            deleteBtn.disabled = false;
        }
    }

    document.addEventListener('click', function (e) {
        const container = document.getElementById('genre-dropdown-container');
        const panel = document.getElementById('genre-dropdown-panel');
        if (container && panel && !container.contains(e.target)) {
            panel.style.display = 'none';
        }
    });

    // --- Condition Select (Native + In-Place Add/Delete) ---
    function readHiddenConditions() {
        try {
            const raw = localStorage.getItem(HIDDEN_CONDITIONS_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function writeHiddenConditions(items) {
        try {
            localStorage.setItem(HIDDEN_CONDITIONS_KEY, JSON.stringify(items));
        } catch (e) {}
    }

    function refreshEditableDeleteTrigger(key) {
        const select = document.getElementById(`${key}-select`);
        if (!select) return;
        const itemCount = Array.from(select.options).filter(opt => opt.dataset.optionItem === '1').length;
        const deleteOpt = select.querySelector('option[value="__delete__"]');
        if (deleteOpt) {
            deleteOpt.hidden = itemCount === 0;
        }
    }

    function handleEditableSelect(key, value) {
        const select = document.getElementById(`${key}-select`);
        const customWrapper = document.getElementById(`${key}-custom-wrapper`);
        const customInput = document.getElementById(`${key}-custom-input`);
        const deleteWrapper = document.getElementById(`${key}-delete-wrapper`);
        const deleteSelect = document.getElementById(`${key}-delete-select`);
        const deleteBtn = document.getElementById(`${key}-delete-btn`);
        const feedback = document.getElementById(`${key}-feedback`);
        const cfg = editableSelectConfigs[key];
        if (!select || !cfg) return;

        if (feedback) {
            feedback.classList.add('hidden');
            feedback.textContent = '';
        }

        if (value === '__custom__') {
            select.classList.add('hidden');
            select.disabled = true;
            select.removeAttribute('name');

            deleteWrapper.classList.add('hidden');
            customWrapper.classList.remove('hidden');
            customInput.name = cfg.fieldName;
            customInput.disabled = false;
            customInput.required = true;
            customInput.focus();
            return;
        }

        if (value === '__delete__') {
            const deletable = Array.from(select.options).filter(
                opt => opt.dataset.optionItem === '1' && opt.value
            );

            deleteSelect.innerHTML = '';
            if (deletable.length === 0) {
                deleteSelect.add(new Option(`Tidak ada ${cfg.label} yang dapat dihapus`, ''));
                deleteSelect.disabled = true;
                deleteBtn.disabled = true;
            } else {
                deletable.forEach(opt => deleteSelect.add(new Option(opt.text, opt.value)));
                deleteSelect.disabled = false;
                deleteBtn.disabled = false;
            }

            select.classList.add('hidden');
            customWrapper.classList.add('hidden');
            deleteWrapper.classList.remove('hidden');
        }
    }

    function resetEditableSelect(key) {
        const select = document.getElementById(`${key}-select`);
        const customWrapper = document.getElementById(`${key}-custom-wrapper`);
        const customInput = document.getElementById(`${key}-custom-input`);
        const deleteWrapper = document.getElementById(`${key}-delete-wrapper`);
        const cfg = editableSelectConfigs[key];
        if (!select || !cfg) return;

        customWrapper.classList.add('hidden');
        customInput.removeAttribute('name');
        customInput.disabled = true;
        customInput.required = false;
        customInput.value = '';

        deleteWrapper.classList.add('hidden');

        select.name = cfg.fieldName;
        select.disabled = false;
        select.classList.remove('hidden');
        if (select.options.length > 0) {
            const firstItem = Array.from(select.options).find(opt => opt.dataset.optionItem === '1');
            select.value = firstItem ? firstItem.value : '';
        }
        refreshEditableDeleteTrigger(key);
    }

    async function confirmDeleteOption(key) {
        const select = document.getElementById(`${key}-select`);
        const deleteSelect = document.getElementById(`${key}-delete-select`);
        const deleteBtn = document.getElementById(`${key}-delete-btn`);
        const feedback = document.getElementById(`${key}-feedback`);
        const cfg = editableSelectConfigs[key];
        const targetValue = deleteSelect ? deleteSelect.value : '';

        if (!targetValue || !cfg) return;

        deleteBtn.disabled = true;
        try {
            const response = await fetch(cfg.deleteUrl, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify({ name: targetValue }),
            });

            let data = {};
            try { data = await response.json(); } catch (e) {}

            if (response.ok) {
                Array.from(select.options).forEach(opt => {
                    if (opt.value === targetValue) opt.remove();
                });
                resetEditableSelect(key);
                if (feedback) {
                    feedback.textContent = data.message || `${cfg.label} berhasil dihapus.`;
                    feedback.className = 'text-[11px] mt-1 text-emerald-600';
                    feedback.classList.remove('hidden');
                }
                return;
            }

            if (key === 'condition') {
                const hidden = readHiddenConditions();
                if (!hidden.some(item => item.toLowerCase() === targetValue.toLowerCase())) {
                    hidden.push(targetValue);
                    writeHiddenConditions(hidden);
                }
                Array.from(select.options).forEach(opt => {
                    if (opt.value === targetValue) opt.remove();
                });
                resetEditableSelect(key);
                if (feedback) {
                    feedback.textContent = 'Kondisi fisik berhasil dihapus dari daftar pilihan.';
                    feedback.className = 'text-[11px] mt-1 text-emerald-600';
                    feedback.classList.remove('hidden');
                }
                return;
            }

            if (feedback) {
                feedback.textContent = data.message || `Gagal menghapus ${cfg.label}.`;
                feedback.className = 'text-[11px] mt-1 text-rose-600';
                feedback.classList.remove('hidden');
            }
        } catch (err) {
            if (feedback) {
                feedback.textContent = `Terjadi kesalahan saat menghapus ${cfg.label}.`;
                feedback.className = 'text-[11px] mt-1 text-rose-600';
                feedback.classList.remove('hidden');
            }
        } finally {
            deleteBtn.disabled = false;
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const condSelect = document.getElementById('condition-select');
        if (condSelect) {
            const hiddenConds = readHiddenConditions().map(item => item.toLowerCase());
            const activeCond = condSelect.value;
            Array.from(condSelect.options).forEach(opt => {
                if (opt.dataset.optionItem === '1' && hiddenConds.includes(opt.value.toLowerCase()) && opt.value !== activeCond) {
                    opt.remove();
                }
            });
        }
        refreshEditableDeleteTrigger('condition');
    });
</script>
