@extends('layouts.app')@section('title', $user->exists ? 'Edit User' : 'User Baru')
@section('content')
<div class="page-header"><div class="page-pretitle">Pengaturan · User Management</div>
<h2 class="page-title">{{ $user->exists ? 'Edit User' : 'User Baru' }}</h2></div>
<div class="card" style="max-width:720px"><div class="card-body">
<form method="post" action="{{ $user->exists ? route('settings.users.update',$user) : route('settings.users.store') }}">
@csrf @if($user->exists)@method('PUT')@endif
<div class="mb-3"><label class="form-label required">Nama</label>
<input class="form-control @error('name') is-invalid @enderror" name="name" value="{{ old('name',$user->name) }}" placeholder="Mis. Nadia (Magang SMK)" required>
@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="mb-3"><label class="form-label required">Email (untuk login)</label>
<input class="form-control @error('email') is-invalid @enderror" name="email" type="email" value="{{ old('email',$user->email) }}" placeholder="nama@simo.test" required>
@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="mb-3"><label class="form-label">Jabatan</label>
<input class="form-control @error('position') is-invalid @enderror" name="position" value="{{ old('position',$user->position) }}" placeholder="Mis. Petugas RO, Kasir Magang, Supervisor">
@error('position')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="row g-3">
<div class="col-md-6"><label class="form-label required">Role</label>
<select class="form-select @error('role') is-invalid @enderror" name="role" required>
  <option value="kasir" @selected(old('role',$user->role)==='kasir')>Kasir — Magang SMK/Mahasiswa (terbatas)</option>
  <option value="admin" @selected(old('role',$user->role)==='admin')>Admin — Petugas RO (akses penuh)</option>
</select>@error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
<div class="form-hint">Kasir hanya melayani transaksi: tidak bisa membuka master data, rekam medis, refund/batal, laporan, karyawan, dan pengaturan.</div></div>
<div class="col-md-6"><label class="form-label {{ $user->exists ? '' : 'required' }}">{{ $user->exists ? 'Password Baru (kosongkan bila tidak diganti)' : 'Password' }}</label>
<input class="form-control @error('password') is-invalid @enderror" name="password" type="password" autocomplete="new-password" placeholder="Minimal 6 karakter">
@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
</div>
<label class="form-check form-switch mt-3">
<input type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active',$user->is_active))>
<span class="form-check-label">User aktif (bisa login)</span></label>
<div class="d-flex gap-3 flex-wrap mt-4">
<button class="btn btn-primary"><i class="ti ti-device-floppy"></i> Simpan User</button>
<a href="{{ route('settings.users.index') }}" class="btn btn-ghost">Batal</a>
</div>
</form>
</div></div>
@endsection
