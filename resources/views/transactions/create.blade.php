@extends('layouts.app')@section('title','Transaksi Baru')
@section('content')
<div class="page-header"><div class="page-pretitle">Pesanan kacamata baru</div><h2 class="page-title">Buat Transaksi</h2>
<div class="text-secondary mt-1">Pilih pelanggan, frame/lensa, isi resep, lalu pembayaran. Total & sisa dihitung otomatis di server; stok berkurang saat disimpan.</div></div>
<form method="post" action="{{ route('transactions.store') }}" id="trxForm">@csrf
<div class="row row-cards"><div class="col-lg-8">
<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-user me-2"></i>Pelanggan & Jadwal</h3></div><div class="card-body"><div class="row g-3">
<div class="col-md-6"><label class="form-label required">Pelanggan</label>
@include('partials.searchable-select', [
    'name' => 'customer_id', 'required' => true, 'selected' => old('customer_id'),
    'placeholder' => 'Ketik nama / no HP pelanggan…',
    'options' => $customers->map(fn ($c) => [
        'value' => $c->id, 'label' => $c->name,
        'sub' => $c->phone ?: 'Tanpa no HP',
        'search' => $c->name.' '.$c->phone,
    ])->all(),
])
<div class="form-hint">Ketik beberapa huruf lalu klik / tekan Enter. Belum terdaftar? <a href="{{ route('customers.create') }}" target="_blank">Tambah pelanggan</a> dulu.</div></div>
<div class="col-md-3"><label class="form-label required">Tanggal Transaksi</label><input type="date" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" class="form-control" required></div>
<div class="col-md-3"><label class="form-label">Tanggal Selesai / Ambil</label><input type="date" name="pickup_date" value="{{ old('pickup_date', now()->addDays(3)->toDateString()) }}" class="form-control"></div>
</div></div></div>
<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-eyeglass me-2"></i>Frame, Lensa & Aksesori</h3></div><div class="card-body"><div class="row g-3">
@php $groups=[['frame_id','Frame','Ketik nama / merek / SKU frame…',$frames],
['lens_id','Lensa / Softlens','Ketik nama / merek / SKU lensa…',$lenses],
['accessory_id','Aksesori (opsional)','Ketik nama / merek / SKU aksesori…',$accessories]]; @endphp
@foreach($groups as [$field,$label,$placeholder,$list])<div class="col-md-4"><label class="form-label">{{ $label }}</label>
@include('partials.searchable-select', [
    'name' => $field, 'selected' => old($field), 'placeholder' => $placeholder,
    'inputClass' => 'item-select',
    'options' => $list->map(fn ($p) => [
        'value' => $p->id,
        'label' => trim(($p->brand ? $p->brand.' ' : '').$p->name),
        'sub' => $p->sku.' · '.rupiah($p->selling_price).' · '.($p->stock > 0 ? 'stok '.$p->stock.' '.$p->unit : 'stok habis'),
        'search' => $p->name.' '.$p->brand.' '.$p->sku,
        'disabled' => $p->stock <= 0,
        'price' => (float) $p->selling_price,
        'stock' => $p->stock, 'unit' => $p->unit,
    ])->all(),
])
</div>@endforeach
<div class="col-12 text-secondary small">Ketik untuk mencari frame/lensa/aksesori, klik atau Enter untuk memilih, tombol &times; untuk mengosongkan. Minimal satu item harus dipilih. Produk stok habis ditandai dan tidak bisa dipilih.</div>
</div></div></div>
<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-eye me-2"></i>Resep Kacamata</h3></div><div class="card-body">
<div class="table-responsive"><table class="table rx-table align-middle"><thead><tr><th></th><th>SPH</th><th>CYL</th><th>AXIS</th><th>ADD</th></tr></thead><tbody>
<tr><td class="fw-semibold text-start">OD (Kanan)</td>
@foreach(['od_sph','od_cyl','od_axis','od_add'] as $f)<td><input name="{{ $f }}" value="{{ old($f) }}" type="number" step="{{ str_contains($f,'axis')?'1':'0.25' }}" class="form-control" placeholder="0.00"></td>@endforeach</tr>
<tr><td class="fw-semibold text-start">OS (Kiri)</td>
@foreach(['os_sph','os_cyl','os_axis','os_add'] as $f)<td><input name="{{ $f }}" value="{{ old($f) }}" type="number" step="{{ str_contains($f,'axis')?'1':'0.25' }}" class="form-control" placeholder="0.00"></td>@endforeach</tr>
</tbody></table></div>
<div class="row g-3"><div class="col-md-4"><label class="form-label">PD (mm)</label><input type="number" step="0.5" name="pd" value="{{ old('pd') }}" class="form-control" placeholder="62"></div>
<div class="col-md-8"><label class="form-label">Catatan</label><input name="notes" value="{{ old('notes') }}" class="form-control" placeholder="Mis. lensa anti radiasi, frame warna hitam…"></div></div>
</div></div></div>
<div class="col-lg-4"><div class="card" style="position:sticky;top:76px"><div class="card-header"><h3 class="card-title"><i class="ti ti-cash me-2"></i>Pembayaran Kasir</h3></div><div class="card-body">
<div class="d-flex justify-content-between mb-3"><span class="text-secondary">Subtotal</span><strong class="money" id="subtotalText">Rp0</strong></div>
<div class="mb-3"><label class="form-label">Diskon (Rp)</label><input type="number" min="0" step="any" name="discount" id="discount" value="{{ old('discount',0) }}" class="form-control"></div>
@include('transactions.partials.cashier-payment', ['mode' => 'create', 'due' => 0])
<div class="d-flex justify-content-between border-top pt-3 mt-3"><span class="text-secondary">Sisa Tagihan Setelah Bayar</span><strong class="money text-red" id="remainingText">Rp0</strong></div>
<div class="d-grid gap-3 mt-4">
<button class="btn btn-primary btn-lg py-2"><i class="ti ti-cash"></i> Bayar &amp; Simpan Transaksi</button>
<a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary py-2">Batal</a>
</div>
</div></div></div>
</div></form>
@endsection
@push('scripts')<script>
const fmt=n=>'Rp'+Math.round(n).toLocaleString('id-ID');
function recalc(){let sub=0;document.querySelectorAll('.item-select').forEach(s=>{sub+=s.value?parseFloat(s.dataset.price||0):0});
const disc=parseFloat(document.getElementById('discount').value||0);
const total=Math.max(sub-disc,0);
document.getElementById('subtotalText').textContent=fmt(sub);
window.__simoDue=total;
if(window.simoCashierSetDue)window.simoCashierSetDue(total);
const recorded=window.simoCashierRecorded?window.simoCashierRecorded():0;
document.getElementById('remainingText').textContent=fmt(Math.max(total-recorded,0));}
document.querySelectorAll('.item-select,#discount').forEach(el=>{el.addEventListener('input',recalc);el.addEventListener('change',recalc)});
document.addEventListener('simo:payment-changed',recalc);
recalc();
</script>@endpush
