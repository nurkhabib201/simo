<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title','Dashboard') — SIMO</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0-beta21/dist/css/tabler.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.31.0/dist/tabler-icons.min.css">
<link rel="stylesheet" href="{{ asset('css/simo.css') }}">
@stack('styles')
</head>
<body>
<div class="page">
  <aside class="navbar navbar-vertical navbar-expand-lg">
    <div class="container-fluid">
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-menu"><span class="navbar-toggler-icon"></span></button>
      <h1 class="navbar-brand navbar-brand-autodark"><a href="{{ route('dashboard') }}" class="text-reset text-decoration-none"><span class="brand-mark"><i class="ti ti-eyeglass"></i></span>SIMO</a></h1>
      <div class="collapse navbar-collapse" id="sidebar-menu">
        <ul class="navbar-nav pt-lg-3">
          @php $nav=[['dashboard','Dashboard','ti-layout-dashboard'],['transactions.index','Transaksi','ti-receipt'],['customers.index','Pelanggan','ti-users'],['products.index','Produk & Stok','ti-package'],['reports.index','Laporan','ti-chart-bar']]; @endphp
          @foreach($nav as [$route,$label,$icon])
          <li class="nav-item"><a class="nav-link {{ request()->routeIs(str_replace('.index','.*',$route)) || request()->routeIs($route) ? 'active' : '' }}" href="{{ route($route) }}">
            <span class="nav-link-icon"><i class="ti {{ $icon }}"></i></span><span class="nav-link-title">{{ $label }}</span></a></li>
          @endforeach
        </ul>
        <div class="mt-auto px-3 pb-3 d-none d-lg-block">
          <div class="card" style="background:rgba(94,106,210,.07);box-shadow:none"><div class="card-body p-3">
            <div class="fw-semibold small">Sistem Informasi Manajemen Optikal</div>
            <div class="text-secondary small mt-1">Transaksi kacamata, resep, stok, dan laporan dalam satu tempat.</div>
            <a href="{{ route('transactions.create') }}" class="btn btn-primary btn-sm w-100 mt-3"><i class="ti ti-plus"></i> Transaksi Baru</a>
          </div></div>
        </div>
      </div>
    </div>
  </aside>
  <div class="page-wrapper">
    <header class="topbar"><div class="container-xl"><div class="d-flex align-items-center gap-3 py-2">
      <form class="flex-grow-1" method="get" action="{{ route('transactions.index') }}" style="max-width:440px">
        <div class="input-icon"><span class="input-icon-addon"><i class="ti ti-search"></i></span>
        <input class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari kode transaksi, pelanggan, no HP…"></div>
      </form>
      <a href="{{ route('transactions.create') }}" class="btn btn-primary d-none d-md-inline-flex"><i class="ti ti-plus"></i> Transaksi Baru</a>
      <div class="dropdown ms-auto">
        <a href="#" class="d-flex align-items-center gap-2 text-reset text-decoration-none" data-bs-toggle="dropdown">
          <span class="avatar avatar-sm">{{ strtoupper(substr(auth()->user()->name,0,1)) }}</span>
          <span class="d-none d-xl-block lh-1"><span class="fw-semibold d-block">{{ auth()->user()->name }}</span><small class="text-secondary">{{ auth()->user()->email }}</small></span>
          <i class="ti ti-chevron-down text-secondary"></i></a>
        <div class="dropdown-menu dropdown-menu-end">
          <a class="dropdown-item" href="{{ route('dashboard') }}"><i class="ti ti-layout-dashboard me-2"></i>Dashboard</a>
          <div class="dropdown-divider"></div>
          <form method="post" action="{{ route('logout') }}">@csrf<button class="dropdown-item text-danger"><i class="ti ti-logout me-2"></i>Keluar</button></form>
        </div>
      </div>
    </div></div></header>
    <div class="page-body"><div class="container-xl">
      @if(session('success'))<div class="alert alert-success alert-dismissible" role="alert"><i class="ti ti-circle-check me-2"></i>{{ session('success') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>@endif
      @if(session('error'))<div class="alert alert-danger alert-dismissible" role="alert"><i class="ti ti-alert-circle me-2"></i>{{ session('error') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>@endif
      @if($errors->any())<div class="alert alert-danger"><div class="fw-semibold mb-1"><i class="ti ti-alert-circle me-2"></i>Periksa kembali isian berikut:</div><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
      @yield('content')
      <footer class="text-secondary small text-center py-4">SIMO — Sistem Informasi Manajemen Optikal</footer>
    </div></div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0-beta21/dist/js/tabler.min.js"></script>
@stack('scripts')
</body></html>
