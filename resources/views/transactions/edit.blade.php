@extends('layouts.app')@section('title','Edit Transaksi')
@section('content')
<div class="page-header"><div class="page-pretitle">Khusus Admin RO</div>
<h2 class="page-title">Edit Transaksi {{ $transaction->code }}</h2>
<div class="text-secondary mt-1">Tanggal transaksi {{ tgl_id($transaction->transaction_date) }} · Sudah dibayar {{ rupiah($transaction->paid_amount) }} · Sisa {{ rupiah($transaction->remaining) }}</div></div>

@if($itemsLocked)
<div class="alert alert-warning"><i class="ti ti-lock me-2"></i>{{ $itemsLocked }}</div>
@elseif($transaction->paid_amount > 0)
<div class="alert alert-info"><i class="ti ti-info-circle me-2"></i>Nota ini sudah ada pembayaran {{ rupiah($transaction->paid_amount) }}. Item/diskon masih bisa diubah selama total baru tidak lebih kecil dari yang sudah dibayar; untuk menurunkan total gunakan refund dari detail transaksi.</div>
@endif

<form method="post" action="{{ route('transactions.update', $transaction) }}" id="trxEditForm">@csrf @method('PUT')
<div class="row row-cards"><div class="col-lg-8">
<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-user me-2"></i>Pelanggan &amp; Jadwal</h3></div><div class="card-body"><div class="row g-3">
<div class="col-md-6"><label class="form-label required">Pelanggan</label>
@include('partials.searchable-select', [
    'name' => 'customer_id', 'selected' => old('customer_id', $transaction->customer_id), 'required' => true,
    'placeholder' => 'Ketik nama / no HP pelanggan…',
    'options' => $customers->map(fn ($c) => [
        'value' => $c->id, 'label' => $c->name,
        'sub' => $c->phone ?: 'Tanpa no HP',
        'search' => $c->name.' '.$c->phone,
    ])->all(),
])</div>
<div class="col-md-3"><label class="form-label">Tanggal Ambil</label>
<input type="date" name="pickup_date" value="{{ old('pickup_date', $transaction->pickup_date?->toDateString()) }}" class="form-control"></div>
<div class="col-md-3"><label class="form-label">Status Pengerjaan</label>
@if($transaction->status === 'batal')
<input class="form-control" value="Batal (terkunci)" disabled>
<div class="form-hint">Nota batal tidak bisa diaktifkan kembali.</div>
@else
<select name="status" class="form-select">
@foreach(['diterima'=>'Diterima','diproses'=>'Diproses','selesai'=>'Selesai','diambil'=>'Diambil'] as $k=>$v)
<option value="{{ $k }}" @selected(old('status', $transaction->status) === $k)>{{ $v }}</option>
@endforeach</select>
<div class="form-hint">Pembatalan lewat Refund / Batal Semua di detail.</div>
@endif</div>
</div></div></div>

<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-eyeglass me-2"></i>Frame, Lensa &amp; Aksesori</h3></div><div class="card-body">
@if($itemsLocked)
<div class="table-responsive"><table class="table card-table"><thead><tr><th>Item</th><th>Kategori</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th></tr></thead><tbody>
@foreach($transaction->items as $item)<tr class="{{ $item->is_refunded ? 'item-refunded' : '' }}">
<td>{{ $item->product_name }} @if($item->is_refunded)<span class="badge bg-red-lt text-red ms-1">REFUND</span>@endif</td>
<td>{{ $item->category }}</td><td class="text-end money">{{ rupiah($item->price) }}</td>
<td class="text-end money">{{ rupiah($item->subtotal) }}</td></tr>@endforeach
</tbody></table></div>
<div class="form-hint mt-2"><i class="ti ti-lock me-1"></i>Item &amp; diskon terkunci (lihat keterangan di atas).</div>
@else
<div class="row g-3">
@php $groups=[['frame_id','Frame','Ketik nama / merek / SKU frame…',$frames],
['lens_id','Lensa / Softlens','Ketik nama / merek / SKU lensa…',$lenses],
['accessory_id','Aksesori (opsional)','Ketik nama / merek / SKU aksesori…',$accessories]]; @endphp
@foreach($groups as [$field,$label,$placeholder,$list])<div class="col-md-4"><label class="form-label">{{ $label }}</label>
@include('partials.searchable-select', [
    'name' => $field, 'selected' => old($field, $slots[$field]?->product_id), 'placeholder' => $placeholder,
    'inputClass' => 'item-select',
    'options' => $list->map(fn ($p) => [
        'value' => $p->id,
        'label' => trim(($p->brand ? $p->brand.' ' : '').$p->name),
        'sub' => $p->sku.' · '.rupiah($p->selling_price).' · '.($p->stock > 0 ? 'stok '.$p->stock.' '.$p->unit : 'stok habis'),
        'search' => $p->name.' '.$p->brand.' '.$p->sku,
        'disabled' => $p->edit_disabled ?? ($p->stock <= 0),
        'price' => (float) $p->selling_price,
        'stock' => $p->stock, 'unit' => $p->unit,
    ])->all(),
])
</div>@endforeach
<div class="col-12 text-secondary small hide-mobile">Mengganti item: stok item lama kembali, stok item baru berkurang. Minimal satu item.</div>
</div>
@endif
</div></div>

