@extends('layouts.app')@section('title',$transaction->code)
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><div class="page-pretitle">Detail transaksi</div>
<h2 class="page-title">{{ $transaction->code }}</h2>
<div class="text-secondary">{{ $transaction->customer?->name }} · {{ $transaction->customer?->phone ?: '-' }} · {{ tgl_id($transaction->transaction_date,true) }}</div></div>
<div class="col-auto d-flex gap-2 flex-wrap"><a href="{{ route('transactions.print',$transaction) }}" target="_blank" class="btn btn-outline-primary"><i class="ti ti-printer"></i> Cetak Nota</a>
<a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary">Kembali</a></div></div></div>
<div class="row row-cards"><div class="col-lg-8">
<div class="card mb-3"><div class="card-header"><h3 class="card-title">Item Pesanan</h3>
<div class="card-actions"><span class="{{ status_badge($transaction->status) }}">{{ status_label($transaction->status) }}</span>
<span class="{{ status_badge($transaction->payment_status) }}">{{ status_label($transaction->payment_status) }}</span></div></div>
<div class="table-responsive"><table class="table card-table"><thead><tr><th>Item</th><th>Kategori</th><th>Harga</th><th>Qty</th><th class="text-end">Subtotal</th></tr></thead><tbody>
@foreach($transaction->items as $item)<tr><td class="fw-semibold">{{ $item->product_name }}</td><td>{{ status_label($item->category) }}</td>
<td class="money">{{ rupiah($item->price) }}</td><td>{{ $item->qty }}</td><td class="money text-end">{{ rupiah($item->subtotal) }}</td></tr>@endforeach
</tbody></table></div><div class="card-body border-top">
<div class="row"><div class="col-md-6 text-secondary">
<div>Tanggal ambil: <strong class="text-body">{{ tgl_id($transaction->pickup_date,true) }}</strong></div>
<div>Metode bayar: <strong class="text-body">{{ $transaction->payment_method ? status_label($transaction->payment_method) : '-' }}</strong></div>
@if($transaction->notes)<div>Catatan: {{ $transaction->notes }}</div>@endif</div>
<div class="col-md-6"><div class="d-flex justify-content-between"><span class="text-secondary">Subtotal</span><span class="money">{{ rupiah($transaction->subtotal) }}</span></div>
<div class="d-flex justify-content-between"><span class="text-secondary">Diskon</span><span class="money">- {{ rupiah($transaction->discount) }}</span></div>
<div class="d-flex justify-content-between fw-bold fs-3 border-top mt-2 pt-2"><span>Total</span><span class="money">{{ rupiah($transaction->total) }}</span></div>
<div class="d-flex justify-content-between"><span class="text-secondary">Dibayar</span><span class="money text-green">{{ rupiah($transaction->paid_amount) }}</span></div>
<div class="d-flex justify-content-between fw-semibold"><span>Sisa</span><span class="money {{ $transaction->remaining>0?'text-red':'text-green' }}">{{ rupiah($transaction->remaining) }}</span></div></div></div>
</div></div>
<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-eye me-2"></i>Resep Kacamata</h3></div><div class="table-responsive">
<table class="table card-table text-center"><thead><tr><th class="text-start"></th><th>SPH</th><th>CYL</th><th>AXIS</th><th>ADD</th></tr></thead><tbody>
<tr><td class="fw-semibold text-start">OD (Kanan)</td><td>{{ $transaction->od_sph ?? '-' }}</td><td>{{ $transaction->od_cyl ?? '-' }}</td><td>{{ $transaction->od_axis ?? '-' }}</td><td>{{ $transaction->od_add ?? '-' }}</td></tr>
<tr><td class="fw-semibold text-start">OS (Kiri)</td><td>{{ $transaction->os_sph ?? '-' }}</td><td>{{ $transaction->os_cyl ?? '-' }}</td><td>{{ $transaction->os_axis ?? '-' }}</td><td>{{ $transaction->os_add ?? '-' }}</td></tr>
</tbody></table></div><div class="card-body border-top">PD: <strong>{{ $transaction->pd ? $transaction->pd.' mm' : '-' }}</strong></div></div>
<div class="card"><div class="card-header"><h3 class="card-title">Riwayat Pembayaran</h3></div><div class="table-responsive">
<table class="table card-table"><thead><tr><th>Tanggal</th><th>Metode</th><th>Catatan</th><th class="text-end">Nominal</th></tr></thead><tbody>
@forelse($transaction->payments as $pay)<tr><td>{{ tgl_id($pay->paid_at) }}</td><td>{{ $pay->payment_method ? status_label($pay->payment_method) : '-' }}</td>
<td>{{ $pay->notes ?: '-' }}</td><td class="money text-end fw-semibold">{{ rupiah($pay->amount) }}</td></tr>
@empty<tr><td colspan="4"><div class="empty">Belum ada pembayaran.</div></td></tr>@endforelse</tbody></table></div></div>
</div>
<div class="col-lg-4">
<div class="card mb-3"><div class="card-header"><h3 class="card-title">Status Pengerjaan</h3></div><div class="card-body">
<form method="post" action="{{ route('transactions.status',$transaction) }}">@csrf @method('PATCH')
<select name="status" class="form-select mb-3">@foreach(\App\Models\Transaction::STATUSES as $k=>$v)
<option value="{{ $k }}" @selected($transaction->status===$k)>{{ $v }}</option>@endforeach</select>
<button class="btn btn-primary w-100" @disabled($transaction->status==='batal')>Perbarui Status</button>
<div class="form-hint mt-2">Memilih <strong>Batal</strong> akan mengembalikan stok item ke produk.</div></form></div></div>
@if($transaction->remaining > 0 && $transaction->status !== 'batal')
<div class="card mb-3"><div class="card-header"><h3 class="card-title">Tambah Pembayaran / Pelunasan</h3></div><div class="card-body">
<form method="post" action="{{ route('transactions.payments.store',$transaction) }}">@csrf
<div class="mb-3"><label class="form-label required">Nominal (Rp)</label>
<input type="number" min="1" step="any" name="amount" value="{{ old('amount', (float)$transaction->remaining) }}" class="form-control" required>
<div class="form-hint">Sisa tagihan {{ rupiah($transaction->remaining) }}</div></div>
<div class="mb-3"><label class="form-label">Metode Bayar</label><select name="payment_method" class="form-select"><option value="">— Pilih —</option>
@foreach(\App\Models\Transaction::PAYMENT_METHODS as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
<div class="mb-3"><label class="form-label">Tanggal Bayar</label><input type="date" name="paid_at" value="{{ now()->toDateString() }}" class="form-control"></div>
<div class="mb-3"><label class="form-label">Catatan</label><input name="notes" class="form-control" placeholder="Pelunasan saat ambil"></div>
<button class="btn btn-success w-100"><i class="ti ti-cash"></i> Catat Pembayaran</button></form></div></div>@endif
<div class="card"><div class="card-body">
<form method="post" action="{{ route('transactions.destroy',$transaction) }}" onsubmit="return confirm('Hapus transaksi ini? Stok akan dikembalikan bila belum.')">
@csrf @method('DELETE')<button class="btn btn-outline-danger w-100"><i class="ti ti-trash"></i> Hapus Transaksi</button></form>
</div></div>
</div></div>
@endsection
