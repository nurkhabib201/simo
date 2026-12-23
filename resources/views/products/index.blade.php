@extends('layouts.app')@section('title','Produk & Stok')
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><div class="page-pretitle">Frame, lensa, softlens, aksesori</div><h2 class="page-title">Produk & Stok</h2></div>
<div class="col-auto"><a href="{{ route('products.create') }}" class="btn btn-primary"><i class="ti ti-plus"></i> Tambah Produk</a></div></div></div>
<div class="card"><div class="card-header"><form method="get" class="row g-3 w-100 toolbar-form"><div class="col-md-5"><div class="input-icon"><span class="input-icon-addon"><i class="ti ti-search"></i></span>
<input class="form-control" name="q" value="{{ $q }}" placeholder="Cari nama, SKU, merek…"></div></div>
<div class="col-md-3"><select name="category" class="form-select"><option value="">Semua Kategori</option>
@foreach(\App\Models\Product::CATEGORIES as $k=>$v)<option value="{{ $k }}" @selected($category===$k)>{{ $v }}</option>@endforeach</select></div>
<div class="col-auto"><button class="btn btn-outline-primary"><i class="ti ti-filter"></i> Filter</button>
@if($q||$category)<a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Reset</a>@endif</div></form></div>
<div class="table-responsive"><table class="table table-hover card-table"><thead><tr><th>Produk</th><th>Kategori</th><th>Harga Beli</th><th>Harga Jual</th><th>Stok</th><th>Aktif</th><th class="text-end">Aksi</th></tr></thead><tbody>
@forelse($products as $p)<tr><td><div class="fw-semibold">{{ $p->name }}</div><div class="text-secondary small">{{ $p->sku }}{{ $p->brand ? ' · '.$p->brand : '' }}</div></td>
<td><span class="badge bg-indigo-lt text-indigo">{{ status_label($p->category) }}</span></td>
<td class="money">{{ rupiah($p->purchase_price) }}</td><td class="money fw-semibold">{{ rupiah($p->selling_price) }}</td>
<td><span class="badge {{ $p->stock<=0?'bg-red-lt text-red':($p->is_low_stock?'bg-orange-lt text-orange':'bg-green-lt text-green') }}">{{ $p->stock }} {{ $p->unit }}</span>
@if($p->is_low_stock)<div class="small text-orange mt-1">Min. {{ $p->min_stock }}</div>@endif</td>
<td>{{ $p->is_active ? 'Ya' : 'Tidak' }}</td>
<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('products.edit',$p) }}"><i class="ti ti-pencil"></i> Ubah</a>
<form method="post" action="{{ route('products.destroy',$p) }}" class="d-inline" onsubmit="return confirm('Hapus produk ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button></form></td></tr>
@empty<tr><td colspan="7"><div class="empty"><div class="empty-icon"><i class="ti ti-package"></i></div><div class="fw-semibold">Produk tidak ditemukan</div></div></td></tr>@endforelse
</tbody></table></div>@if($products->hasPages())<div class="card-footer d-flex justify-content-center">{{ $products->links() }}</div>@endif</div>
@endsection
