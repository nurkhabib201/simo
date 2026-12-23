@extends('layouts.app')@section('title',$customer->name)
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><div class="page-pretitle">Detail pelanggan</div><h2 class="page-title">{{ $customer->name }}</h2>
<div class="text-secondary">{{ $customer->phone ?: '-' }} · {{ $customer->email ?: '-' }} · Lahir {{ tgl_id($customer->birth_date) }}</div></div>
<div class="col-auto d-flex gap-2 flex-wrap"><a href="{{ route('eye-examinations.create',['customer_id'=>$customer->id]) }}" class="btn btn-outline-primary"><i class="ti ti-eye"></i> Pemeriksaan Baru</a>
<a href="{{ route('customers.edit',$customer) }}" class="btn btn-outline-primary"><i class="ti ti-pencil"></i> Ubah</a>
<a href="{{ route('transactions.create') }}" class="btn btn-primary"><i class="ti ti-plus"></i> Transaksi Baru</a></div></div></div>
@if($customer->address || $customer->notes)<div class="card mb-3"><div class="card-body"><div class="row g-3">
<div class="col-md-6"><div class="stat-label">Alamat</div>{{ $customer->address ?: '-' }}</div>
<div class="col-md-6"><div class="stat-label">Catatan</div>{{ $customer->notes ?: '-' }}</div></div></div></div>@endif
@php $lastExam = $customer->eyeExaminations->first();
$stats = [
 ['Total Transaksi', number_format($customer->transactions->count(),0,',','.')],
 ['Total Belanja', rupiah($customer->transactions->where('status','!=','batal')->sum('total'))],
 ['Sisa Tagihan', rupiah($customer->transactions->where('status','!=','batal')->sum('remaining'))],
 ['Pemeriksaan', number_format($customer->eyeExaminations->count(),0,',','.')],
 ['Kontrol Berikutnya', $lastExam ? tgl_id($lastExam->next_control_date) : '-'],
]; @endphp
<div class="row row-cards mb-3">@foreach($stats as [$l,$v])
<div class="col-6 col-lg"><div class="card stat-card"><div class="stat-label">{{ $l }}</div><div class="stat-value" style="font-size:1.2rem">{{ $v }}</div></div></div>@endforeach</div>

<ul class="nav nav-tabs mb-3" role="tablist">
<li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-timeline" type="button"><i class="ti ti-timeline me-1"></i>Timeline Pemeriksaan</button></li>
<li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-pembelian" type="button"><i class="ti ti-receipt me-1"></i>Riwayat Pembelian</button></li>
<li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-rekam" type="button"><i class="ti ti-eye me-1"></i>Rekam Medis</button></li>
</ul>
<div class="tab-content">
<div class="tab-pane fade show active" id="tab-timeline">
<div class="card"><div class="card-header"><h3 class="card-title">Timeline Riwayat Pemeriksaan</h3>
<div class="card-actions"><a href="{{ route('eye-examinations.create',['customer_id'=>$customer->id]) }}" class="btn btn-sm btn-primary"><i class="ti ti-plus"></i> Pemeriksaan</a></div></div>
<div class="list-group list-group-flush">
@forelse($timeline as $row)
@if($row->type==='rekam_medis')@php $e=$row->examination; @endphp
<a href="{{ route('eye-examinations.show',$e) }}" class="list-group-item list-group-item-action">
<div class="d-flex justify-content-between flex-wrap gap-2"><span class="fw-semibold"><span class="badge bg-teal-lt text-teal me-1">Rekam Medis</span>{{ tgl_id($e->examined_at) }}</span>
<span class="text-secondary small">Pemeriksa: {{ $e->examiner?->name ?: '-' }}</span></div>
<div class="mt-1">{{ rx_summary($e) }}</div>
@if($e->complaint)<div class="text-secondary small">Keluhan: {{ $e->complaint }}</div>@endif
@if($e->visus_od || $e->visus_os)<div class="text-secondary small">Visus OD {{ $e->visus_od ?: '-' }} · OS {{ $e->visus_os ?: '-' }}</div>@endif
@if($e->next_control_date)<div class="text-secondary small">Kontrol berikutnya: {{ tgl_id($e->next_control_date) }}</div>@endif
</a>
@else@php $t=$row->transaction; @endphp
<a href="{{ route('transactions.show',$t) }}" class="list-group-item list-group-item-action">
<div class="d-flex justify-content-between flex-wrap gap-2"><span class="fw-semibold"><span class="badge bg-blue-lt text-blue me-1">Transaksi</span>{{ $t->code }}</span>
<span class="text-secondary small">{{ tgl_id($t->transaction_date) }}</span></div>
<div class="mt-1">Resep: {{ rx_summary($t) }}</div>
<div class="text-secondary small">{{ $t->items->pluck('product_name')->implode(', ') }} · {{ rupiah($t->total) }}</div>
</a>
@endif
@empty<div class="empty"><div class="empty-icon"><i class="ti ti-eye"></i></div>Belum ada riwayat pemeriksaan atau resep transaksi.</div>@endforelse
</div></div></div>

