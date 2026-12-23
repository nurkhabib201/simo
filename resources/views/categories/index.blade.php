@extends('layouts.app')@section('title','Kategori')
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><div class="page-pretitle">Master Data</div><h2 class="page-title">Kategori Produk</h2>
<div class="text-secondary mt-1">Kategori dipakai di produk & stok. Kategori yang masih dipakai produk tidak bisa dihapus.</div></div>
<div class="col-auto"><a href="{{ route('categories.create') }}" class="btn btn-primary"><i class="ti ti-plus"></i> Tambah Kategori</a></div></div></div>
<div class="card"><div class="card-header"><form method="get" class="row g-3 w-100 toolbar-form"><div class="col-md-5"><div class="input-icon"><span class="input-icon-addon"><i class="ti ti-search"></i></span>
<input class="form-control" name="q" value="{{ $q }}" placeholder="Cari nama kategori…"></div></div>
<div class="col-auto"><button class="btn btn-outline-primary"><i class="ti ti-filter"></i> Cari</button>
@if($q)<a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">Reset</a>@endif</div></form></div>
<div class="table-responsive"><table class="table table-hover card-table"><thead><tr><th>Kategori</th><th>Deskripsi</th><th>Jumlah Produk</th><th>Aktif</th><th class="text-end">Aksi</th></tr></thead><tbody>
@forelse($categories as $c)<tr><td class="fw-semibold">{{ $c->name }} <span class="text-secondary small">({{ $c->slug }})</span></td>
<td class="text-secondary">{{ $c->description ?: '-' }}</td><td>{{ $c->products_count }}</td>
<td><span class="badge {{ $c->is_active ? 'bg-green-lt text-green' : 'bg-secondary-lt' }}">{{ $c->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('categories.edit',$c) }}"><i class="ti ti-pencil"></i> Ubah</a>
<form method="post" action="{{ route('categories.destroy',$c) }}" class="d-inline" onsubmit="return confirm('Hapus kategori {{ $c->name }}?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button></form></td></tr>
@empty<tr><td colspan="5"><div class="empty"><div class="empty-icon"><i class="ti ti-tags"></i></div><div class="fw-semibold">Kategori tidak ditemukan</div></div></td></tr>@endforelse
</tbody></table></div>@if($categories->hasPages())<div class="card-footer d-flex justify-content-center">{{ $categories->links() }}</div>@endif</div>
@endsection
