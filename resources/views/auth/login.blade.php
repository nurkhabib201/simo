<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk — SIMO</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="16x16 32x32 64x64">
<link rel="apple-touch-icon" href="{{ asset('images/simo-icon-192.png') }}">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="theme-color" content="#5e6ad2">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0-beta21/dist/css/tabler.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.31.0/dist/tabler-icons.min.css">
<link rel="stylesheet" href="{{ asset('css/simo.css') }}"></head>
<body><div class="login-wrap"><div class="login-card">
  <div class="text-center mb-4"><span class="brand-mark brand-mark-lg"><img src="{{ asset('images/simo-logo.svg') }}" alt="Logo SIMO" width="56" height="56"></span>
  <h1 class="mt-3 mb-1" style="font-weight:750;letter-spacing:-.03em">SIMO</h1>
  <p class="text-secondary mb-0">Sistem Informasi Manajemen Optikal</p></div>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
  <form method="post" action="{{ route('login.store') }}">@csrf
    <div class="mb-3"><label class="form-label">Email</label>
      <input type="email" name="email" value="{{ old('email','admin@simo.test') }}" class="form-control" required autofocus placeholder="admin@simo.test"></div>
    <div class="mb-3"><label class="form-label">Kata Sandi</label>
      <input type="password" name="password" class="form-control" required placeholder="••••••••"></div>
    <label class="form-check mb-4"><input type="checkbox" name="remember" value="1" class="form-check-input"><span class="form-check-label">Ingat saya</span></label>
    <button class="btn btn-primary w-100 py-2">Masuk <i class="ti ti-arrow-right ms-1"></i></button>
  </form>
  <div class="mt-4">
    <div class="text-secondary small text-center mb-2">Akun demo — klik untuk mengisi otomatis:</div>
    <div class="d-grid gap-2">
      <button type="button" class="btn btn-outline-primary demo-account" data-email="admin@simo.test" data-password="password">
        <i class="ti ti-shield-check me-1"></i> Admin (Petugas RO) — admin@simo.test / password</button>
      <button type="button" class="btn btn-outline-secondary demo-account" data-email="kasir@simo.test" data-password="password">
        <i class="ti ti-cash-register me-1"></i> Kasir (Magang SMK/Mahasiswa) — kasir@simo.test / password</button>
    </div>
    <div class="text-secondary small text-center mt-2">Admin akses penuh, Kasir akses terbatas.</div>
  </div>
  <script>
  document.querySelectorAll('.demo-account').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelector('input[name=email]').value = btn.dataset.email;
      document.querySelector('input[name=password]').value = btn.dataset.password;
      document.querySelector('input[name=password]').focus();
    });
  });
  </script>
</div></div></body></html>
