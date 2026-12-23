{{-- Panel pembayaran kasir reusable: buat transaksi ($mode='create', total dinamis)
     & pelunasan detail ($mode='pay', $due = sisa tagihan).
     QRIS/EDC diproses mesin bank (mis. bantuan Bank Jateng); sistem hanya mencatat. --}}
@php
    $mode = $mode ?? 'create';
    $due = (float) ($due ?? 0);
    $method = old('payment_method', 'tunai');
    if ($method === 'kartu') $method = 'edc';
    if (!array_key_exists($method, \App\Models\Payment::METHODS)) $method = 'tunai';
    $tabs = ['tunai'=>['Tunai','ti-cash'],'qris'=>['QRIS','ti-qrcode'],
             'edc'=>['EDC Bank','ti-credit-card'],'transfer'=>['Transfer','ti-building-bank']];
    $quickCash = [50000=>'50rb',100000=>'100rb',150000=>'150rb',200000=>'200rb',
                  300000=>'300rb',500000=>'500rb',1000000=>'1jt'];
    $amountDefault = $mode === 'pay' ? (int) $due : '';
@endphp
<div class="cashier-pay" data-cashier data-mode="{{ $mode }}" data-due="{{ $due }}">
    <div class="pay-total-box">
        <div class="pay-total-label">{{ $mode === 'pay' ? 'Sisa Tagihan' : 'Total Pembayaran' }}</div>
        <div class="pay-total-value money" data-pay-due>{{ rupiah($due) }}</div>
        @if($mode === 'create')
        <div class="pay-total-hint">Kosongkan uang diterima / nominal bila belum bayar. Isi sebagian untuk DP.</div>
        @endif
    </div>

    <div class="form-label mt-3 mb-2">Metode Pembayaran</div>
    <div class="pay-tabs" role="tablist" aria-label="Metode pembayaran">
        @foreach($tabs as $key => [$label, $icon])
        <button type="button" role="tab" data-pay-tab="{{ $key }}"
                aria-selected="{{ $method === $key ? 'true' : 'false' }}"
                class="pay-tab {{ $method === $key ? 'active' : '' }}">
            <i class="ti {{ $icon }}"></i><span>{{ $label }}</span>
        </button>
        @endforeach
    </div>
    <input type="hidden" name="payment_method" value="{{ $method }}" data-pay-method>

    {{-- TUNAI --}}
    <div data-pay-section="tunai" class="{{ $method === 'tunai' ? '' : 'd-none' }}">
        <div class="mb-3">
            <label class="form-label" for="cash_received">Uang Diterima dari Pelanggan (Rp)</label>
            <input type="number" min="0" step="any" inputmode="numeric" name="cash_received" id="cash_received"
                   value="{{ old('cash_received') }}" class="form-control form-control-lg" placeholder="0" data-pay-cash>
            @error('cash_received')<div class="text-red small mt-1">{{ $message }}</div>@enderror
            <div class="form-hint" data-pay-cash-info>Tekan <strong>Uang Pas</strong> atau nominal cepat, atau ketik uang yang diterima. Uang kurang dari {{ $mode === 'pay' ? 'sisa' : 'total' }} tercatat sebagai DP.</div>
        </div>
        <div class="pay-quick">
            <button type="button" class="btn btn-success" data-pay-quick="pas">Uang Pas</button>
            @foreach($quickCash as $nominal => $label)
            <button type="button" class="btn btn-outline-secondary" data-pay-quick="{{ $nominal }}">{{ $label }}</button>
            @endforeach
        </div>
        <div class="pay-change-box">
            <div class="pay-change-label">Kembalian</div>
            <div class="pay-change-value money" data-pay-change>Rp0</div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="cash_notes">Catatan Tunai (opsional)</label>
            <input name="cash_notes" id="cash_notes" value="{{ old('cash_notes') }}" class="form-control"
                   placeholder="Mis. DP tunai, pelunasan saat ambil">
            @error('cash_notes')<div class="text-red small mt-1">{{ $message }}</div>@enderror
        </div>
    </div>

    {{-- QRIS --}}
    <div data-pay-section="qris" class="{{ $method === 'qris' ? '' : 'd-none' }}">
        <div class="alert alert-info pay-hint"><i class="ti ti-qrcode me-2"></i>Pembayaran diproses <strong>mesin QRIS bank</strong>, sistem hanya mencatat. Pilih penyedia QRIS, lalu masukkan nomor transaksi jika ada.</div>
        @php $qrisProvider = old('qris_provider', 'Bank Jateng'); @endphp
        <div class="mb-3">
            <label class="form-label" for="qris_provider">Penyedia QRIS</label>
            <select name="qris_provider" id="qris_provider" class="form-select" data-pay-provider="qris">
                @foreach(\App\Models\Payment::QRIS_PROVIDERS as $provider)
                <option value="{{ $provider }}" @selected($qrisProvider === $provider)>{{ $provider }}</option>
                @endforeach
            </select>
            @error('qris_provider')<div class="text-red small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="qris_notes">Catatan Pembayaran</label>
            <input name="qris_notes" id="qris_notes" class="form-control" data-pay-note="qris"
                   value="{{ old('qris_notes', 'QRIS '.$qrisProvider) }}" data-auto="QRIS {{ $qrisProvider }}">
            <div class="form-hint">Otomatis mengikuti penyedia; boleh diedit manual dan tidak akan ditimpa.</div>
            @error('qris_notes')<div class="text-red small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="qris_reference">Nomor Transaksi / Referensi QRIS (jika ada)</label>
            <input name="qris_reference" id="qris_reference" value="{{ old('qris_reference') }}" class="form-control"
                   placeholder="Mis. QRIS-JTG-20261223-001 (opsional)">
            @error('qris_reference')<div class="text-red small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="qris_amount">Nominal Dibayar (Rp)</label>
            <input type="number" min="0" step="any" inputmode="numeric" name="qris_amount" id="qris_amount"
                   value="{{ old('qris_amount', $amountDefault) }}" class="form-control form-control-lg"
                   data-pay-amount="qris" @if(old('qris_amount') !== null) data-touched="1" @endif>
            <div class="form-hint">Otomatis sebesar {{ $mode === 'pay' ? 'sisa' : 'total' }}. Kurangi bila pelanggan DP / bayar sebagian.</div>
            @error('qris_amount')<div class="text-red small mt-1">{{ $message }}</div>@enderror
        </div>
    </div>

    {{-- EDC BANK --}}
    <div data-pay-section="edc" class="{{ $method === 'edc' ? '' : 'd-none' }}">
        <div class="alert alert-info pay-hint"><i class="ti ti-credit-card me-2"></i>Pembayaran diproses <strong>mesin EDC bank</strong>, sistem hanya mencatat. Pilih bank mesin EDC, lalu masukkan nomor transaksi/approval jika ada.</div>
        @php $edcProvider = old('edc_provider', 'Bank Jateng'); @endphp
        <div class="mb-3">
            <label class="form-label" for="edc_provider">Bank Mesin EDC</label>
            <select name="edc_provider" id="edc_provider" class="form-select" data-pay-provider="edc">
                @foreach(\App\Models\Payment::BANK_PROVIDERS as $provider)
                <option value="{{ $provider }}" @selected($edcProvider === $provider)>{{ $provider }}</option>
                @endforeach
            </select>
            @error('edc_provider')<div class="text-red small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="edc_notes">Catatan Pembayaran</label>
            <input name="edc_notes" id="edc_notes" class="form-control" data-pay-note="edc"
                   value="{{ old('edc_notes', 'EDC '.$edcProvider) }}" data-auto="EDC {{ $edcProvider }}">
            <div class="form-hint">Otomatis mengikuti bank; boleh diedit manual dan tidak akan ditimpa.</div>
            @error('edc_notes')<div class="text-red small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="edc_reference">Nomor Transaksi / Approval Code / Trace Number (jika ada)</label>
            <input name="edc_reference" id="edc_reference" value="{{ old('edc_reference') }}" class="form-control"
                   placeholder="Mis. APPR-482910 (opsional, dari struk EDC)">
            @error('edc_reference')<div class="text-red small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="row g-3">
            <div class="col-6 mb-3">
                <label class="form-label" for="edc_card_type">Jenis Kartu</label>
                <select name="edc_card_type" id="edc_card_type" class="form-select">
                    @foreach(\App\Models\Payment::CARD_TYPES as $key => $label)
                    <option value="{{ $key }}" @selected(old('edc_card_type', 'debit') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('edc_card_type')<div class="text-red small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-6 mb-3">
                <label class="form-label" for="edc_card_last4">4 Digit Terakhir Kartu (opsional)</label>
                <input name="edc_card_last4" id="edc_card_last4" value="{{ old('edc_card_last4') }}" class="form-control"
                       inputmode="numeric" maxlength="4" pattern="[0-9]{4}" placeholder="Mis. 4321">
                @error('edc_card_last4')<div class="text-red small mt-1">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="edc_amount">Nominal Dibayar (Rp)</label>
            <input type="number" min="0" step="any" inputmode="numeric" name="edc_amount" id="edc_amount"
                   value="{{ old('edc_amount', $amountDefault) }}" class="form-control form-control-lg"
                   data-pay-amount="edc" @if(old('edc_amount') !== null) data-touched="1" @endif>
            <div class="form-hint">Otomatis sebesar {{ $mode === 'pay' ? 'sisa' : 'total' }}. Kurangi bila pelanggan DP / bayar sebagian.</div>
            @error('edc_amount')<div class="text-red small mt-1">{{ $message }}</div>@enderror
        </div>
    </div>

    {{-- TRANSFER --}}
    <div data-pay-section="transfer" class="{{ $method === 'transfer' ? '' : 'd-none' }}">
        <div class="alert alert-info pay-hint"><i class="ti ti-building-bank me-2"></i>Transfer diproses bank, sistem hanya mencatat bank tujuan dan nomor referensi jika ada.</div>
        @php $transferProvider = old('transfer_provider', 'Bank Jateng'); @endphp
        <div class="mb-3">
            <label class="form-label" for="transfer_provider">Bank Tujuan Transfer</label>
            <select name="transfer_provider" id="transfer_provider" class="form-select" data-pay-provider="transfer">
                @foreach(\App\Models\Payment::BANK_PROVIDERS as $provider)
                <option value="{{ $provider }}" @selected($transferProvider === $provider)>{{ $provider }}</option>
                @endforeach
            </select>
            @error('transfer_provider')<div class="text-red small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="transfer_notes">Catatan Pembayaran</label>
            <input name="transfer_notes" id="transfer_notes" class="form-control" data-pay-note="transfer"
                   value="{{ old('transfer_notes', 'Transfer '.$transferProvider) }}" data-auto="Transfer {{ $transferProvider }}">
            <div class="form-hint">Otomatis mengikuti bank; boleh diedit manual dan tidak akan ditimpa.</div>
            @error('transfer_notes')<div class="text-red small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="transfer_reference">Nomor Referensi Transfer (jika ada)</label>
            <input name="transfer_reference" id="transfer_reference" value="{{ old('transfer_reference') }}" class="form-control"
                   placeholder="Opsional">
            @error('transfer_reference')<div class="text-red small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="transfer_amount">Nominal Dibayar (Rp)</label>
            <input type="number" min="0" step="any" inputmode="numeric" name="transfer_amount" id="transfer_amount"
                   value="{{ old('transfer_amount', $amountDefault) }}" class="form-control form-control-lg"
                   data-pay-amount="transfer" @if(old('transfer_amount') !== null) data-touched="1" @endif>
            <div class="form-hint">Otomatis sebesar {{ $mode === 'pay' ? 'sisa' : 'total' }}. Kurangi bila pelanggan DP / bayar sebagian.</div>
            @error('transfer_amount')<div class="text-red small mt-1">{{ $message }}</div>@enderror
        </div>
    </div>

    @if($mode === 'pay')
    <div class="mb-3">
        <label class="form-label" for="paid_at">Tanggal Bayar</label>
        <input type="date" name="paid_at" id="paid_at" value="{{ old('paid_at', now()->toDateString()) }}" class="form-control">
        @error('paid_at')<div class="text-red small mt-1">{{ $message }}</div>@enderror
    </div>
    @endif

    <div class="pay-summary" data-pay-summary aria-live="polite"></div>
</div>

@push('scripts')
<script>
(function () {
    var fmt = function (n) { return 'Rp' + Math.round(n || 0).toLocaleString('id-ID'); };
    var labels = {tunai: 'Tunai', qris: 'QRIS', edc: 'EDC Bank', transfer: 'Transfer'};
    var notePrefix = {qris: 'QRIS ', edc: 'EDC ', transfer: 'Transfer '};
    var roots = Array.prototype.slice.call(document.querySelectorAll('[data-cashier]'));
    var createApi = null;

    roots.forEach(function (root) {
        var due = parseFloat(root.dataset.due || 0);
        if (root.dataset.mode === 'create' && typeof window.__simoDue === 'number') due = window.__simoDue;
        var methodInput = root.querySelector('[data-pay-method]');
        var cashInput = root.querySelector('[data-pay-cash]');

        function method() { return methodInput.value || 'tunai'; }
        function entered() {
            if (method() === 'tunai') return Math.max(0, parseFloat(cashInput.value || 0) || 0);
            var el = root.querySelector('[data-pay-amount="' + method() + '"]');
            return Math.max(0, parseFloat(el ? el.value || 0 : 0) || 0);
        }
        function calc() {
            var e = entered();
            var recorded = Math.min(e, due);
            return {due: due, entered: e, recorded: recorded,
                    change: method() === 'tunai' ? Math.max(0, e - due) : 0,
                    remainAfter: Math.max(0, due - recorded)};
        }
        function update() {
            var c = calc();
            root.querySelector('[data-pay-due]').textContent = fmt(due);
            root.querySelector('[data-pay-change]').textContent = fmt(c.change);
            var noteEl = root.querySelector('[data-pay-note="' + method() + '"]');
            var label = method() === 'tunai' ? 'Tunai' : ((noteEl && noteEl.value.trim()) || labels[method()]);
            var html = 'Tercatat: <strong>' + fmt(c.recorded) + '</strong> via <strong></strong>';
            var box = root.querySelector('[data-pay-summary]');
            box.innerHTML = html;
            box.querySelector('strong:last-child').textContent = label;
            if (c.change > 0) box.innerHTML += '<br>Kembalian ke pelanggan: <strong>' + fmt(c.change) + '</strong>';
            if (c.entered > due && method() !== 'tunai') {
                box.innerHTML += '<br><span class="text-red">Nominal melebihi ' +
                    (root.dataset.mode === 'pay' ? 'sisa' : 'total') + ' ' + fmt(due) +
                    ' — kurangi nominalnya, kelebihan bayar non-tunai akan ditolak.</span>';
            }
            box.innerHTML += '<br>Sisa tagihan setelah pembayaran ini: <strong class="' +
                (c.remainAfter > 0 ? 'text-red' : 'text-green') + '">' + fmt(c.remainAfter) + '</strong>' +
                (c.remainAfter <= 0 && due > 0 && c.recorded > 0 ? ' — <strong>LUNAS</strong>'
                    : c.recorded > 0 ? ' (DP / bayar sebagian)' : ' (belum bayar)');
            var info = root.querySelector('[data-pay-cash-info]');
            if (info) {
                info.innerHTML = c.entered <= 0 || method() !== 'tunai'
                    ? 'Tekan <strong>Uang Pas</strong> atau nominal cepat, atau ketik uang yang diterima. Uang kurang dari ' +
                      (root.dataset.mode === 'pay' ? 'sisa' : 'total') + ' tercatat sebagai DP.'
                    : c.entered < due
                        ? 'Uang kurang — tercatat sebagai <strong>DP ' + fmt(c.recorded) + '</strong>, sisa <strong>' + fmt(c.remainAfter) + '</strong>.'
                        : c.change > 0
                            ? 'Uang diterima ' + fmt(c.entered) + ' — kembalikan kembalian <strong>' + fmt(c.change) + '</strong>.'
                            : 'Uang pas — tidak ada kembalian.';
            }
        }
        function changed() { update(); document.dispatchEvent(new CustomEvent('simo:payment-changed')); }
        function setMethod(m) {
            methodInput.value = m;
            root.querySelectorAll('[data-pay-tab]').forEach(function (tab) {
                var active = tab.dataset.payTab === m;
                tab.classList.toggle('active', active);
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            root.querySelectorAll('[data-pay-section]').forEach(function (sec) {
                sec.classList.toggle('d-none', sec.dataset.paySection !== m);
            });
            changed();
        }
        function setDue(value) {
            due = Math.max(0, parseFloat(value) || 0);
            root.querySelectorAll('[data-pay-amount]').forEach(function (el) {
                if (!el.dataset.touched) el.value = due > 0 ? due : '';
            });
            update();
        }

        root.querySelectorAll('[data-pay-tab]').forEach(function (tab) {
            tab.addEventListener('click', function () { setMethod(tab.dataset.payTab); });
        });
        root.querySelectorAll('[data-pay-quick]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                cashInput.value = btn.dataset.payQuick === 'pas' ? due : btn.dataset.payQuick;
                changed();
            });
        });
        cashInput.addEventListener('input', changed);
        root.querySelectorAll('[data-pay-amount]').forEach(function (el) {
            el.addEventListener('input', function () { el.dataset.touched = '1'; changed(); });
        });
        root.querySelectorAll('[data-pay-provider]').forEach(function (sel) {
            sel.addEventListener('change', function () {
                var kind = sel.dataset.payProvider;
                var note = root.querySelector('[data-pay-note="' + kind + '"]');
                if (note) {
                    var auto = notePrefix[kind] + sel.value;
                    // Catatan otomatis mengikuti provider, edit manual tidak ditimpa.
                    if (!note.dataset.manual && (!note.value.trim() || note.value === note.dataset.auto)) {
                        note.value = auto;
                    }
                    note.dataset.auto = auto;
                }
                changed();
            });
        });
        root.querySelectorAll('[data-pay-note]').forEach(function (note) {
            note.addEventListener('input', function () {
                if (note.value.trim() && note.value !== note.dataset.auto) note.dataset.manual = '1';
                else delete note.dataset.manual;
                changed();
            });
        });
        root.querySelectorAll('input, select').forEach(function (el) {
            if (!el.matches('[data-pay-cash],[data-pay-amount],[data-pay-note],[data-pay-provider]')) {
                el.addEventListener('input', update);
            }
        });

        if (root.dataset.mode === 'create') {
            createApi = {setDue: setDue, recorded: function () { return calc().recorded; }};
            setDue(due);
        } else {
            update();
        }
    });

    window.simoCashierSetDue = function (value) { if (createApi) createApi.setDue(value); };
    window.simoCashierRecorded = function () { return createApi ? createApi.recorded() : 0; };
})();
</script>
@endpush