<div class="tab-pane fade" id="tab-pembelian">
<div class="card"><div class="card-header"><h3 class="card-title">Riwayat Pembelian</h3></div>
<div class="table-responsive"><table class="table table-hover card-table"><thead><tr><th>Kode</th><th>Tanggal</th><th>Item</th><th>Total</th><th>Sisa</th><th>Status</th><th>Bayar</th></tr></thead><tbody>
@forelse($customer->transactions as $t)<tr><td><a class="fw-semibold" href="{{ route('transactions.show',$t) }}">{{ $t->code }}</a></td><td class="text-nowrap">{{ tgl_id($t->transaction_date) }}</td>
<td>{{ $t->items->pluck('product_name')->implode(', ') ?: '-' }}</td>
<td class="money">{{ rupiah($t->total) }}</td><td class="money">{{ rupiah($t->remaining) }}</td>
<td><span class="{{ status_badge($t->status) }}">{{ status_label($t->status) }}</span></td><td><span class="{{ status_badge($t->payment_status) }}">{{ status_label($t->payment_status) }}</span></td></tr>
@empty<tr><td colspan="7"><div class="empty">Belum ada transaksi.</div></td></tr>@endforelse</tbody></table></div></div></div>

<div class="tab-pane fade" id="tab-rekam">
<div class="card"><div class="card-header"><h3 class="card-title">Rekam Medis</h3>
<div class="card-actions"><a href="{{ route('eye-examinations.create',['customer_id'=>$customer->id]) }}" class="btn btn-sm btn-primary"><i class="ti ti-plus"></i> Pemeriksaan Baru</a></div></div>
<div class="table-responsive"><table class="table table-hover card-table"><thead><tr><th>Tanggal</th><th>Keluhan</th><th>Visus OD/OS</th><th>Resep</th><th>Pemeriksa</th><th>Kontrol Berikutnya</th><th class="text-end">Aksi</th></tr></thead><tbody>
@forelse($customer->eyeExaminations as $e)<tr><td class="text-nowrap">{{ tgl_id($e->examined_at) }}</td>
<td>{{ $e->complaint ? Str::limit($e->complaint,50) : '-' }}</td>
<td class="text-nowrap">{{ $e->visus_od ?: '-' }} / {{ $e->visus_os ?: '-' }}</td>
<td class="text-nowrap">{{ rx_summary($e) }}</td><td>{{ $e->examiner?->name ?: '-' }}</td>
<td class="text-nowrap">{{ tgl_id($e->next_control_date) }}</td>
<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('eye-examinations.show',$e) }}">Detail</a>
<a class="btn btn-sm btn-outline-secondary" href="{{ route('eye-examinations.edit',$e) }}"><i class="ti ti-pencil"></i></a></td></tr>
@empty<tr><td colspan="7"><div class="empty">Belum ada rekam medis. <a href="{{ route('eye-examinations.create',['customer_id'=>$customer->id]) }}">Catat pemeriksaan pertama</a>.</div></td></tr>@endforelse
</tbody></table></div></div></div>
</div>
@endsection
