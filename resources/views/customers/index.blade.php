@extends('layouts.app')@section('title','Pelanggan')
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><div class="page-pretitle">Data pasien / pembeli</div><h2 class="page-title">Pelanggan</h2></div>
<div class="col-auto"><a href="{{ route('customers.create') }}" class="btn btn-primary"><i class="ti ti-plus"></i> Tambah Pelanggan</a></div></div></div>
<div class="card"><div class="card-header"><form class="w-100" method="get"><div class="input-icon" style="max-width:420px"><span class="input-icon-addon"><i class="ti ti-search"></i></span>
<input class="form-control" name="q" value="{{ $q }}" placeholder="Cari nama, no HP/WA, email…"></div></form></div>
<div class="table-responsive"><table class="table table-hover card-table"><thead><tr><th>Nama</th><th>No HP/WA</th><th>Email</th><th>Tanggal Lahir</th><th>Transaksi</th><th class="text-end">Aksi</th></tr></thead><tbody>
@forelse($customers as $c)<tr><td><a href="{{ route('customers.show',$c) }}" class="fw-semibold">{{ $c->name }}</a>@if($c->address)<div class="text-secondary small">{{ Str::limit($c->address,55) }}</div>@endif</td>
<td>{{ $c->phone ?: '-' }}</td><td>{{ $c->email ?: '-' }}</td><td>{{ tgl_id($c->birth_date) }}</td><td><span class="badge bg-blue-lt text-blue">{{ $c->transactions_count }}</span></td>
<td class="text-end text-nowrap">@if(auth()->user()->isAdmin())<a class="btn btn-sm btn-outline-primary" href="{{ route('customers.edit',$c) }}"><i class="ti ti-pencil"></i> Ubah</a>
<form method="post" action="{{ route('customers.destroy',$c) }}" class="d-inline" onsubmit="return confirm('Hapus pelanggan ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button></form>@else<span class="text-secondary small">Lihat saja</span>@endif</td></tr>
@empty<tr><td colspan="6"><div class="empty"><div class="empty-icon"><i class="ti ti-users"></i></div><div class="fw-semibold">Belum ada pelanggan</div><div>Tambahkan pelanggan pertama untuk mulai transaksi.</div></div></td></tr>@endforelse
</tbody></table></div>@if($customers->hasPages())<div class="card-footer d-flex justify-content-center">{{ $customers->links() }}</div>@endif</div>
@endsection
