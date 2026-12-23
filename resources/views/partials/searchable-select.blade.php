{{-- Combobox ketik-cari (searchable select) ringan tanpa library.
     Parameter:
       $name        nama field yang disubmit (hidden input berisi ID)
       $options     array item: [value, label, sub?, search?, disabled?, price?, stock?, unit?]
       $selected    value terpilih awal (mis. old(...))
       $placeholder teks placeholder input pencarian
       $required    wajib dipilih (dicek JS saat submit + validasi server)
       $inputClass  class tambahan untuk hidden input (mis. item-select)
     Ketik untuk menyaring, klik/Enter memilih, ArrowUp/Down navigasi,
     Esc menutup, tombol × mengosongkan pilihan. --}}
@php
    $name = $name ?? 'searchable';
    $options = $options ?? [];
    $selected = $selected ?? null;
    $placeholder = $placeholder ?? 'Ketik untuk mencari…';
    $required = $required ?? false;
    $inputClass = $inputClass ?? '';
    $selectedOption = collect($options)->first(fn ($o) => (string) ($o['value'] ?? '') === (string) $selected && $selected !== null && $selected !== '');
@endphp
<div class="combo" data-combo @if($required) data-combo-required="1" @endif>
    <input type="hidden" name="{{ $name }}" value="{{ $selectedOption['value'] ?? '' }}"
           class="{{ $inputClass }}" data-combo-value
           data-price="{{ $selectedOption['price'] ?? 0 }}"
           data-stock="{{ $selectedOption['stock'] ?? '' }}"
           data-unit="{{ $selectedOption['unit'] ?? '' }}">
    <div class="combo-control">
        <i class="ti ti-search combo-icon"></i>
        <input type="text" class="form-control combo-input @error($name) is-invalid @enderror"
               value="{{ $selectedOption['label'] ?? '' }}" placeholder="{{ $placeholder }}"
               autocomplete="off" role="combobox" aria-expanded="false" aria-autocomplete="list"
               data-combo-input>
        <button type="button" class="combo-clear {{ $selectedOption ? '' : 'd-none' }}"
                data-combo-clear aria-label="Kosongkan pilihan" title="Kosongkan pilihan">&times;</button>
    </div>
    <div class="combo-list d-none" role="listbox" data-combo-list>
        @foreach($options as $option)
        <div class="combo-option {{ !empty($option['disabled']) ? 'combo-option-disabled' : '' }} {{ $selectedOption && (string) $option['value'] === (string) $selectedOption['value'] ? 'combo-option-selected' : '' }}"
             role="option" aria-selected="{{ $selectedOption && (string) $option['value'] === (string) $selectedOption['value'] ? 'true' : 'false' }}"
             data-combo-option
             data-value="{{ $option['value'] }}"
             data-label="{{ $option['label'] }}"
             data-search="{{ mb_strtolower($option['search'] ?? $option['label']) }}"
             data-price="{{ $option['price'] ?? 0 }}"
             data-stock="{{ $option['stock'] ?? '' }}"
             data-unit="{{ $option['unit'] ?? '' }}"
             @if(!empty($option['disabled'])) data-disabled="1" aria-disabled="true" @endif>
            <div class="combo-option-label">{{ $option['label'] }}
                @if(!empty($option['disabled']))<span class="badge bg-red-lt text-red ms-1">Stok habis</span>@endif
            </div>
            @if(!empty($option['sub']))<div class="combo-option-sub">{{ $option['sub'] }}</div>@endif
        </div>
        @endforeach
        <div class="combo-empty d-none" data-combo-empty>Tidak ditemukan. Coba kata kunci lain.</div>
        <div class="combo-more d-none" data-combo-more></div>
    </div>
    @error($name)<div class="text-red small mt-1">{{ $message }}</div>@enderror
</div>

