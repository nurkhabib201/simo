@extends('layouts.app')@section('title','Rekam Medis '.$examination->customer?->name)
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><div class="page-pretitle">Rekam Medis · {{ tgl_id($examination->examined_at,true) }}</div>
<h2 class="page-title">{{ $examination->customer?->name }}</h2>
<div class="text-secondary">{{ $examination->customer?->phone ?: '-' }} · Pemeriksa: {{ $examination->examiner?->name ?: '-' }}</div></div>
<div class="col-auto d-flex gap-2 flex-wrap">
<a href="{{ route('customers.show',$examination->customer) }}" class="btn btn-outline-secondary">Detail Pelanggan</a>
<a href="{{ route('eye-examinations.edit',$examination) }}" class="btn btn-outline-primary"><i class="ti ti-pencil"></i> Ubah</a>
<a href="{{ route('transactions.create') }}" class="btn btn-primary"><i class="ti ti-plus"></i> Transaksi Baru</a></div></div></div>
<div class="row row-cards"><div class="col-lg-8">
<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-eye me-2"></i>Hasil Pemeriksaan</h3></div><div class="card-body">
<div class="row g-3">
<div class="col-md-6"><div class="stat-label">Keluhan</div>{{ $examination->complaint ?: '-' }}</div>
<div class="col-md-3"><div class="stat-label">Visus OD</div>{{ $examination->visus_od ?: '-' }}</div>
<div class="col-md-3"><div class="stat-label">Visus OS</div>{{ $examination->visus_os ?: '-' }}</div>
</div></div>
<div class="table-responsive"><table class="table card-table text-center"><thead><tr><th class="text-start"></th><th>SPH</th><th>CYL</th><th>AXIS</th><th>ADD</th></tr></thead><tbody>
<tr><td class="fw-semibold text-start">OD (Kanan)</td><td>{{ $examination->od_sph ?? '-' }}</td><td>{{ $examination->od_cyl ?? '-' }}</td><td>{{ $examination->od_axis ?? '-' }}</td><td>{{ $examination->od_add ?? '-' }}</td></tr>
<tr><td class="fw-semibold text-start">OS (Kiri)</td><td>{{ $examination->os_sph ?? '-' }}</td><td>{{ $examination->os_cyl ?? '-' }}</td><td>{{ $examination->os_axis ?? '-' }}</td><td>{{ $examination->os_add ?? '-' }}</td></tr>
</tbody></table></div>
<div class="card-body border-top"><div class="row g-3">
<div class="col-md-3"><div class="stat-label">PD</div><strong>{{ $examination->pd ? $examination->pd.' mm' : '-' }}</strong></div>
<div class="col-md-3"><div class="stat-label">Kontrol Berikutnya</div>{{ tgl_id($examination->next_control_date) }}</div>
<div class="col-md-6"><div class="stat-label">Rekomendasi</div>{{ $examination->recommendation ?: '-' }}</div>
@if($examination->notes)<div class="col-12"><div class="stat-label">Catatan</div>{{ $examination->notes }}</div>@endif
</div></div></div>
</div>
<div class="col-lg-4">
<div class="card mb-3"><div class="card-header"><h3 class="card-title">Pemeriksaan Lainnya</h3></div><div class="list-group list-group-flush">
@forelse($history as $h)<a href="{{ route('eye-examinations.show',$h) }}" class="list-group-item list-group-item-action">
<div class="fw-semibold">{{ tgl_id($h->examined_at) }}</div>
<div class="text-secondary small">{{ rx_summary($h) }}</div></a>
@empty<div class="empty">Belum ada pemeriksaan lain.</div>@endforelse</div></div>
<div class="card"><div class="card-body">
<form method="post" action="{{ route('eye-examinations.destroy',$examination) }}" onsubmit="return confirm('Hapus rekam medis ini?')">
@csrf @method('DELETE')<button class="btn btn-outline-danger w-100"><i class="ti ti-trash"></i> Hapus Rekam Medis</button></form>
</div></div>
</div></div>
@endsection
