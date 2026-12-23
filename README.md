# SIMO — Sistem Informasi Manajemen Optikal

Aplikasi web untuk mengelola transaksi kacamata di toko optik: pelanggan/pasien, produk & stok
(frame, lensa, softlens, aksesori), transaksi lengkap dengan resep OD/OS, pembayaran DP/pelunasan,
status pengerjaan, cetak nota, dashboard statistik, dan laporan penjualan + export CSV.

Dibangun dengan **Laravel 12**, **MySQL**, dan **Tabler UI** dengan desain bersih terinspirasi
Linear + Apple (sidebar frosted, radius besar, border halus, shadow lembut, font Inter, aksen indigo).

## 🎮 Simulator Online

Mau coba-coba dulu tanpa install? Buka simulator interaktifnya di
**https://nurkhabib201.github.io/simo/** — dashboard, transaksi, resep OD/OS, stok, dan laporan
bisa diklik dan dicoba langsung di browser (data demo tersimpan di browser kamu).

## Akun Demo

| Email | Kata Sandi |
|---|---|
| `admin@simo.test` | `password` |

> Segera ganti kata sandi ini bila dipakai untuk toko sungguhan.

## Cara Install

### Prasyarat
- PHP 8.2+ (disarankan 8.3) dengan ekstensi: mbstring, xml, curl, zip, mysql (pdo_mysql), bcmath, intl, gd
- Composer 2
- MySQL 8 (atau MariaDB)

### Opsi A — Laragon / XAMPP (Windows)
1. Ekstrak ZIP ini ke folder web server, mis. `C:\laragon\www\simo` atau `C:\xampp\htdocs\simo`.
2. Nyalakan Apache/Nginx + MySQL dari Laragon/XAMPP.
3. Buat database bernama **`simo`** (lewat HeidiSQL/phpMyAdmin, atau SQL: `CREATE DATABASE simo;`).
4. Di folder project, salin `.env.example` menjadi `.env`, lalu sesuaikan `DB_USERNAME`/`DB_PASSWORD`
   (default Laragon/XAMPP biasanya user `root` tanpa password).
5. Jalankan di terminal folder project:
   ```bash
   composer install
   php artisan key:generate
   php artisan migrate --seed
   php artisan serve
   ```
6. Buka <http://127.0.0.1:8000> dan login dengan akun demo di atas.

### Opsi B — CLI (Linux/macOS/Windows)
```bash
# 1) Buat database MySQL
mysql -u root -p -e "CREATE DATABASE simo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 2) Siapkan environment
cp .env.example .env        # Windows: copy .env.example .env
# edit .env: DB_DATABASE=simo, DB_USERNAME & DB_PASSWORD sesuai MySQL Anda

# 3) Install & jalankan
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve
```
Lalu buka <http://127.0.0.1:8000>.

### Opsi C — Docker Compose (app + MySQL 8)
```bash
cp .env.example .env
docker compose up --build
```
Aplikasi berjalan di <http://127.0.0.1:8000> (migrasi + seeder dijalankan otomatis oleh container app).
Konfigurasi database di `docker-compose.yml`: database `simo`, user `simo`, password `secret`.

## Fitur

- **Login/logout** aman (auth bawaan Laravel), semua halaman aplikasi dilindungi login.
- **Dashboard**: penjualan hari ini & bulan ini, total transaksi/pelanggan/produk, stok menipis,
  pesanan belum diambil, sisa tagihan, grafik penjualan 7 hari terakhir, transaksi terbaru,
  daftar stok menipis, dan pesanan yang harus diambil.
- **Pelanggan/pasien**: tambah, ubah, hapus, detail + riwayat transaksi, pencarian, pagination
  (nama, no HP/WA, email, alamat, tanggal lahir, catatan).
- **Produk & stok**: CRUD frame/lensa/softlens/aksesori, pencarian + filter kategori, pagination,
  SKU unik, harga beli/jual, stok & stok minimum (badge peringatan stok menipis), satuan, aktif/nonaktif.
- **Transaksi kacamata**:
  - Pilih pelanggan, frame, lensa/softlens, dan aksesori (minimal satu item).
  - Resep lengkap **OD & OS (SPH, CYL, AXIS, ADD)** + **PD**.
  - Tanggal transaksi & tanggal selesai/ambil, diskon, uang dibayar/DP, metode bayar
    (tunai/transfer/QRIS/kartu), catatan.
  - Subtotal, total, dan sisa tagihan dihitung otomatis di server (pratinjau langsung di form).
  - Status pengerjaan: diterima → diproses → selesai → diambil / batal.
  - Status bayar otomatis: belum bayar / DP-sebagian / lunas.
  - **Stok berkurang otomatis** saat transaksi dibuat dan **kembali** bila transaksi dibatalkan/dihapus
    (dilindungi agar tidak kembali dua kali).
  - Daftar transaksi dengan pencarian + filter status pengerjaan & status bayar + pagination.
  - Detail transaksi, ubah status, tambah pembayaran/pelunasan, hapus, dan **cetak nota/invoice**
    rapi siap print.
- **Laporan**: filter periode tanggal, omzet, sudah dibayar, sisa tagihan, total diskon,
  ringkasan per status bayar & pengerjaan, produk terlaris, penjualan per hari, **export CSV**
  (siap dibuka di Excel).
- **Data demo** realistis Indonesia: 8 pelanggan, 15 produk, 10 transaksi berbagai status/tanggal.
- UI Tabler + CSS kustom Linear/Apple, responsif mobile, format Rupiah & tanggal Bahasa Indonesia,
  validasi form Bahasa Indonesia, flash message, dan empty state.

## Struktur Penting

```
app/Http/Controllers/   Auth, Dashboard, Customer, Product, Transaction, Report
app/Http/Requests/      Validasi form (Bahasa Indonesia)
app/Models/             Customer, Product, Transaction, TransactionItem, Payment, User
database/migrations/    Skema customers, products, transactions, transaction_items, payments
database/seeders/       Akun admin + data demo
resources/views/        Blade + Tabler (layouts, dashboard, customers, products, transactions, reports)
public/css/simo.css     Tema Linear/Apple di atas Tabler
routes/web.php          Semua route aplikasi (dilindungi auth)
tests/Feature/SimoTest.php  Test login, dashboard, transaksi & stok, pembatalan
```

## Menjalankan Test

```bash
php artisan test
```
Test memakai database in-memory (SQLite) sesuai konfigurasi `phpunit.xml` bawaan Laravel,
jadi tidak mengganggu database MySQL Anda.

## Catatan

- `.env.example` sudah diset `DB_CONNECTION=mysql` dan `DB_DATABASE=simo`.
- UI memakai CDN Tabler/Inter/Chart.js, jadi tidak perlu `npm install`/build Vite untuk menjalankannya.
- Untuk reset data demo: `php artisan migrate:fresh --seed` (menghapus semua data!).
