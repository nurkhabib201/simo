@extends('layouts.app')@section('title','Log Sistem')
@section('content')
<div class="page-header"><div class="page-pretitle">Pengaturan</div><h2 class="page-title">Log Sistem</h2>
<div class="text-secondary mt-1">Riwayat aktivitas penting: login, CRUD master data, transaksi, pembayaran, refund, opname, pengaturan, backup & restore.</div></div>
<div class="card"><div class="card-header"><form method="get" class="row g-3 w-100 toolbar-form">
<div class="col-md-5"><div class="input-icon"><span class="input-icon-addon"><i class="ti ti-search"></i></span>
<input class="form-control" name="q" value="{{ $q }}" placeholder="Cari keterangan aktivitas…"></div></div>
<div class="col-md-3"><select name="type" class="form-select"><option value="">Semua Jenis</option>
@foreach(\App\Models\ActivityLog::TYPES as $k=>$v)<option value="{{ $k }}" @selected($type===$k)>{{ $v }}</option>@endforeach</select></div>
<div class="col-auto"><button class="btn btn-outline-primary"><i class="ti ti-filter"></i> Filter</button>
@if($q||$type)<a href="{{ route('settings.activity-logs') }}" class="btn btn-outline-secondary">Reset</a>@endif</div></form></div>
<div class="table-responsive"><table class="table table-hover card-table"><thead><tr><th>Waktu</th><th>Jenis</th><th>Keterangan</th><th>Pengguna</th></tr></thead><tbody>
@forelse($logs as $log)<tr><td class="text-nowrap">{{ tgl_id($log->created_at) }}<div class="text-secondary small">{{ $log->created_at->format('H:i:s') }}</div></td>
<td><span class="badge bg-indigo-lt text-indigo">{{ $log->type_label }}</span></td>
<td>{{ $log->description }}</td><td>{{ $log->user?->name ?: '-' }}</td></tr>
@empty<tr><td colspan="4"><div class="empty"><div class="empty-icon"><i class="ti ti-history"></i></div><div class="fw-semibold">Belum ada log aktivitas</div></div></td></tr>@endforelse
</tbody></table></div>@if($logs->hasPages())<div class="card-footer d-flex justify-content-center">{{ $logs->links() }}</div>@endif</div>
@endsection
