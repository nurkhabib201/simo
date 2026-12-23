<p align="center"><img src="public/images/simo-logo.svg" alt="Logo SIMO" width="96" height="96"></p>

# SIMO — Sistem Informasi Manajemen Optikal

Aplikasi web untuk mengelola transaksi kacamata di toko optik: pelanggan/pasien, master data
lengkap (kategori, produk & stok, supplier, stok opname), transaksi lengkap dengan resep OD/OS,
pembayaran kasir (Tunai/QRIS/EDC Bank/Transfer) DP/pelunasan, refund per item & refund/batal semua nota, status pengerjaan, cetak nota
dengan logo/profil usaha, dashboard statistik, rekam medis, laporan keuangan (HPP/laba) + export CSV, manajemen karyawan, backup/restore JSON,
dan log sistem.

Dibangun dengan **Laravel 12**, **MySQL**, dan **Tabler UI** dengan desain bersih terinspirasi
Linear + Apple (sidebar frosted, radius besar, border halus, shadow lembut, font Inter, aksen indigo).

## 🎮 Simulator Online

Mau coba-coba dulu tanpa install? Buka simulator interaktifnya di
**https://nurkhabib201.github.io/simo/** — dashboard, transaksi, resep OD/OS, stok, dan laporan
bisa diklik dan dicoba langsung di browser (data demo tersimpan di browser kamu).

## Akun Demo

| Role | Email | Kata Sandi | Akses |
|---|---|---|---|
| **Admin (Petugas RO)** | `admin@simo.test` | `password` | Penuh: master data, rekam medis, refund, laporan keuangan, karyawan, pengaturan, user management, update |
| **Kasir (Magang SMK/Mahasiswa)** | `kasir@simo.test` | `password` | Hanya melayani transaksi: dashboard sederhana (tanpa omzet), buat/lihat transaksi, pembayaran/pelunasan, cetak nota, status pengerjaan selain batal. Pelanggan baru ditambah cepat dari form transaksi. Master data (pelanggan/produk/stok/kategori/supplier/opname), refund/batal, hapus, laporan & pengaturan khusus Admin (403) — anti-fraud stok/uang |

Di layar login, kedua akun demo ini bisa diklik untuk mengisi otomatis.
User lain bisa ditambah/diubah di **Pengaturan → User Management** (khusus Admin).

> Segera ganti kata sandi ini bila dipakai untuk toko sungguhan.

## Update Aplikasi

Admin bisa cek & pasang versi terbaru dari GitHub lewat **Pengaturan → Update Aplikasi**:
klik **Cek Update** untuk membandingkan versi terpasang dengan commit terbaru
`nurkhabib201/simo`, backup dulu di **Pengaturan → Backup**, lalu **Update Sekarang**
(menjalankan `git pull origin main` + `php artisan migrate --force` + clear cache).
Update otomatis hanya jalan bila aplikasi terpasang sebagai repo git dengan working
tree bersih; instalasi ZIP bisa update manual dengan menimpa file aplikasi
(jangan timpa `.env` dan data) lalu `php artisan migrate --force`.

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
   php artisan storage:link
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
php artisan storage:link   # agar logo struk bisa tampil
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
- **Pelanggan/pasien**: tambah, ubah, hapus, pencarian, pagination
  (nama, no HP/WA, email, alamat, tanggal lahir, catatan). Detail pelanggan berisi tab
  **Timeline Pemeriksaan** (rekam medis + resep transaksi), **Riwayat Pembelian**, dan
  **Rekam Medis**.
- **Rekam Medis** (khusus Admin RO): CRUD pemeriksaan mata per pelanggan — tanggal, pemeriksa,
  keluhan, visus OD/OS, resep OD/OS (SPH/CYL/AXIS/ADD) + PD, rekomendasi, kontrol berikutnya,
  tercatat di log sistem. Saat buat transaksi, tombol **Pakai Resep Terakhir** mengisi resep
  dari rekam medis/transaksi terakhir (kasir boleh memakai, tidak mengedit rekam medis).
- **Master Data lengkap**:
  - **Kategori**: CRUD kategori produk (nama, deskripsi, aktif/nonaktif), pencarian, pagination;
    kategori yang masih dipakai produk tidak bisa dihapus.
  - **Supplier**: CRUD supplier (nama, kontak person, telepon/WA, email, alamat, kota, catatan,
    aktif/nonaktif); supplier yang masih dipakai produk tidak bisa dihapus.
  - **Produk & stok**: CRUD produk dengan kategori & supplier dari master data, pencarian +
    filter kategori/supplier, pagination, SKU unik, **harga beli & harga jual + margin**,
    satuan, aktif/nonaktif. **Stok tidak diedit langsung di form produk** — stok awal produk baru
    dicatat sebagai opname awal, perubahan stok berikutnya lewat Stok Opname.
  - **Stok Opname**: pilih produk (bisa preselect dari tombol *Isi Stok*), stok sistem tampil,
    input stok fisik, selisih tampil, alasan (opname rutin/barang masuk/rusak/hilang/koreksi)
    + catatan; tersimpan sebagai riwayat dan memperbarui stok produk.
  - **Alert stok < 5**: lonceng di topbar dengan badge jumlah + daftar produk + tombol *Isi Stok*,
    banner peringatan di dashboard, dan badge peringatan di tabel produk.
