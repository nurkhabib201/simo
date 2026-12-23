@extends('layouts.app')@section('title', $category->exists ? 'Ubah Kategori' : 'Tambah Kategori')
@section('content')
<div class="page-header"><div class="page-pretitle">Master Data · Kategori</div><h2 class="page-title">{{ $category->exists ? 'Ubah Kategori' : 'Tambah Kategori' }}</h2></div>
<div class="card"><form method="post" action="{{ $category->exists ? route('categories.update',$category) : route('categories.store') }}">@csrf @if($category->exists)@method('PUT')@endif
<div class="card-body"><div class="row g-3">
<div class="col-md-6"><label class="form-label required">Nama Kategori</label><input name="name" value="{{ old('name',$category->name) }}" class="form-control @error('name') is-invalid @enderror" required placeholder="Frame">@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="col-12"><label class="form-label">Deskripsi</label><textarea name="description" rows="2" class="form-control" placeholder="Keterangan kategori…">{{ old('description',$category->description) }}</textarea></div>
<div class="col-12"><label class="form-check form-switch"><input type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active',$category->is_active))><span class="form-check-label">Kategori aktif (bisa dipilih di produk)</span></label></div>
</div></div><div class="card-footer d-flex gap-2"><button class="btn btn-primary"><i class="ti ti-device-floppy"></i> Simpan</button><a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">Batal</a></div>
</form></div>@endsection
