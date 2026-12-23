@extends('layouts.app')@section('title','Supplier')
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><div class="page-pretitle">Master Data</div><h2 class="page-title">Supplier</h2>
<div class="text-secondary mt-1">Pemasok produk optik. Supplier yang masih dipakai produk tidak bisa dihapus.</div></div>
<div class="col-auto"><a href="{{ route('suppliers.create') }}" class="btn btn-primary"><i class="ti ti-plus"></i> Tambah Supplier</a></div></div></div>
<div class="card"><div class="card-header"><form method="get" class="row g-3 w-100 toolbar-form"><div class="col-md-5"><div class="input-icon"><span class="input-icon-addon"><i class="ti ti-search"></i></span>
<input class="form-control" name="q" value="{{ $q }}" placeholder="Cari nama, kontak, telepon, kota…"></div></div>
<div class="col-auto"><button class="btn btn-outline-primary"><i class="ti ti-filter"></i> Cari</button>
@if($q)<a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary">Reset</a>@endif</div></form></div>
<div class="table-responsive"><table class="table table-hover card-table"><thead><tr><th>Supplier</th><th>Kontak</th><th>Telepon / WA</th><th>Kota</th><th>Produk</th><th>Aktif</th><th class="text-end">Aksi</th></tr></thead><tbody>
@forelse($suppliers as $s)<tr><td><div class="fw-semibold">{{ $s->name }}</div><div class="text-secondary small">{{ $s->email ?: '' }}</div></td>
<td>{{ $s->contact_person ?: '-' }}</td><td>{{ $s->phone ?: '-' }}</td><td>{{ $s->city ?: '-' }}</td><td>{{ $s->products_count }}</td>
<td><span class="badge {{ $s->is_active ? 'bg-green-lt text-green' : 'bg-secondary-lt' }}">{{ $s->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('suppliers.edit',$s) }}"><i class="ti ti-pencil"></i> Ubah</a>
<form method="post" action="{{ route('suppliers.destroy',$s) }}" class="d-inline" onsubmit="return confirm('Hapus supplier {{ $s->name }}?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button></form></td></tr>
@empty<tr><td colspan="7"><div class="empty"><div class="empty-icon"><i class="ti ti-truck"></i></div><div class="fw-semibold">Supplier tidak ditemukan</div></div></td></tr>@endforelse
</tbody></table></div>@if($suppliers->hasPages())<div class="card-footer d-flex justify-content-center">{{ $suppliers->links() }}</div>@endif</div>
@endsection