- **Transaksi kacamata**:
  - Pilih pelanggan, frame, lensa/softlens, dan aksesori (minimal satu item)
    lewat **combobox ketik-cari**: ketik nama/no HP pelanggan atau
    nama/merek/SKU produk, hasil menyaring langsung, klik/Enter memilih,
    ArrowUp/Down + Esc, tombol &times; mengosongkan; produk tampil dengan
    harga jual + sisa stok, yang stoknya habis ditandai dan tidak bisa
    dipilih. Pola yang sama dipakai memilih produk di Stok Opname serta
    kategori/supplier di form produk — kasir tidak perlu scroll dropdown
    panjang bila data sudah banyak.
  - Resep lengkap **OD & OS (SPH, CYL, AXIS, ADD)** + **PD**.
  - Tanggal transaksi & tanggal selesai/ambil, diskon, catatan.
  - **Panel pembayaran kasir** (buat transaksi & pelunasan): total/sisa tampil besar,
    tab metode **Tunai / QRIS / EDC Bank / Transfer**, tombol **Bayar**.
    - **Tunai**: input uang diterima, tombol **Uang Pas** + nominal cepat
      (50rb–1jt), kembalian tampil besar dan dihitung ulang di server;
      uang kurang dari total/sisa tercatat sebagai DP, nominal tercatat
      tidak pernah melebihi total/sisa. Transaksi juga bisa disimpan
      belum bayar (nominal dikosongkan).
    - **QRIS**: pilih penyedia (Bank Jateng, BRI, BCA, Mandiri, BNI, BTN,
      DANA, OVO, GoPay, ShopeePay, Lainnya), catatan otomatis
      `QRIS {penyedia}` (mis. **QRIS Bank Jateng**, bisa diedit manual),
      nomor transaksi/referensi opsional, nominal default sebesar total/sisa
      (bisa dikurangi untuk DP).
    - **EDC Bank**: pilih bank mesin EDC (Bank Jateng, BRI, BCA, Mandiri,
      BNI, BTN, Lainnya), catatan otomatis `EDC {bank}`, nomor
      transaksi/approval/trace opsional, jenis kartu Debit/Kredit,
      4 digit terakhir kartu opsional (validasi tepat 4 angka), nominal.
    - **Transfer**: bank tujuan, catatan otomatis, nomor referensi opsional.
    - QRIS/EDC diproses **mesin bank** (optik kadang diberi bantuan mesin
      QRIS/EDC bank seperti Bank Jateng) — SIMO **hanya mencatat**
      pembayaran, bukan payment gateway. Kelebihan bayar non-tunai ditolak
      dengan pesan jelas.
    - Setiap pembayaran tersimpan sebagai riwayat lengkap (metode, bank/
      penyedia, catatan, nomor transaksi, uang diterima & kembalian tunai,
      kartu EDC, kasir pencatat), tampil di detail transaksi, nota cetak,
      dan log sistem.
  - Subtotal, total, dan sisa tagihan dihitung otomatis di server (pratinjau langsung di form).
  - Status pengerjaan: diterima → diproses → selesai → diambil / batal.
  - Status bayar otomatis: belum bayar / DP-sebagian / lunas.
  - **Stok berkurang otomatis** saat transaksi dibuat dan **kembali** bila transaksi dibatalkan/dihapus
    (dilindungi agar tidak kembali dua kali).
  - Daftar transaksi dengan pencarian + filter status pengerjaan & status bayar + pagination.
  - Detail transaksi, ubah status, tambah pembayaran/pelunasan, hapus, dan **cetak nota/invoice**
    rapi siap print.
  - **Refund per item**: alasan wajib, stok item kembali, total/sisa/status bayar dihitung ulang,
    kelebihan bayar ditampilkan, item yang sudah refund tidak bisa di-refund lagi.
  - **Refund / Batal Semua 1 Nota**: semua item aktif di-refund, nota menjadi Batal, semua stok
    kembali tepat sekali (tidak dobel dengan batal/hapus), tercatat di log sistem.
- **Pengaturan**:
  - **Profil Usaha**: nama usaha, pemilik, alamat, telepon, WhatsApp, email, jam operasional,
    NPWP opsional — dipakai di nota cetak.
  - **Pengaturan Struk**: upload/ganti/hapus logo, teks header & footer, toggle tampil
    logo/alamat/telepon, lebar kertas 58/80mm, preview struk; nota cetak memakai pengaturan ini.
  - **Backup & Restore**: download backup JSON seluruh data utama (pelanggan, kategori, supplier,
    produk, transaksi+item+pembayaran, opname, rekam medis, jadwal & evaluasi karyawan, pengaturan), info backup terakhir, dan
    restore/import JSON dengan konfirmasi + validasi struktur.
  - **Log Sistem**: aktivitas penting tercatat otomatis (login, CRUD master data, transaksi,
    pembayaran, refund, opname, ubah pengaturan, backup, restore) dengan filter jenis + pencarian.
