@extends('layouts.app')@section('title','Rekam Medis')
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><div class="page-pretitle">Pemeriksaan mata</div><h2 class="page-title">Rekam Medis</h2>
<div class="text-secondary mt-1">Riwayat pemeriksaan, keluhan, visus, dan resep pelanggan. Khusus Admin (petugas RO).</div></div>
<div class="col-auto"><a href="{{ route('eye-examinations.create') }}" class="btn btn-primary"><i class="ti ti-plus"></i> Pemeriksaan Baru</a></div></div></div>
<div class="card"><div class="card-header"><form class="w-100" method="get"><div class="input-icon" style="max-width:420px"><span class="input-icon-addon"><i class="ti ti-search"></i></span>
<input class="form-control" name="q" value="{{ $q }}" placeholder="Cari nama pelanggan, no HP, keluhan…"></div></form></div>
<div class="table-responsive"><table class="table table-hover card-table"><thead><tr><th>Tanggal</th><th>Pelanggan</th><th>Keluhan</th><th>Resep</th><th>Pemeriksa</th><th>Kontrol Berikutnya</th><th class="text-end">Aksi</th></tr></thead><tbody>
@forelse($examinations as $e)<tr>
<td class="text-nowrap">{{ tgl_id($e->examined_at) }}</td>
<td><a href="{{ route('customers.show',$e->customer) }}" class="fw-semibold">{{ $e->customer?->name }}</a><div class="text-secondary small">{{ $e->customer?->phone }}</div></td>
<td>{{ $e->complaint ? Str::limit($e->complaint,60) : '-' }}</td>
<td class="text-nowrap">{{ rx_summary($e) }}</td>
<td>{{ $e->examiner?->name ?: '-' }}</td>
<td class="text-nowrap">{{ tgl_id($e->next_control_date) }}</td>
<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('eye-examinations.show',$e) }}">Detail</a>
<a class="btn btn-sm btn-outline-secondary" href="{{ route('eye-examinations.edit',$e) }}"><i class="ti ti-pencil"></i> Ubah</a></td></tr>
@empty<tr><td colspan="7"><div class="empty"><div class="empty-icon"><i class="ti ti-eye"></i></div><div class="fw-semibold">Belum ada rekam medis</div><div>Catat pemeriksaan pertama pelanggan.</div></div></td></tr>@endforelse
</tbody></table></div>@if($examinations->hasPages())<div class="card-footer d-flex justify-content-center">{{ $examinations->links() }}</div>@endif</div>
@endsection
