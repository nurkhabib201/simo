@extends('layouts.app')@section('title','Karyawan '.$employee->name)
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><div class="page-pretitle">Pengaturan · Karyawan</div>
<h2 class="page-title">{{ $employee->name }}</h2>
<div class="text-secondary">{{ $employee->email }} · {{ $employee->position ?: $employee->role_label }} · {{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}</div></div>
<div class="col-auto d-flex gap-2 flex-wrap"><a href="{{ route('settings.users.edit',$employee) }}" class="btn btn-outline-primary"><i class="ti ti-pencil"></i> Edit User</a>
<a href="{{ route('settings.employees.index') }}" class="btn btn-outline-secondary">Kembali</a></div></div></div>

<div class="row row-cards mb-3">
<div class="col-lg-4"><div class="card h-100"><div class="card-header"><h3 class="card-title">Jabatan</h3></div><div class="card-body">
<form method="post" action="{{ route('settings.employees.position',$employee) }}">@csrf @method('PUT')
<label class="form-label">Jabatan / Posisi</label>
<input name="position" value="{{ old('position',$employee->position) }}" class="form-control mb-3" placeholder="Mis. Petugas RO, Kasir Magang, Supervisor">
<button class="btn btn-primary w-100"><i class="ti ti-device-floppy"></i> Simpan Jabatan</button></form></div></div></div>
<div class="col-lg-8"><div class="card h-100"><div class="card-header"><h3 class="card-title">Kinerja Periode {{ tgl_id($from) }} — {{ tgl_id($to) }}</h3></div><div class="card-body">
<form method="get" class="row g-3 align-items-end toolbar-form mb-3">
<div class="col-md-4"><label class="form-label">Dari</label><input type="date" name="from" value="{{ $from }}" class="form-control"></div>
<div class="col-md-4"><label class="form-label">Sampai</label><input type="date" name="to" value="{{ $to }}" class="form-control"></div>
<div class="col-auto"><button class="btn btn-outline-primary"><i class="ti ti-filter"></i> Tampilkan</button></div></form>
<div class="row g-3 text-center">
<div class="col-4"><div class="stat-label">Transaksi Dilayani</div><div class="stat-value">{{ number_format($performance['transactions_count'],0,',','.') }}</div></div>
<div class="col-4"><div class="stat-label">Omzet Dilayani</div><div class="stat-value" style="font-size:1.15rem">{{ rupiah($performance['sales_total']) }}</div></div>
<div class="col-4"><div class="stat-label">Omzet Diterima</div><div class="stat-value" style="font-size:1.15rem">{{ rupiah($performance['received_total']) }}</div></div>
</div><div class="text-secondary small mt-3">Transaksi dilayani = transaksi yang dibuat karyawan ini (non-batal). Omzet diterima = pembayaran yang dicatat karyawan ini pada periode.</div>
</div></div></div></div>

<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-calendar-time me-2"></i>Jadwal Kerja Mingguan</h3></div>
<form method="post" action="{{ route('settings.employees.schedules',$employee) }}">@csrf @method('PUT')
<div class="table-responsive"><table class="table card-table align-middle"><thead><tr><th>Hari</th><th>Libur</th><th>Jam Mulai</th><th>Jam Selesai</th></tr></thead><tbody>
@foreach(\App\Models\WorkSchedule::DAYS as $day=>$label)@php $s=$schedules[$day]; @endphp<tr>
<td class="fw-semibold">{{ $label }}</td>
<td><label class="form-check form-switch mb-0"><input type="checkbox" name="schedules[{{ $day }}][is_off]" value="1" class="form-check-input" @checked(old("schedules.$day.is_off", $s?->is_off))><span class="form-check-label">Libur</span></label></td>
<td><input type="time" name="schedules[{{ $day }}][start_time]" value="{{ old("schedules.$day.start_time", $s?->start_time ? substr($s->start_time,0,5) : '') }}" class="form-control" style="min-width:120px"></td>
<td><input type="time" name="schedules[{{ $day }}][end_time]" value="{{ old("schedules.$day.end_time", $s?->end_time ? substr($s->end_time,0,5) : '') }}" class="form-control" style="min-width:120px"></td>
</tr>@endforeach
</tbody></table></div>
<div class="card-footer"><button class="btn btn-primary"><i class="ti ti-device-floppy"></i> Simpan Jadwal</button></div></form></div>

<div class="row row-cards">
<div class="col-lg-5"><div class="card"><div class="card-header"><h3 class="card-title"><i class="ti ti-star me-2"></i>Evaluasi Baru</h3></div><div class="card-body">
<form method="post" action="{{ route('settings.employees.evaluations.store',$employee) }}">@csrf
<div class="row g-3">
<div class="col-md-6"><label class="form-label required">Awal Periode</label><input type="date" name="period_start" value="{{ old('period_start', now()->startOfMonth()->toDateString()) }}" class="form-control" required></div>
<div class="col-md-6"><label class="form-label required">Akhir Periode</label><input type="date" name="period_end" value="{{ old('period_end', now()->endOfMonth()->toDateString()) }}" class="form-control" required></div>
<div class="col-md-6"><label class="form-label">Target Omzet Diterima (Rp)</label><input type="number" min="0" step="any" name="target_amount" value="{{ old('target_amount') }}" class="form-control" placeholder="5000000"></div>
<div class="col-md-6"><label class="form-label">Skor (0–100)</label><input type="number" min="0" max="100" step="0.5" name="score" value="{{ old('score') }}" class="form-control" placeholder="85"></div>
<div class="col-12"><label class="form-label">Catatan Evaluasi</label><textarea name="notes" rows="3" class="form-control" placeholder="Kelebihan, hal yang perlu ditingkatkan…">{{ old('notes') }}</textarea></div>
</div><button class="btn btn-primary w-100 mt-3"><i class="ti ti-plus"></i> Tambah Evaluasi</button></form>
</div></div></div>
<div class="col-lg-7"><div class="card"><div class="card-header"><h3 class="card-title">Riwayat Evaluasi</h3></div>
<div class="table-responsive"><table class="table card-table"><thead><tr><th>Periode</th><th>Target</th><th>Omzet Diterima</th><th>Capaian</th><th>Skor</th><th class="text-end">Aksi</th></tr></thead><tbody>
@forelse($evaluations as $row)@php $e=$row->evaluation; $p=$row->performance;
  $ach = $e->target_amount > 0 ? round($p['received_total'] / (float) $e->target_amount * 100, 1) : null; @endphp<tr>
<td class="text-nowrap">{{ tgl_id($e->period_start) }} — {{ tgl_id($e->period_end) }}
<div class="text-secondary small">{{ $p['transactions_count'] }} transaksi · oleh {{ $e->evaluator?->name ?: '-' }}</div>
@if($e->notes)<div class="small">{{ $e->notes }}</div>@endif</td>
<td class="money">{{ rupiah($e->target_amount) }}</td>
<td class="money fw-semibold">{{ rupiah($p['received_total']) }}</td>
<td>@if($ach===null)-@else<span class="badge {{ $ach>=100?'bg-green-lt text-green':($ach>=70?'bg-yellow-lt text-yellow':'bg-red-lt text-red') }}">{{ number_format($ach,1,',','.') }}%</span>@endif</td>
<td>{{ $e->score !== null ? rtrim(rtrim($e->score,'0'),'.') : '-' }}</td>
<td class="text-end"><form method="post" action="{{ route('settings.employees.evaluations.destroy',[$employee,$e]) }}" onsubmit="return confirm('Hapus evaluasi ini?')">
@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button></form></td></tr>
@empty<tr><td colspan="6"><div class="empty">Belum ada evaluasi.</div></td></tr>@endforelse
</tbody></table></div></div></div>
</div>
@endsection
