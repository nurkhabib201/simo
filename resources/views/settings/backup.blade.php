@extends('layouts.app')@section('title','Backup')
@section('content')
<div class="page-header"><div class="page-pretitle">Pengaturan</div><h2 class="page-title">Backup & Restore Data</h2>
<div class="text-secondary mt-1">Unduh seluruh data utama sebagai file JSON, atau pulihkan dari file backup SIMO.</div></div>
<div class="row row-cards">
<div class="col-lg-6"><div class="card h-100"><div class="card-header"><h3 class="card-title"><i class="ti ti-database-export me-2"></i>Backup (Download JSON)</h3></div>
<div class="card-body">
<p class="text-secondary">Berisi pelanggan, kategori, supplier, produk, transaksi + item + pembayaran, stok opname, dan pengaturan.</p>
<div class="row g-2 mb-3">@foreach($counts as $label=>$n)
<div class="col-4"><div class="border rounded p-2 text-center"><div class="fw-bold fs-3">{{ $n }}</div><div class="text-secondary small">{{ $label }}</div></div></div>
@endforeach</div>
@if(!empty($settings['last_backup_at']))
<div class="alert alert-info"><i class="ti ti-history me-2"></i>Backup terakhir: <strong>{{ tgl_id($settings['last_backup_at'], true) }} {{ \Carbon\Carbon::parse($settings['last_backup_at'])->format('H:i') }}</strong>{{ $settings['last_backup_by'] ? ' oleh '.$settings['last_backup_by'] : '' }}.</div>
@else
<div class="alert alert-warning"><i class="ti ti-alert-triangle me-2"></i>Belum pernah backup dari halaman ini. Disarankan backup berkala.</div>
@endif
<a href="{{ route('settings.backup.download') }}" class="btn btn-primary"><i class="ti ti-download"></i> Download Backup JSON</a>
</div></div></div>
<div class="col-lg-6"><div class="card h-100 border-danger"><div class="card-header"><h3 class="card-title"><i class="ti ti-database-import me-2"></i>Restore (Import JSON)</h3></div>
<div class="card-body">
<div class="alert alert-danger"><strong>Hati-hati:</strong> restore akan <strong>mengganti</strong> data utama saat ini dengan isi file backup. Akun login tidak ikut diganti. Disarankan download backup dulu sebelum restore.</div>
<form method="post" action="{{ route('settings.backup.restore') }}" enctype="multipart/form-data"
  onsubmit="return confirm('Yakin restore? Data utama saat ini akan diganti dengan isi file backup.')">
@csrf
<div class="mb-3"><label class="form-label required">File Backup SIMO (.json)</label>
<input type="file" name="backup_file" accept=".json,application/json" class="form-control @error('backup_file') is-invalid @enderror" required>
@error('backup_file')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<label class="form-check mb-3"><input type="checkbox" name="confirm" value="1" class="form-check-input @error('confirm') is-invalid @enderror" required>
<span class="form-check-label">Saya paham data saat ini akan diganti oleh isi file backup.</span>
@error('confirm')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</label>
<button class="btn btn-danger"><i class="ti ti-upload"></i> Restore Data</button>
</form>
</div></div></div>
</div>
@endsection
