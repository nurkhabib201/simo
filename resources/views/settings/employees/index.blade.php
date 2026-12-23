@extends('layouts.app')@section('title','Karyawan')
@section('content')
<div class="page-header"><div class="page-pretitle">Pengaturan</div><h2 class="page-title">Karyawan</h2>
<div class="text-secondary mt-1">Jabatan, jadwal kerja, evaluasi, dan kinerja karyawan. Kinerja periode {{ tgl_id($from) }} — {{ tgl_id($to) }}.</div></div>
<div class="card mb-3"><div class="card-body"><form method="get" class="row g-3 align-items-end toolbar-form">
<div class="col-md-3"><label class="form-label">Dari Tanggal</label><input type="date" name="from" value="{{ $from }}" class="form-control"></div>
<div class="col-md-3"><label class="form-label">Sampai Tanggal</label><input type="date" name="to" value="{{ $to }}" class="form-control"></div>
<div class="col-auto"><button class="btn btn-primary"><i class="ti ti-filter"></i> Tampilkan Kinerja</button>
<a href="{{ route('settings.employees.index') }}" class="btn btn-outline-secondary">Bulan Ini</a></div></form></div></div>
<div class="card"><div class="table-responsive"><table class="table table-hover card-table">
<thead><tr><th>Karyawan</th><th>Jabatan / Role</th><th>Jadwal</th><th>Transaksi Dilayani</th><th>Omzet Dilayani</th><th>Omzet Diterima</th><th class="text-end">Aksi</th></tr></thead><tbody>
@forelse($employees as $row)@php $u=$row->user; $p=$row->performance; @endphp<tr>
<td><span class="avatar avatar-sm me-2">{{ strtoupper(substr($u->name,0,1)) }}</span><strong>{{ $u->name }}</strong>
<div class="text-secondary small">{{ $u->email }}</div></td>
<td>{{ $u->position ?: '-' }}<div>@if($u->isAdmin())<span class="badge bg-purple-lt text-purple">Admin · Petugas RO</span>@else<span class="badge bg-azure-lt text-azure">Kasir · Magang</span>@endif
@if(!$u->is_active)<span class="badge bg-red-lt text-red">Nonaktif</span>@endif</div></td>
<td class="small">@forelse($u->workSchedules as $s)<div>{{ $s->day_label }}: {{ $s->time_label }}</div>@empty<span class="text-secondary">Belum diatur</span>@endforelse</td>
<td>{{ number_format($p['transactions_count'],0,',','.') }}</td>
<td class="money">{{ rupiah($p['sales_total']) }}</td>
<td class="money fw-semibold">{{ rupiah($p['received_total']) }}</td>
<td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('settings.employees.show',$u) }}">Jadwal & Evaluasi</a></td></tr>
@empty<tr><td colspan="7"><div class="empty">Belum ada karyawan.</div></td></tr>@endforelse
</tbody></table></div></div>
@endsection
