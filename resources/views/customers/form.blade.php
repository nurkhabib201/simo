@extends('layouts.app')@section('title', $customer->exists ? 'Ubah Pelanggan' : 'Tambah Pelanggan')
@section('content')
<div class="page-header"><div class="page-pretitle">Pelanggan</div><h2 class="page-title">{{ $customer->exists ? 'Ubah Pelanggan' : 'Tambah Pelanggan' }}</h2></div>
<div class="card"><form method="post" action="{{ $customer->exists ? route('customers.update',$customer) : route('customers.store') }}">@csrf @if($customer->exists)@method('PUT')@endif
<div class="card-body"><div class="row g-3">
<div class="col-md-6"><label class="form-label required">Nama Lengkap</label><input name="name" value="{{ old('name',$customer->name) }}" class="form-control @error('name') is-invalid @enderror" required>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="col-md-6"><label class="form-label">No HP / WhatsApp</label><input name="phone" value="{{ old('phone',$customer->phone) }}" class="form-control" placeholder="08xxxxxxxxxx"></div>
<div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email',$customer->email) }}" class="form-control @error('email') is-invalid @enderror">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="col-md-6"><label class="form-label">Tanggal Lahir</label><input type="date" name="birth_date" value="{{ old('birth_date', optional($customer->birth_date)->format('Y-m-d')) }}" class="form-control"></div>
<div class="col-12"><label class="form-label">Alamat</label><textarea name="address" rows="2" class="form-control">{{ old('address',$customer->address) }}</textarea></div>
<div class="col-12"><label class="form-label">Catatan</label><textarea name="notes" rows="2" class="form-control" placeholder="Mis. alergi bahan frame, kontrol berikutnya…">{{ old('notes',$customer->notes) }}</textarea></div>
</div></div><div class="card-footer d-flex gap-2"><button class="btn btn-primary"><i class="ti ti-device-floppy"></i> Simpan</button><a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">Batal</a></div>
</form></div>@endsection