- **Laporan & Laporan Keuangan**: preset **harian/mingguan/bulanan/custom**, omzet, sudah
  dibayar, sisa tagihan, total diskon, **penjualan bersih, HPP** (snapshot harga beli per item
  transaksi, item refund & nota batal dikecualikan), **laba kotor + margin %**, refund,
  **penerimaan per metode pembayaran & bank/provider** (Tunai/QRIS/EDC Bank/Transfer),
  grafik tren penjualan vs laba, ringkasan per status, produk terlaris, **export CSV**
  transaksi & keuangan. Ringkasan keuangan hari ini juga tampil di dashboard Admin.
- **Karyawan** (Pengaturan, khusus Admin): jabatan per user, **jadwal kerja mingguan**
  (jam mulai/selesai/libur per hari), **evaluasi per periode** (target omzet diterima, skor
  0–100, catatan, penilai) dengan capaian otomatis, dan **kinerja per periode** dari data
  transaksi/pembayaran (jumlah transaksi dilayani, omzet dilayani, omzet diterima).
- **Data demo** realistis Indonesia: 8 pelanggan, 4 kategori, 3 supplier, 15 produk (berelasi kategori+supplier), 10 transaksi berbagai status/tanggal dengan pembayaran demo bervariasi (tunai uang pas &
  berkembalian, QRIS Bank Jateng bernomor transaksi, EDC Bank Jateng dengan approval/kartu,
  transfer berreferensi; seeder idempoten), dan pengaturan profil/struk default.
- **Printer Bluetooth thermal** di Pengaturan (khusus Admin mengubah setting; kasir boleh mencetak):
  aktif/nonaktif, kertas 58/80mm, cetak otomatis setelah pembayaran, jumlah salinan, auto cut,
  cash drawer, hubungkan/tes cetak via Web Bluetooth (Chrome Android/desktop, ESC/POS),
  tombol Cetak Bluetooth di detail transaksi; browser tanpa Web Bluetooth (Safari iOS) memakai cetak biasa.
- UI Tabler + CSS kustom Linear/Apple, responsif & ringkas di HP (keterangan pendek, tombol ramping), format Rupiah & tanggal Bahasa Indonesia,
  validasi form Bahasa Indonesia, flash message, dan empty state.

## Struktur Penting

```
app/Http/Controllers/   Auth, Dashboard, Customer, Category, Supplier, Product, StockOpname,
                        Transaction (+refund), EyeExamination, Employee, Report, Setting, Backup, ActivityLog
app/Http/Requests/      Validasi form (Bahasa Indonesia)
app/Models/             Customer, Category, Supplier, Product, StockOpname, Transaction,
                        TransactionItem, Payment, EyeExamination, WorkSchedule, EmployeeEvaluation,
                        Setting, ActivityLog, User
database/migrations/    Skema master data, transaksi, refund, pengaturan, log sistem
database/seeders/       Akun admin + kategori/supplier/produk/transaksi demo + pengaturan default
resources/views/        Blade + Tabler (layouts, dashboard, customers, eye-examinations, categories,
                        suppliers, products, stock-opnames, transactions, reports, settings, activity-logs)
public/css/simo.css     Tema Linear/Apple di atas Tabler
routes/web.php          Semua route aplikasi (dilindungi auth)
tests/Feature/          SimoTest (login, transaksi & stok) + CashierPaymentTest (kasir
                        tunai/QRIS/EDC, kembalian, DP, laporan per metode) + MasterDataTest (opname, alert,
                        refund, pengaturan, backup/restore, kategori/supplier) + RoleUserManagementTest
                        (role kasir anti-fraud) + MedicalFinanceEmployeeTest (rekam medis, keuangan, karyawan)
```

## Menjalankan Test

```bash
php artisan test
```
Test memakai database in-memory (SQLite) sesuai konfigurasi `phpunit.xml` bawaan Laravel,
jadi tidak mengganggu database MySQL Anda.

## Catatan

- `.env.example` sudah diset `DB_CONNECTION=mysql` dan `DB_DATABASE=simo`.
- Logo struk disimpan di `storage/app/public/logos`; jalankan `php artisan storage:link` sekali
  setelah install agar logo tampil di nota.
- Kolom lama `products.category` (string) dipertahankan untuk kompatibilitas dan disinkronkan
  otomatis dari slug kategori master (`products.category_id` adalah sumber kebenaran).
- UI memakai CDN Tabler/Inter/Chart.js, jadi tidak perlu `npm install`/build Vite untuk menjalankannya.
- Untuk reset data demo: `php artisan migrate:fresh --seed` (menghapus semua data!).
