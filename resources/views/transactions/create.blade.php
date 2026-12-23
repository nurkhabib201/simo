@extends('layouts.app')@section('title','Transaksi Baru')
@section('content')
<div class="page-header"><div class="page-pretitle">Pesanan kacamata baru</div><h2 class="page-title">Buat Transaksi</h2>
<div class="text-secondary mt-1">Pilih pelanggan, frame/lensa, isi resep, lalu pembayaran. Total & sisa dihitung otomatis di server; stok berkurang saat disimpan.</div></div>
<form method="post" action="{{ route('transactions.store') }}" id="trxForm">@csrf
<div class="row row-cards"><div class="col-lg-8">
<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-user me-2"></i>Pelanggan & Jadwal</h3></div><div class="card-body"><div class="row g-3">
<div class="col-md-6"><label class="form-label required">Pelanggan</label><select name="customer_id" class="form-select" required><option value="">— Pilih pelanggan —</option>
@foreach($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id')==$c->id)>{{ $c->name }}{{ $c->phone?' · '.$c->phone:'' }}</option>@endforeach</select>
<div class="form-hint">Belum terdaftar? <a href="{{ route('customers.create') }}" target="_blank">Tambah pelanggan</a> dulu.</div></div>
<div class="col-md-3"><label class="form-label required">Tanggal Transaksi</label><input type="date" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" class="form-control" required></div>
<div class="col-md-3"><label class="form-label">Tanggal Selesai / Ambil</label><input type="date" name="pickup_date" value="{{ old('pickup_date', now()->addDays(3)->toDateString()) }}" class="form-control"></div>
</div></div></div>
<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-eyeglass me-2"></i>Frame, Lensa & Aksesori</h3></div><div class="card-body"><div class="row g-3">
@php $groups=[['frame_id','Frame',$frames],['lens_id','Lensa / Softlens',$lenses],['accessory_id','Aksesori (opsional)',$accessories]]; @endphp
@foreach($groups as [$field,$label,$list])<div class="col-md-4"><label class="form-label">{{ $label }}</label>
<select name="{{ $field }}" class="form-select item-select"><option value="" data-price="0">— Tidak pakai —</option>
@foreach($list as $p)<option value="{{ $p->id }}" data-price="{{ (float)$p->selling_price }}" @selected(old($field)==$p->id)>{{ $p->brand?$p->brand.' ':'' }}{{ $p->name }} — {{ rupiah($p->selling_price) }} (stok {{ $p->stock }})</option>@endforeach</select></div>@endforeach
<div class="col-12 text-secondary small">Minimal satu item harus dipilih. Hanya produk aktif dengan stok &gt; 0 yang ditampilkan.</div>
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
<div class="col-lg-4"><div class="card" style="position:sticky;top:76px"><div class="card-header"><h3 class="card-title"><i class="ti ti-cash me-2"></i>Pembayaran</h3></div><div class="card-body">
<div class="d-flex justify-content-between mb-2"><span class="text-secondary">Subtotal</span><strong class="money" id="subtotalText">Rp0</strong></div>
<div class="mb-3"><label class="form-label">Diskon (Rp)</label><input type="number" min="0" step="any" name="discount" id="discount" value="{{ old('discount',0) }}" class="form-control"></div>
<div class="d-flex justify-content-between border-top pt-3 mb-3"><span class="fw-semibold">Total</span><strong class="money fs-3" id="totalText">Rp0</strong></div>
<div class="mb-3"><label class="form-label">Uang Dibayar / DP (Rp)</label><input type="number" min="0" step="any" name="paid_amount" id="paid" value="{{ old('paid_amount',0) }}" class="form-control"></div>
<div class="mb-3"><label class="form-label">Metode Bayar</label><select name="payment_method" class="form-select"><option value="">— Pilih —</option>
@foreach(\App\Models\Transaction::PAYMENT_METHODS as $k=>$v)<option value="{{ $k }}" @selected(old('payment_method')===$k)>{{ $v }}</option>@endforeach</select></div>
<div class="d-flex justify-content-between border-top pt-3"><span class="text-secondary">Sisa Tagihan</span><strong class="money text-red" id="remainingText">Rp0</strong></div>
<button class="btn btn-primary w-100 mt-4 py-2"><i class="ti ti-device-floppy"></i> Simpan Transaksi</button>
<a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary w-100 mt-2">Batal</a>
</div></div></div></div></form>
@endsection
@push('scripts')<script>
const fmt=n=>'Rp'+Math.round(n).toLocaleString('id-ID');
function recalc(){let sub=0;document.querySelectorAll('.item-select').forEach(s=>{sub+=parseFloat(s.selectedOptions[0]?.dataset.price||0)});
const disc=parseFloat(document.getElementById('discount').value||0),paid=parseFloat(document.getElementById('paid').value||0);
const total=Math.max(sub-disc,0);document.getElementById('subtotalText').textContent=fmt(sub);
document.getElementById('totalText').textContent=fmt(total);document.getElementById('remainingText').textContent=fmt(Math.max(total-paid,0));}
document.querySelectorAll('.item-select,#discount,#paid').forEach(el=>el.addEventListener('input',recalc));recalc();
</script>@endpush
