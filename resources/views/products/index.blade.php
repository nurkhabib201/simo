@extends('layouts.app')@section('title','Produk & Stok')
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><div class="page-pretitle">Master Data</div><h2 class="page-title">Produk & Stok</h2>
<div class="text-secondary mt-1">Kategori & supplier dari master data.@if(auth()->user()->isAdmin()) Stok diubah lewat <a href="{{ route('stock-opnames.index') }}">Stok Opname</a>, bukan diedit langsung.@endif</div></div>
@if(auth()->user()->isAdmin())<div class="col-auto d-flex gap-2 flex-wrap"><a href="{{ route('stock-opnames.create') }}" class="btn btn-outline-primary"><i class="ti ti-clipboard-check"></i> Stok Opname</a>
<a href="{{ route('products.create') }}" class="btn btn-primary"><i class="ti ti-plus"></i> Tambah Produk</a></div>@endif</div></div>
<div class="card"><div class="card-header"><form method="get" class="row g-3 w-100 toolbar-form"><div class="col-md-4"><div class="input-icon"><span class="input-icon-addon"><i class="ti ti-search"></i></span>
<input class="form-control" name="q" value="{{ $q }}" placeholder="Cari nama, SKU, merek…"></div></div>
<div class="col-md-3"><select name="category_id" class="form-select"><option value="">Semua Kategori</option>
@foreach($categories as $c)<option value="{{ $c->id }}" @selected((string)$category===(string)$c->id)>{{ $c->name }}</option>@endforeach</select></div>
<div class="col-md-3"><select name="supplier_id" class="form-select"><option value="">Semua Supplier</option>
@foreach($suppliers as $s)<option value="{{ $s->id }}" @selected((string)$supplier===(string)$s->id)>{{ $s->name }}</option>@endforeach</select></div>
<div class="col-auto"><button class="btn btn-outline-primary"><i class="ti ti-filter"></i> Filter</button>
@if($q||$category||$supplier)<a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Reset</a>@endif</div></form></div>
<div class="table-responsive"><table class="table table-hover card-table"><thead><tr><th>Produk</th><th>Kategori</th><th>Supplier</th><th>Harga Beli</th><th>Harga Jual</th><th>Margin</th><th>Stok</th><th>Aktif</th><th class="text-end">Aksi</th></tr></thead><tbody>
@forelse($products as $p)<tr><td><div class="fw-semibold">{{ $p->name }}</div><div class="text-secondary small">{{ $p->sku }}{{ $p->brand ? ' · '.$p->brand : '' }}</div></td>
<td><span class="badge bg-indigo-lt text-indigo">{{ $p->category_name }}</span></td>
<td class="text-secondary">{{ $p->supplier?->name ?: '-' }}</td>
<td class="money">{{ rupiah($p->purchase_price) }}</td><td class="money fw-semibold">{{ rupiah($p->selling_price) }}</td>
<td class="money {{ $p->margin < 0 ? 'text-red' : 'text-green' }}">{{ rupiah($p->margin) }}</td>
<td><span class="badge {{ $p->stock<=0?'bg-red-lt text-red':($p->is_low_stock?'bg-orange-lt text-orange':'bg-green-lt text-green') }}">{{ $p->stock }} {{ $p->unit }}</span>
@if($p->is_active && $p->is_low_stock)<div class="small text-orange mt-1"><i class="ti ti-alert-triangle"></i> Stok &lt; 5, perlu diisi
@if(auth()->user()->isAdmin())<a href="{{ route('stock-opnames.create', ['product_id'=>$p->id]) }}" class="fw-bold">Isi Stok</a>@endif</div>@endif</td>
<td>{{ $p->is_active ? 'Ya' : 'Tidak' }}</td>
<td class="text-end text-nowrap">@if(auth()->user()->isAdmin())<a class="btn btn-sm btn-outline-primary" href="{{ route('products.edit',$p) }}"><i class="ti ti-pencil"></i> Ubah</a>
<form method="post" action="{{ route('products.destroy',$p) }}" class="d-inline" onsubmit="return confirm('Hapus produk ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button></form>@else<span class="text-secondary small">Lihat saja</span>@endif</td></tr>
@empty<tr><td colspan="9"><div class="empty"><div class="empty-icon"><i class="ti ti-package"></i></div><div class="fw-semibold">Produk tidak ditemukan</div></div></td></tr>@endforelse
</tbody></table></div>@if($products->hasPages())<div class="card-footer d-flex justify-content-center">{{ $products->links() }}</div>@endif</div>
@endsection
