@extends('layouts.app')@section('title', $product->exists ? 'Ubah Produk' : 'Tambah Produk')
@section('content')
<div class="page-header"><div class="page-pretitle">Master Data · Produk & Stok</div><h2 class="page-title">{{ $product->exists ? 'Ubah Produk' : 'Tambah Produk' }}</h2></div>
<div class="card"><form method="post" action="{{ $product->exists ? route('products.update',$product) : route('products.store') }}">@csrf @if($product->exists)@method('PUT')@endif
<div class="card-body"><div class="row g-3">
<div class="col-md-4"><label class="form-label required">Kode / SKU</label><input name="sku" value="{{ old('sku',$product->sku) }}" class="form-control @error('sku') is-invalid @enderror" required placeholder="FRM-001">@error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="col-md-8"><label class="form-label required">Nama Produk</label><input name="name" value="{{ old('name',$product->name) }}" class="form-control" required placeholder="Frame Aviator Hitam"></div>
<div class="col-md-4"><label class="form-label">Merek</label><input name="brand" value="{{ old('brand',$product->brand) }}" class="form-control"></div>
<div class="col-md-4"><label class="form-label required">Kategori</label>
@include('partials.searchable-select', [
    'name' => 'category_id', 'required' => true,
    'selected' => old('category_id', $product->category_id),
    'placeholder' => 'Ketik nama kategori…',
    'options' => $categories->map(fn ($c) => [
        'value' => $c->id, 'label' => $c->name,
        'sub' => $c->is_active ? ($c->description ?: 'Kategori aktif') : 'Nonaktif',
        'search' => $c->name.' '.$c->description,
    ])->all(),
])
<div class="form-hint">Ketik untuk mencari. Belum ada? <a href="{{ route('categories.create') }}">Tambah kategori</a></div></div>
<div class="col-md-4"><label class="form-label">Supplier</label>
@include('partials.searchable-select', [
    'name' => 'supplier_id',
    'selected' => old('supplier_id', $product->supplier_id),
    'placeholder' => 'Ketik nama / kota / kontak supplier…',
    'options' => $suppliers->map(fn ($sup) => [
        'value' => $sup->id, 'label' => $sup->name,
        'sub' => trim(($sup->city ?: '').($sup->contact_person ? ' · '.$sup->contact_person : '').($sup->is_active ? '' : ' · nonaktif')),
        'search' => $sup->name.' '.$sup->city.' '.$sup->contact_person.' '.$sup->phone,
    ])->all(),
])
<div class="form-hint">Kosongkan (tombol &times;) bila tanpa supplier. Belum ada? <a href="{{ route('suppliers.create') }}">Tambah supplier</a></div></div>
<div class="col-md-3"><label class="form-label required">Harga Beli (Rp)</label><input type="number" min="0" step="any" name="purchase_price" value="{{ old('purchase_price',$product->purchase_price ?? 0) }}" class="form-control" required></div>
<div class="col-md-3"><label class="form-label required">Harga Jual (Rp)</label><input type="number" min="0" step="any" name="selling_price" value="{{ old('selling_price',$product->selling_price ?? 0) }}" class="form-control" required></div>
@if($product->exists)
<div class="col-md-3"><label class="form-label">Stok Saat Ini</label>
<input type="text" value="{{ $product->stock }} {{ $product->unit }}" class="form-control" readonly>
<div class="form-hint">Stok tidak diedit langsung. Ubah lewat <a href="{{ route('stock-opnames.create', ['product_id'=>$product->id]) }}">Stok Opname</a>.</div></div>
@else
<div class="col-md-3"><label class="form-label">Stok Awal</label><input type="number" min="0" name="initial_stock" value="{{ old('initial_stock',0) }}" class="form-control">
<div class="form-hint">Dicatat sebagai opname stok awal. Perubahan berikutnya lewat Stok Opname.</div></div>
@endif
<div class="col-md-3"><label class="form-label required">Stok Minimum</label><input type="number" min="0" name="min_stock" value="{{ old('min_stock',$product->min_stock ?? 3) }}" class="form-control" required></div>
<div class="col-md-3"><label class="form-label">Satuan</label><input name="unit" value="{{ old('unit',$product->unit ?: 'pcs') }}" class="form-control" placeholder="pcs / pasang / box"></div>
<div class="col-12"><label class="form-label">Deskripsi</label><textarea name="description" rows="2" class="form-control">{{ old('description',$product->description) }}</textarea></div>
<div class="col-12"><label class="form-check form-switch"><input type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active',$product->is_active))><span class="form-check-label">Produk aktif (bisa dijual)</span></label></div>
</div></div><div class="card-footer d-flex gap-2"><button class="btn btn-primary"><i class="ti ti-device-floppy"></i> Simpan</button><a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Batal</a></div>
</form></div>@endsection