<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-eye me-2"></i>Resep Kacamata</h3></div><div class="card-body">
<div class="table-responsive"><table class="table rx-table align-middle"><thead><tr><th></th><th>SPH</th><th>CYL</th><th>AXIS</th><th>ADD</th></tr></thead><tbody>
<tr><td class="fw-semibold text-start">OD (Kanan)</td>
@foreach(['od_sph','od_cyl','od_axis','od_add'] as $f)<td><input name="{{ $f }}" value="{{ old($f, $transaction->{$f}) }}" type="number" step="{{ str_contains($f,'axis')?'1':'0.25' }}" class="form-control" placeholder="0.00"></td>@endforeach</tr>
<tr><td class="fw-semibold text-start">OS (Kiri)</td>
@foreach(['os_sph','os_cyl','os_axis','os_add'] as $f)<td><input name="{{ $f }}" value="{{ old($f, $transaction->{$f}) }}" type="number" step="{{ str_contains($f,'axis')?'1':'0.25' }}" class="form-control" placeholder="0.00"></td>@endforeach</tr>
</tbody></table></div>
<div class="row g-3"><div class="col-md-4"><label class="form-label">PD (mm)</label>
<input type="number" step="0.5" name="pd" value="{{ old('pd', $transaction->pd) }}" class="form-control" placeholder="62"></div>
<div class="col-md-8"><label class="form-label">Catatan</label>
<input name="notes" value="{{ old('notes', $transaction->notes) }}" class="form-control" placeholder="Catatan transaksi…"></div></div>
</div></div></div>

<div class="col-lg-4"><div class="card" style="position:sticky;top:76px"><div class="card-header"><h3 class="card-title"><i class="ti ti-calculator me-2"></i>Ringkasan</h3></div><div class="card-body">
<div class="d-flex justify-content-between mb-3"><span class="text-secondary">Subtotal</span><strong class="money" id="subtotalText">{{ rupiah($transaction->subtotal) }}</strong></div>
<div class="mb-3"><label class="form-label">Diskon (Rp)</label>
<input type="number" min="0" step="any" name="discount" id="discount" value="{{ old('discount', (float) $transaction->discount) }}" class="form-control" @disabled($itemsLocked)></div>
<div class="d-flex justify-content-between border-top pt-3"><span class="text-secondary">Total</span><strong class="money" id="totalText">{{ rupiah($transaction->total) }}</strong></div>
<div class="d-flex justify-content-between mt-2"><span class="text-secondary">Sudah Dibayar</span><strong class="money">{{ rupiah($transaction->paid_amount) }}</strong></div>
<div class="d-flex justify-content-between mt-2"><span class="text-secondary">Sisa Tagihan</span><strong class="money text-red" id="remainingText">{{ rupiah($transaction->remaining) }}</strong></div>
<div class="d-grid gap-3 mt-4">
<button class="btn btn-primary btn-lg py-2"><i class="ti ti-device-floppy"></i> Simpan Perubahan</button>
<a href="{{ route('transactions.show', $transaction) }}" class="btn btn-outline-secondary py-2">Batal</a>
</div>
</div></div></div>
</div></form>
@endsection
@push('scripts')<script>
const fmt=n=>'Rp'+Math.round(n).toLocaleString('id-ID');
const paid={{ (float) $transaction->paid_amount }};
function recalc(){
  const selects=document.querySelectorAll('.item-select');
  if(!selects.length) return;
  let sub=0; selects.forEach(s=>{sub+=s.value?parseFloat(s.dataset.price||0):0});
  const disc=parseFloat(document.getElementById('discount').value||0);
  const total=Math.max(sub-disc,0);
  document.getElementById('subtotalText').textContent=fmt(sub);
  document.getElementById('totalText').textContent=fmt(total);
  document.getElementById('remainingText').textContent=fmt(Math.max(total-paid,0));
}
document.querySelectorAll('.item-select,#discount').forEach(el=>{el.addEventListener('input',recalc);el.addEventListener('change',recalc)});
recalc();
</script>@endpush
