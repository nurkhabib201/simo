@extends('layouts.app')@section('title','User Management')
@section('content')
<div class="page-header"><div class="page-pretitle">Pengaturan</div><h2 class="page-title">User Management</h2>
<div class="text-secondary mt-1"><strong>Admin</strong> untuk petugas RO (akses penuh). <strong>Kasir</strong> untuk anak magang SMK/mahasiswa (hanya melayani transaksi &amp; pembayaran). Jadwal, jabatan &amp; evaluasi diatur di menu Karyawan.</div></div>
<div class="card">
<div class="card-header d-flex flex-wrap gap-3 align-items-center">
  <form method="get" class="d-flex flex-wrap gap-3 align-items-center flex-grow-1">
    <input class="form-control" style="max-width:320px" name="q" value="{{ request('q') }}" placeholder="Cari nama / email user…">
    <select class="form-select" style="width:auto" name="role">
      <option value="">Semua Role</option>
      <option value="admin" @selected(request('role')==='admin')>Admin (RO)</option>
      <option value="kasir" @selected(request('role')==='kasir')>Kasir (Magang)</option>
    </select>
    <button class="btn">Cari</button>
  </form>
  <a href="{{ route('settings.users.create') }}" class="btn btn-primary"><i class="ti ti-user-plus"></i> User Baru</a>
</div>
<div class="table-responsive"><table class="table card-table table-vcenter">
<thead><tr><th>Nama</th><th>Email</th><th>Jabatan</th><th>Role</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
<tbody>
@forelse($users as $u)
<tr>
  <td><span class="avatar avatar-sm me-2">{{ strtoupper(substr($u->name,0,1)) }}</span><strong>{{ $u->name }}</strong>
    @if($u->id===auth()->id())<span class="badge bg-blue-lt text-blue ms-1">Anda</span>@endif</td>
  <td>{{ $u->email }}</td>
  <td>{{ $u->position ?: '-' }}</td>
  <td>@if($u->isAdmin())<span class="badge bg-purple-lt text-purple"><i class="ti ti-shield-check me-1"></i>Admin · Petugas RO</span>
      @else<span class="badge bg-azure-lt text-azure"><i class="ti ti-cash-register me-1"></i>Kasir · Magang</span>@endif</td>
  <td>@if($u->is_active)<span class="badge bg-green-lt text-green">Aktif</span>@else<span class="badge bg-red-lt text-red">Nonaktif</span>@endif</td>
  <td class="text-end"><span class="d-inline-flex gap-2">
    <a href="{{ route('settings.users.edit',$u) }}" class="btn btn-sm"><i class="ti ti-pencil"></i> Edit</a>
    @if($u->id!==auth()->id())
    <form method="post" action="{{ route('settings.users.destroy',$u) }}" onsubmit="return confirm('Hapus user {{ $u->name }}?')">@csrf @method('DELETE')
      <button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i> Hapus</button></form>
    @endif
  </span></td>
</tr>
@empty
<tr><td colspan="6"><div class="empty">User tidak ditemukan.</div></td></tr>
@endforelse
</tbody></table></div>
@if($users->hasPages())<div class="card-footer">{{ $users->links() }}</div>@endif
</div>
@endsection