@once
@push('scripts')
<script>
(function () {
    var MAX_VISIBLE = 50;
    document.querySelectorAll('[data-combo]').forEach(function (root) {
        var hidden = root.querySelector('[data-combo-value]');
        var input = root.querySelector('[data-combo-input]');
        var list = root.querySelector('[data-combo-list]');
        var clearBtn = root.querySelector('[data-combo-clear]');
        var emptyEl = root.querySelector('[data-combo-empty]');
        var moreEl = root.querySelector('[data-combo-more]');
        var options = Array.prototype.slice.call(root.querySelectorAll('[data-combo-option]'));
        var activeIndex = -1;

        function selectedLabel() {
            var sel = options.filter(function (o) { return o.dataset.value === hidden.value && hidden.value !== ''; })[0];
            return sel ? sel.dataset.label : '';
        }
        function visibleEnabled() {
            return options.filter(function (o) {
                return !o.classList.contains('d-none') && !o.dataset.disabled;
            });
        }
        function setActive(idx) {
            var vis = visibleEnabled();
            activeIndex = vis.length ? Math.max(0, Math.min(idx, vis.length - 1)) : -1;
            options.forEach(function (o) { o.classList.remove('combo-option-active'); });
            if (activeIndex >= 0) {
                vis[activeIndex].classList.add('combo-option-active');
                if (vis[activeIndex].scrollIntoView) vis[activeIndex].scrollIntoView({block: 'nearest'});
            }
        }
        function filter(query) {
            var tokens = (query || '').toLowerCase().split(/\s+/).filter(Boolean);
            var shown = 0, matched = 0;
            options.forEach(function (o) {
                var hay = o.dataset.search || '';
                var ok = tokens.every(function (t) { return hay.indexOf(t) !== -1; });
                if (ok) {
                    matched++;
                    if (shown < MAX_VISIBLE) { o.classList.remove('d-none'); shown++; }
                    else o.classList.add('d-none');
                } else o.classList.add('d-none');
            });
            emptyEl.classList.toggle('d-none', matched > 0);
            if (matched > MAX_VISIBLE) {
                moreEl.textContent = 'Menampilkan ' + MAX_VISIBLE + ' dari ' + matched +
                    ' hasil — ketik lebih spesifik untuk mempersempit.';
                moreEl.classList.remove('d-none');
            } else moreEl.classList.add('d-none');
            setActive(0);
        }
        function open(showAll) {
            list.classList.remove('d-none');
            input.setAttribute('aria-expanded', 'true');
            filter(showAll ? '' : input.value);
        }
        function close(restore) {
            list.classList.add('d-none');
            input.setAttribute('aria-expanded', 'false');
            if (restore) input.value = selectedLabel();
        }
        function emit() {
            hidden.dispatchEvent(new Event('input', {bubbles: true}));
            hidden.dispatchEvent(new Event('change', {bubbles: true}));
        }
        function select(option) {
            if (!option || option.dataset.disabled) return;
            hidden.value = option.dataset.value;
            hidden.dataset.price = option.dataset.price || 0;
            hidden.dataset.stock = option.dataset.stock || '';
            hidden.dataset.unit = option.dataset.unit || '';
            input.value = option.dataset.label;
            input.classList.remove('is-invalid');
            clearBtn.classList.remove('d-none');
            options.forEach(function (o) {
                var isSel = o === option;
                o.classList.toggle('combo-option-selected', isSel);
                o.setAttribute('aria-selected', isSel ? 'true' : 'false');
            });
            close(false);
            emit();
        }
        function clear(focus) {
            hidden.value = '';
            hidden.dataset.price = 0;
            hidden.dataset.stock = '';
            hidden.dataset.unit = '';
            input.value = '';
            clearBtn.classList.add('d-none');
            options.forEach(function (o) {
                o.classList.remove('combo-option-selected');
                o.setAttribute('aria-selected', 'false');
            });
            emit();
            if (focus) { input.focus(); open(true); }
        }

        input.addEventListener('focus', function () {
            // Sudah ada pilihan & teks = label pilihan: tampilkan semua agar bisa ganti.
            open(hidden.value !== '' && input.value === selectedLabel());
        });
        input.addEventListener('click', function () {
            if (list.classList.contains('d-none')) {
                open(hidden.value !== '' && input.value === selectedLabel());
            }
        });
        input.addEventListener('input', function () {
            // Mengetik mengubah teks: pilihan lama tidak berlaku sampai memilih lagi,
            // agar ID yang disubmit selalu sesuai yang terlihat.
            if (hidden.value !== '' && input.value !== selectedLabel()) {
                hidden.value = '';
                hidden.dataset.price = 0;
                clearBtn.classList.add('d-none');
                emit();
            }
            open(false);
        });
        input.addEventListener('keydown', function (e) {
            var vis = visibleEnabled();
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (list.classList.contains('d-none')) open(hidden.value !== '' && input.value === selectedLabel());
                else setActive(activeIndex + 1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                setActive(activeIndex - 1);
            } else if (e.key === 'Enter') {
                if (!list.classList.contains('d-none') && vis[activeIndex]) {
                    e.preventDefault();
                    select(vis[activeIndex]);
                }
            } else if (e.key === 'Escape') {
                close(true);
            } else if (e.key === 'Tab') {
                close(true);
            }
        });
        options.forEach(function (option) {
            // mousedown (bukan click) agar menang sebelum blur input.
            option.addEventListener('mousedown', function (e) {
                e.preventDefault();
                select(option);
            });
            option.addEventListener('mouseenter', function () {
                var vis = visibleEnabled();
                var idx = vis.indexOf(option);
                if (idx >= 0) setActive(idx);
            });
        });
        clearBtn.addEventListener('mousedown', function (e) { e.preventDefault(); });
        clearBtn.addEventListener('click', function () { clear(true); });
        document.addEventListener('mousedown', function (e) {
            if (!root.contains(e.target)) close(true);
        });

        var form = root.closest('form');
        if (form && root.dataset.comboRequired) {
            form.addEventListener('submit', function (e) {
                if (hidden.value === '') {
                    e.preventDefault();
                    input.classList.add('is-invalid');
                    input.focus();
                    open(false);
                }
            });
        }
    });
})();
</script>
@endpush
@endonce
