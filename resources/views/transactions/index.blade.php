@extends('layouts.app')@section('title','Transaksi')
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><div class="page-pretitle">Pesanan kacamata</div><h2 class="page-title">Transaksi</h2></div>
<div class="col-auto"><a href="{{ route('transactions.create') }}" class="btn btn-primary"><i class="ti ti-plus"></i> Transaksi Baru</a></div></div></div>
<div class="card"><div class="card-header"><form method="get" class="row g-3 w-100 toolbar-form">
<div class="col-md-4"><div class="input-icon"><span class="input-icon-addon"><i class="ti ti-search"></i></span><input class="form-control" name="q" value="{{ $q }}" placeholder="Kode, pelanggan, no HP…"></div></div>
<div class="col-md-3"><select name="status" class="form-select"><option value="">Semua Status Pengerjaan</option>
@foreach(\App\Models\Transaction::STATUSES as $k=>$v)<option value="{{ $k }}" @selected($status===$k)>{{ $v }}</option>@endforeach</select></div>
<div class="col-md-3"><select name="payment_status" class="form-select"><option value="">Semua Status Bayar</option>
@foreach(['belum_bayar'=>'Belum Bayar','sebagian'=>'DP / Sebagian','lunas'=>'Lunas'] as $k=>$v)<option value="{{ $k }}" @selected($payment===$k)>{{ $v }}</option>@endforeach</select></div>
<div class="col-auto"><button class="btn btn-outline-primary"><i class="ti ti-filter"></i> Filter</button>
@if($q||$status||$payment)<a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary">Reset</a>@endif</div></form></div>
<div class="table-responsive"><table class="table table-hover card-table"><thead><tr><th>Kode / Tanggal</th><th>Pelanggan</th><th>Total</th><th>Dibayar</th><th>Sisa</th><th>Pengerjaan</th><th>Bayar</th><th class="aksi-col">Aksi</th></tr></thead><tbody>
@forelse($transactions as $t)<tr><td><a href="{{ route('transactions.show',$t) }}" class="fw-semibold">{{ $t->code }}</a><div class="text-secondary small">{{ tgl_id($t->transaction_date) }}{{ $t->pickup_date ? ' · Ambil '.tgl_id($t->pickup_date) : '' }}</div></td>
<td>{{ $t->customer?->name }}<div class="text-secondary small">{{ $t->customer?->phone }}</div></td>
<td class="money fw-semibold">{{ rupiah($t->total) }}</td><td class="money">{{ rupiah($t->paid_amount) }}</td><td class="money {{ $t->remaining>0?'text-red fw-semibold':'' }}">{{ rupiah($t->remaining) }}</td>
<td><span class="{{ status_badge($t->status) }}">{{ status_label($t->status) }}</span></td>
<td><span class="{{ status_badge($t->payment_status) }}">{{ status_label($t->payment_status) }}</span></td>
<td class="text-nowrap aksi-col"><a class="btn btn-sm btn-primary" href="{{ route('transactions.print',$t) }}" target="_blank" title="Cetak ulang struk/nota"><i class="ti ti-printer"></i> Cetak Ulang</a>
<a class="btn btn-sm btn-outline-primary" href="{{ route('transactions.show',$t) }}">Detail</a></td></tr>
@empty<tr><td colspan="8"><div class="empty"><div class="empty-icon"><i class="ti ti-receipt"></i></div><div class="fw-semibold">Tidak ada transaksi</div><div>Ubah filter atau buat transaksi baru.</div></div></td></tr>@endforelse
</tbody></table></div>@if($transactions->hasPages())<div class="card-footer d-flex justify-content-center">{{ $transactions->links() }}</div>@endif</div>
@endsection
