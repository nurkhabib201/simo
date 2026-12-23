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
  <div class="sidebar-scrim" id="sidebar-scrim" hidden></div>
  <aside class="navbar navbar-vertical simo-sidebar" id="simo-sidebar">
    <div class="container-fluid sidebar-inner">
      <h1 class="navbar-brand navbar-brand-autodark"><a href="{{ route('dashboard') }}" class="text-reset text-decoration-none"><span class="brand-mark"><i class="ti ti-eyeglass"></i></span>SIMO</a></h1>
      @php
        $groups = [
          ['label' => 'Utama', 'icon' => 'ti-home', 'items' => [
            ['dashboard', 'Dashboard', 'ti-layout-dashboard', ['dashboard']],
          ]],
          ['label' => 'Transaksi', 'icon' => 'ti-receipt', 'items' => [
            ['transactions.index', 'Daftar Transaksi', 'ti-list', ['transactions.index', 'transactions.show']],
            ['transactions.create', 'Buat Transaksi Baru', 'ti-plus', ['transactions.create']],
          ]],
          ['label' => 'Master Data', 'icon' => 'ti-database', 'items' => [
            ['customers.index', 'Pelanggan', 'ti-users', ['customers.*']],
            ['products.index', 'Produk & Stok', 'ti-package', ['products.*']],
          ]],
          ['label' => 'Laporan', 'icon' => 'ti-chart-bar', 'items' => [
            ['reports.index', 'Ringkasan Laporan', 'ti-chart-bar', ['reports.index']],
            ['reports.export', 'Export CSV', 'ti-file-spreadsheet', ['reports.export']],
          ]],
        ];
      @endphp
      <nav class="sidebar-nav" aria-label="Menu utama">
        @foreach($groups as $group)
          @php $groupActive = collect($group['items'])->contains(fn($item) => request()->routeIs(...$item[3])); @endphp
          <div class="nav-group {{ $groupActive ? 'open' : '' }}">
            <button type="button" class="nav-group-toggle" aria-expanded="{{ $groupActive ? 'true' : 'false' }}">
              <span class="nav-link-icon"><i class="ti {{ $group['icon'] }}"></i></span>
              <span class="nav-group-label">{{ $group['label'] }}</span>
              <i class="ti ti-chevron-down nav-group-chevron"></i>
            </button>
            <ul class="navbar-nav nav-group-items">
              @foreach($group['items'] as [$route, $label, $icon, $patterns])
              <li class="nav-item"><a class="nav-link {{ request()->routeIs(...$patterns) ? 'active' : '' }}" href="{{ route($route) }}">
                <span class="nav-link-icon"><i class="ti {{ $icon }}"></i></span><span class="nav-link-title">{{ $label }}</span></a></li>
              @endforeach
            </ul>
          </div>
        @endforeach
      </nav>
      <div class="mt-auto px-3 pb-3 pt-3">
        <div class="card" style="background:rgba(94,106,210,.07);box-shadow:none"><div class="card-body p-3">
          <div class="fw-semibold small">Sistem Informasi Manajemen Optikal</div>
          <div class="text-secondary small mt-1">Transaksi kacamata, resep, stok, dan laporan dalam satu tempat.</div>
          <a href="{{ route('transactions.create') }}" class="btn btn-primary btn-sm w-100 mt-3"><i class="ti ti-plus"></i> Transaksi Baru</a>
        </div></div>
      </div>
    </div>
  </aside>
  <div class="page-wrapper">
    <header class="topbar"><div class="container-fluid simo-container"><div class="d-flex align-items-center gap-3 py-2">
      <button type="button" class="burger-btn" id="burger-btn" aria-label="Buka/tutup menu" aria-expanded="true"><i class="ti ti-menu-2"></i></button>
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
    <div class="page-body"><div class="container-fluid simo-container">
      @if(session('success'))<div class="alert alert-success alert-dismissible" role="alert"><i class="ti ti-circle-check me-2"></i>{{ session('success') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>@endif
      @if(session('error'))<div class="alert alert-danger alert-dismissible" role="alert"><i class="ti ti-alert-circle me-2"></i>{{ session('error') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>@endif
      @if($errors->any())<div class="alert alert-danger"><div class="fw-semibold mb-1"><i class="ti ti-alert-circle me-2"></i>Periksa kembali isian berikut:</div><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
      @yield('content')
      <footer class="text-secondary small text-center py-4">SIMO — Sistem Informasi Manajemen Optikal</footer>
    </div></div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0-beta21/dist/js/tabler.min.js"></script>
<script>
(function () {
  var groups = Array.prototype.slice.call(document.querySelectorAll('.nav-group'));
  groups.forEach(function (group) {
    var toggle = group.querySelector('.nav-group-toggle');
    toggle.addEventListener('click', function () {
      var wasOpen = group.classList.contains('open');
      groups.forEach(function (g) {
        g.classList.remove('open');
        g.querySelector('.nav-group-toggle').setAttribute('aria-expanded', 'false');
      });
      if (!wasOpen) {
        group.classList.add('open');
        toggle.setAttribute('aria-expanded', 'true');
      }
    });
  });
  var burger = document.getElementById('burger-btn');
  var scrim = document.getElementById('sidebar-scrim');
  var desktop = window.matchMedia('(min-width: 992px)');
  function syncBurger() {
    var expanded = desktop.matches
      ? !document.body.classList.contains('sidebar-collapsed')
      : document.body.classList.contains('sidebar-open');
    burger.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    scrim.hidden = !(document.body.classList.contains('sidebar-open') && !desktop.matches);
  }
  burger.addEventListener('click', function () {
    if (desktop.matches) {
      document.body.classList.toggle('sidebar-collapsed');
      document.body.classList.remove('sidebar-open');
    } else {
      document.body.classList.toggle('sidebar-open');
      document.body.classList.remove('sidebar-collapsed');
    }
    syncBurger();
  });
  scrim.addEventListener('click', function () {
    document.body.classList.remove('sidebar-open');
    syncBurger();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { document.body.classList.remove('sidebar-open'); syncBurger(); }
  });
  var onBreakpointChange = function () {
    document.body.classList.remove('sidebar-open', 'sidebar-collapsed');
    syncBurger();
  };
  if (desktop.addEventListener) desktop.addEventListener('change', onBreakpointChange);
  else if (desktop.addListener) desktop.addListener(onBreakpointChange);
  syncBurger();
})();
</script>
@stack('scripts')
</body></html>
