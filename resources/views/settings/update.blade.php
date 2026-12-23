@extends('layouts.app')@section('title','Update Aplikasi')
@section('content')
<div class="page-header"><div class="page-pretitle">Pengaturan</div><h2 class="page-title">Update Aplikasi</h2>
<div class="text-secondary mt-1">Cek dan pasang versi terbaru SIMO dari GitHub <strong>{{ $repo }}</strong>. Khusus Admin (petugas RO).</div></div>

@if(session('update_output'))
<div class="card mb-3"><div class="card-header"><h3 class="card-title">Hasil Update</h3></div>
<div class="card-body"><pre class="mb-0" style="white-space:pre-wrap">{{ session('update_output') }}</pre></div></div>
@endif

<div class="row row-cards">
<div class="col-lg-6"><div class="card h-100"><div class="card-header"><h3 class="card-title"><i class="ti ti-device-desktop me-2"></i>Versi Terpasang</h3></div>
<div class="card-body">
<dl class="row mb-0">
<dt class="col-5">Commit lokal</dt><dd class="col-7"><code>{{ $local['commit'] ?? '—' }}</code></dd>
<dt class="col-5">Branch</dt><dd class="col-7">{{ $local['branch'] ?? '—' }}</dd>
<dt class="col-5">Repo git</dt><dd class="col-7">{{ $local['is_git'] ? 'Ya' : 'Tidak (instalasi ZIP/manual)' }}</dd>
<dt class="col-5">Perubahan lokal</dt><dd class="col-7">
@if(!$local['is_git'])<span class="text-secondary">—</span>
@elseif($local['dirty'])<span class="badge bg-red-lt text-red">Ada {{ count($local['dirty_files']) }} file berubah</span>
<div class="text-secondary small mt-1">{{ implode(', ', array_slice($local['dirty_files'],0,8)) }}</div>
@else<span class="badge bg-green-lt text-green">Bersih</span>@endif</dd>
</dl>
</div></div></div>

<div class="col-lg-6"><div class="card h-100"><div class="card-header"><h3 class="card-title"><i class="ti ti-brand-github me-2"></i>Versi di GitHub</h3></div>
<div class="card-body">
@if($remoteError)
<div class="alert alert-warning"><i class="ti ti-alert-triangle me-2"></i>{{ $remoteError }}</div>
@elseif($remote)
<dl class="row">
<dt class="col-5">Commit terbaru</dt><dd class="col-7"><a href="{{ $remote['url'] }}" target="_blank" rel="noopener"><code>{{ $remote['sha_short'] }}</code></a></dd>
<dt class="col-5">Pesan</dt><dd class="col-7">{{ $remote['message'] }}</dd>
<dt class="col-5">Tanggal</dt><dd class="col-7">{{ $remote['date'] ? \Carbon\Carbon::parse($remote['date'])->timezone(config('app.timezone'))->format('d M Y H:i') : '—' }}</dd>
</dl>
@if($updateAvailable === true)
<div class="alert alert-info"><i class="ti ti-sparkles me-2"></i><strong>Ada update tersedia.</strong> Backup dulu, lalu klik Update Sekarang.</div>
@elseif($updateAvailable === false)
<div class="alert alert-success"><i class="ti ti-circle-check me-2"></i>Sudah versi terbaru, tidak ada update.</div>
@endif
@else
<p class="text-secondary">Klik <strong>Cek Update</strong> untuk membandingkan versi terpasang dengan commit terbaru di GitHub.</p>
@endif
<div class="d-flex gap-3 flex-wrap">
<a href="{{ route('settings.update', ['check'=>1]) }}" class="btn"><i class="ti ti-refresh"></i> Cek Update</a>
<a href="https://github.com/{{ $repo }}" target="_blank" rel="noopener" class="btn btn-ghost"><i class="ti ti-external-link"></i> Buka GitHub</a>
</div>
</div></div></div>
</div>

<div class="card mt-3 border-primary"><div class="card-header"><h3 class="card-title"><i class="ti ti-cloud-download me-2"></i>Update Sekarang</h3></div>
<div class="card-body">
<p class="text-secondary">Update menjalankan <code>git pull origin main</code>, lalu <code>php artisan migrate --force</code> dan clear cache.
Data transaksi &amp; pengaturan di database tidak dihapus. Bila ada perubahan file lokal, update otomatis <strong>dibatalkan</strong> agar tidak menimpa perubahan Anda.</p>
<form method="post" action="{{ route('settings.update.run') }}"
  onsubmit="return confirm('Update aplikasi dari GitHub sekarang? Pastikan backup sudah dibuat.')">
@csrf
<label class="form-check mb-3">
<input type="checkbox" name="confirm" value="1" class="form-check-input @error('confirm') is-invalid @enderror" required>
<span class="form-check-label">Saya sudah backup data (Pengaturan → Backup) dan siap update.</span>
@error('confirm')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror</label>
<button class="btn btn-primary"><i class="ti ti-cloud-download"></i> Update Sekarang</button>
</form>
</div></div>
@endsection
