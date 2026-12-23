@extends('layouts.app')@section('title','Stok Opname')
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><div class="page-pretitle">Master Data</div><h2 class="page-title">Stok Opname</h2>
<div class="text-secondary mt-1">Satu-satunya cara mengubah stok produk: sesuaikan stok sistem dengan stok fisik, riwayatnya tercatat di sini.</div></div>
<div class="col-auto"><a href="{{ route('stock-opnames.create') }}" class="btn btn-primary"><i class="ti ti-plus"></i> Opname Baru</a></div></div></div>
@if($lowStock->isNotEmpty())
<div class="alert alert-warning"><div class="fw-semibold mb-2"><i class="ti ti-alert-triangle me-2"></i>{{ $lowStock->count() }} produk stoknya kurang dari 5, perlu diisi lagi:</div>
<div class="d-flex flex-wrap gap-2">@foreach($lowStock as $lp)
<span class="badge bg-orange-lt text-orange py-2 px-3">{{ $lp->name }} · stok {{ $lp->stock }} {{ $lp->unit }}
<a href="{{ route('stock-opnames.create', ['product_id'=>$lp->id]) }}" class="ms-2 fw-bold">Isi Stok</a></span>
@endforeach</div></div>
@endif
<div class="card"><div class="card-header"><form method="get" class="row g-3 w-100 toolbar-form"><div class="col-md-5"><div class="input-icon"><span class="input-icon-addon"><i class="ti ti-search"></i></span>
<input class="form-control" name="q" value="{{ $q }}" placeholder="Cari produk / SKU…"></div></div>
<div class="col-auto"><button class="btn btn-outline-primary"><i class="ti ti-filter"></i> Cari</button>
@if($q)<a href="{{ route('stock-opnames.index') }}" class="btn btn-outline-secondary">Reset</a>@endif</div></form></div>
<div class="table-responsive"><table class="table table-hover card-table"><thead><tr><th>Tanggal</th><th>Produk</th><th>Stok Sistem</th><th>Stok Fisik</th><th>Selisih</th><th>Alasan</th><th>Catatan</th><th>Oleh</th></tr></thead><tbody>
@forelse($opnames as $o)<tr><td>{{ tgl_id($o->opname_date) }}</td>
<td><div class="fw-semibold">{{ $o->product?->name }}</div><div class="text-secondary small">{{ $o->product?->sku }}</div></td>
<td>{{ $o->system_stock }}</td><td class="fw-semibold">{{ $o->physical_stock }}</td>
<td><span class="badge {{ $o->difference > 0 ? 'bg-green-lt text-green' : ($o->difference < 0 ? 'bg-red-lt text-red' : 'bg-secondary-lt') }}">{{ $o->difference > 0 ? '+' : '' }}{{ $o->difference }}</span></td>
<td>{{ $o->reason_label }}</td><td class="text-secondary">{{ $o->notes ?: '-' }}</td><td>{{ $o->user?->name ?: '-' }}</td></tr>
@empty<tr><td colspan="8"><div class="empty"><div class="empty-icon"><i class="ti ti-clipboard-check"></i></div><div class="fw-semibold">Belum ada riwayat stok opname</div></div></td></tr>@endforelse
</tbody></table></div>@if($opnames->hasPages())<div class="card-footer d-flex justify-content-center">{{ $opnames->links() }}</div>@endif</div>
@endsection
