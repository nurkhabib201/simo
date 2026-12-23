@extends('layouts.app')@section('title', $supplier->exists ? 'Ubah Supplier' : 'Tambah Supplier')
@section('content')
<div class="page-header"><div class="page-pretitle">Master Data · Supplier</div><h2 class="page-title">{{ $supplier->exists ? 'Ubah Supplier' : 'Tambah Supplier' }}</h2></div>
<div class="card"><form method="post" action="{{ $supplier->exists ? route('suppliers.update',$supplier) : route('suppliers.store') }}">@csrf @if($supplier->exists)@method('PUT')@endif
<div class="card-body"><div class="row g-3">
<div class="col-md-6"><label class="form-label required">Nama Supplier</label><input name="name" value="{{ old('name',$supplier->name) }}" class="form-control @error('name') is-invalid @enderror" required placeholder="PT Optik Nusantara">@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="col-md-6"><label class="form-label">Kontak Person</label><input name="contact_person" value="{{ old('contact_person',$supplier->contact_person) }}" class="form-control" placeholder="Nama sales / PIC"></div>
<div class="col-md-4"><label class="form-label">Telepon / WhatsApp</label><input name="phone" value="{{ old('phone',$supplier->phone) }}" class="form-control" placeholder="08xxxxxxxxxx"></div>
<div class="col-md-4"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email',$supplier->email) }}" class="form-control @error('email') is-invalid @enderror" placeholder="sales@supplier.co.id">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="col-md-4"><label class="form-label">Kota</label><input name="city" value="{{ old('city',$supplier->city) }}" class="form-control" placeholder="Jakarta"></div>
<div class="col-12"><label class="form-label">Alamat</label><textarea name="address" rows="2" class="form-control">{{ old('address',$supplier->address) }}</textarea></div>
<div class="col-12"><label class="form-label">Catatan</label><textarea name="notes" rows="2" class="form-control" placeholder="Syarat pembayaran, jadwal kirim, dll">{{ old('notes',$supplier->notes) }}</textarea></div>
<div class="col-12"><label class="form-check form-switch"><input type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active',$supplier->is_active))><span class="form-check-label">Supplier aktif (bisa dipilih di produk)</span></label></div>
</div></div><div class="card-footer d-flex gap-2"><button class="btn btn-primary"><i class="ti ti-device-floppy"></i> Simpan</button><a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary">Batal</a></div>
</form></div>@endsection
