@extends('layouts.app')@section('title',$customer->name)
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><div class="page-pretitle">Detail pelanggan</div><h2 class="page-title">{{ $customer->name }}</h2>
<div class="text-secondary">{{ $customer->phone ?: '-' }} · {{ $customer->email ?: '-' }} · Lahir {{ tgl_id($customer->birth_date) }}</div></div>
<div class="col-auto d-flex gap-2"><a href="{{ route('customers.edit',$customer) }}" class="btn btn-outline-primary"><i class="ti ti-pencil"></i> Ubah</a>
<a href="{{ route('transactions.create') }}" class="btn btn-primary"><i class="ti ti-plus"></i> Transaksi Baru</a></div></div></div>
@if($customer->address || $customer->notes)<div class="card mb-3"><div class="card-body"><div class="row">
<div class="col-md-6"><div class="stat-label">Alamat</div>{{ $customer->address ?: '-' }}</div>
<div class="col-md-6"><div class="stat-label">Catatan</div>{{ $customer->notes ?: '-' }}</div></div></div></div>@endif
<div class="card"><div class="card-header"><h3 class="card-title">Riwayat Transaksi Terakhir</h3></div>
<div class="table-responsive"><table class="table table-hover card-table"><thead><tr><th>Kode</th><th>Tanggal</th><th>Total</th><th>Sisa</th><th>Status</th><th>Bayar</th></tr></thead><tbody>
@forelse($customer->transactions as $t)<tr><td><a class="fw-semibold" href="{{ route('transactions.show',$t) }}">{{ $t->code }}</a></td><td>{{ tgl_id($t->transaction_date) }}</td>
<td class="money">{{ rupiah($t->total) }}</td><td class="money">{{ rupiah($t->remaining) }}</td>
<td><span class="{{ status_badge($t->status) }}">{{ status_label($t->status) }}</span></td><td><span class="{{ status_badge($t->payment_status) }}">{{ status_label($t->payment_status) }}</span></td></tr>
@empty<tr><td colspan="6"><div class="empty">Belum ada transaksi.</div></td></tr>@endforelse</tbody></table></div></div>
@endsection
