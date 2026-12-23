<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title','Dashboard') — SIMO</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="16x16 32x32 64x64">
<link rel="apple-touch-icon" href="{{ asset('images/simo-icon-192.png') }}">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="theme-color" content="#5e6ad2">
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
      <h1 class="navbar-brand navbar-brand-autodark"><a href="{{ route('dashboard') }}" class="text-reset text-decoration-none"><span class="brand-mark"><img src="{{ asset('images/simo-logo.svg') }}" alt="Logo SIMO" width="36" height="36"></span>SIMO</a></h1>
      @php
        $groups = [
          ['label' => 'Utama', 'icon' => 'ti-home', 'items' => [
            ['dashboard', 'Dashboard', 'ti-layout-dashboard', ['dashboard']],
          ]],
          ['label' => 'Transaksi', 'icon' => 'ti-receipt', 'items' => [
            ['transactions.index', 'Daftar Transaksi', 'ti-list', ['transactions.index', 'transactions.show']],
            ['transactions.create', 'Buat Transaksi Baru', 'ti-plus', ['transactions.create']],
          ]],
          // Kasir (magang) HANYA Dashboard + Transaksi + Laporan Hari Ini.
          // Master Data, laporan lengkap/keuangan & Pengaturan khusus Admin
          // (petugas RO) — item admin di grup Laporan disembunyikan untuk
          // kasir lewat penanda true di elemen ke-5. Urutan: Laporan, lalu Pengaturan.
          ['label' => 'Master Data', 'icon' => 'ti-database', 'admin' => true, 'items' => [
            ['customers.index', 'Pelanggan', 'ti-users', ['customers.*']],
            ['eye-examinations.index', 'Rekam Medis', 'ti-eye', ['eye-examinations.*']],
            ['categories.index', 'Kategori', 'ti-tags', ['categories.*']],
            ['products.index', 'Produk & Stok', 'ti-package', ['products.*']],
            ['suppliers.index', 'Supplier', 'ti-truck', ['suppliers.*']],
            ['stock-opnames.index', 'Stok Opname', 'ti-clipboard-check', ['stock-opnames.*']],
          ]],
          ['label' => 'Laporan', 'icon' => 'ti-chart-bar', 'items' => [
            ['reports.today', 'Laporan Hari Ini', 'ti-calendar-stats', ['reports.today']],
            ['reports.index', 'Ringkasan Laporan', 'ti-chart-bar', ['reports.index'], true],
            ['reports.finance', 'Laporan Keuangan', 'ti-report-money', ['reports.finance'], true],
            ['reports.export', 'Export CSV', 'ti-file-spreadsheet', ['reports.export'], true],
          ]],
          ['label' => 'Pengaturan', 'icon' => 'ti-settings', 'admin' => true, 'items' => [
            ['settings.profile', 'Profil Usaha', 'ti-building-store', ['settings.profile']],
            ['settings.receipt', 'Pengaturan Struk', 'ti-receipt-2', ['settings.receipt']],
            ['settings.printer', 'Printer Bluetooth', 'ti-bluetooth', ['settings.printer']],
            ['settings.users.index', 'User Management', 'ti-users-group', ['settings.users.*']],
            ['settings.employees.index', 'Karyawan', 'ti-id-badge-2', ['settings.employees.*']],
            ['settings.update', 'Update Aplikasi', 'ti-cloud-download', ['settings.update']],
            ['settings.backup', 'Backup', 'ti-database-export', ['settings.backup']],
            ['settings.activity-logs', 'Log Sistem', 'ti-history', ['settings.activity-logs']],
          ]],
        ];
      @endphp
      @php
        $isAdmin = auth()->user()?->isAdmin();
        $groups = collect($groups)
          ->reject(fn($g) => ($g['admin'] ?? false) && !$isAdmin)
          ->map(function ($g) use ($isAdmin) {
              $g['items'] = collect($g['items'])->reject(fn($i) => ($i[4] ?? false) && !$isAdmin)->values()->all();
              return $g;
          })->all();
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
      <div class="dropdown ms-auto">
        <a href="#" class="bell-btn" data-bs-toggle="dropdown" aria-label="Peringatan stok menipis" title="Peringatan stok menipis">
          <i class="ti ti-bell"></i>
          @if(($lowStockCount ?? 0) > 0)<span class="bell-badge">{{ $lowStockCount }}</span>@endif
        </a>
        <div class="dropdown-menu dropdown-menu-end bell-menu">
          <div class="dropdown-header d-flex justify-content-between align-items-center">
            <span>Stok Menipis (&lt; 5)</span>
            @if(($lowStockCount ?? 0) > 0)<span class="badge bg-red-lt text-red">{{ $lowStockCount }} produk</span>@endif
          </div>
          @forelse(($lowStockProducts ?? collect())->take(10) as $lp)
          <div class="dropdown-item bell-item">
            <div class="flex-grow-1 min-w-0">
              <div class="fw-semibold text-truncate">{{ $lp->name }}</div>
              <div class="text-secondary small">{{ $lp->sku }} · {{ $lp->category_name }} · stok <strong class="text-red">{{ $lp->stock }} {{ $lp->unit }}</strong></div>
            </div>
            @if(auth()->user()?->isAdmin())
            <a href="{{ route('stock-opnames.create', ['product_id' => $lp->id]) }}" class="btn btn-sm btn-primary flex-shrink-0"><i class="ti ti-package-import"></i> Isi Stok</a>
            @endif
          </div>
          @empty
          <div class="dropdown-item text-secondary"><i class="ti ti-circle-check text-green me-2"></i>Semua stok aman (≥ 5).</div>
          @endforelse
          @if(($lowStockCount ?? 0) > 0 && !auth()->user()?->isAdmin())
          <div class="dropdown-item text-secondary small">Stok menipis? Laporkan ke Admin (petugas RO) untuk diisi.</div>
          @endif
          @if(($lowStockCount ?? 0) > 10 && auth()->user()?->isAdmin())
          <a class="dropdown-item text-center" href="{{ route('products.index') }}">Lihat semua produk…</a>
          @endif
        </div>
      </div>
      <div class="dropdown">
        <a href="#" class="d-flex align-items-center gap-2 text-reset text-decoration-none" data-bs-toggle="dropdown">
          <span class="avatar avatar-sm">{{ strtoupper(substr(auth()->user()->name,0,1)) }}</span>
          <span class="d-none d-xl-block lh-1"><span class="fw-semibold d-block">{{ auth()->user()->name }}</span><small class="text-secondary">{{ auth()->user()->email }} · {{ auth()->user()->role_label }}</small></span>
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
