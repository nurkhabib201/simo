<?php
namespace Tests\Feature;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
class RoleUserManagementTest extends TestCase {
    use RefreshDatabase;
    private function admin(): User { return User::factory()->create(['role'=>'admin','is_active'=>true]); }
    private function kasir(): User { return User::factory()->create(['role'=>'kasir','is_active'=>true]); }
    private function makeFrame(array $overrides = []): Product {
        $category = Category::firstOrCreate(['slug'=>'frame'], ['name'=>'Frame','is_active'=>true]);
        return Product::create(array_merge([
            'sku'=>'FRM-ROLE-'.uniqid(),'name'=>'Frame Role','category'=>'frame','category_id'=>$category->id,
            'purchase_price'=>100000,'selling_price'=>200000,'stock'=>10,'min_stock'=>3,
            'unit'=>'pcs','is_active'=>true,
        ], $overrides));
    }

    public function test_login_page_shows_both_demo_accounts(): void {
        $this->get('/login')->assertOk()
            ->assertSee('Admin (Petugas RO)')->assertSee('admin@simo.test')
            ->assertSee('Kasir (Magang SMK/Mahasiswa)')->assertSee('kasir@simo.test');
    }
    public function test_seeded_admin_and_kasir_can_login_with_roles(): void {
        $this->seed();
        $this->post('/login', ['email'=>'admin@simo.test','password'=>'password'])->assertRedirect('/dashboard');
        $this->assertSame('admin', auth()->user()->role);
        $this->post('/logout');
        $this->post('/login', ['email'=>'kasir@simo.test','password'=>'password'])->assertRedirect('/dashboard');
        $this->assertSame('kasir', auth()->user()->role);
        $this->get('/dashboard')->assertOk()->assertSee('Kasir · Magang');
    }
    public function test_kasir_limited_access_and_admin_full(): void {
        $kasir = $this->kasir();
        // Kasir HANYA dashboard + transaksi + laporan penjualan hari ini.
        foreach (['/dashboard','/transactions','/transactions/create','/reports/today'] as $url) {
            $this->actingAs($kasir)->get($url)->assertOk();
        }
        $customer = Customer::create(['name'=>'Uji','phone'=>'0812']);
        $product = $this->makeFrame();
        foreach (['/customers','/customers/create',"/customers/{$customer->id}","/customers/{$customer->id}/edit",
                  '/products','/products/create',"/products/{$product->id}","/products/{$product->id}/edit",
                  '/categories','/suppliers','/stock-opnames','/stock-opnames/create','/reports','/reports/finance',
                  '/reports/export-csv','/reports/export-finance-csv',
                  '/settings/profile','/settings/receipt','/settings/users','/settings/update',
                  '/settings/backup','/settings/backup/download','/settings/activity-logs'] as $url) {
            $this->actingAs($kasir)->get($url)->assertForbidden();
        }
        // Tulis master data / pengaturan juga 403, data tidak berubah.
        $this->actingAs($kasir)->post('/customers', ['name'=>'Selundupan'])->assertForbidden();
        $this->assertDatabaseMissing('customers', ['name'=>'Selundupan']);
        $this->actingAs($kasir)->put("/customers/{$customer->id}", ['name'=>'Diganti'])->assertForbidden();
        $this->actingAs($kasir)->delete("/customers/{$customer->id}")->assertForbidden();
        $this->actingAs($kasir)->post('/products', [
            'sku'=>'FRM-SELUNDUP','name'=>'Frame Selundupan','category_id'=>$product->category_id,
            'purchase_price'=>1,'selling_price'=>2,'initial_stock'=>99,'min_stock'=>0,'is_active'=>1,
        ])->assertForbidden();
        $this->actingAs($kasir)->put("/products/{$product->id}", [
            'sku'=>$product->sku,'name'=>'Harga Diganti','category_id'=>$product->category_id,
            'purchase_price'=>1,'selling_price'=>1,'stock'=>99,'initial_stock'=>99,
            'min_stock'=>3,'unit'=>'pcs','is_active'=>1,
        ])->assertForbidden();
        $this->actingAs($kasir)->delete("/products/{$product->id}")->assertForbidden();
        $product->refresh();
        $this->assertSame('Frame Role', $product->name);
        $this->assertEquals(200000, (float) $product->selling_price);
        $this->assertSame(10, $product->stock);
        $this->actingAs($kasir)->post('/stock-opnames', [
            'product_id'=>$product->id,'physical_stock'=>99,'reason'=>'barang_masuk',
        ])->assertForbidden();
        $this->assertSame(10, $product->fresh()->stock);
        $this->actingAs($kasir)->post('/categories', ['name'=>'Selundupan'])->assertForbidden();
        $this->actingAs($kasir)->post('/suppliers', ['name'=>'Selundupan'])->assertForbidden();
        $this->actingAs($kasir)->put('/settings/profile', ['business_name'=>'Diganti'])->assertForbidden();
        $this->actingAs($kasir)->put('/settings/receipt', [])->assertForbidden();
        $this->actingAs($kasir)->post('/settings/backup/restore', [])->assertForbidden();
        // Menu kasir: Dashboard + Transaksi + Laporan Hari Ini saja, tanpa
        // Master Data/laporan lengkap/Pengaturan.
        // Dashboard kasir sederhana: tanpa omzet/grafik/tombol isi stok.
        $this->actingAs($kasir)->get('/dashboard')->assertOk()
            ->assertSee('>Dashboard<', false)->assertSee('>Transaksi<', false)
            ->assertSee('>Laporan<', false)->assertSee('Laporan Hari Ini')
            ->assertDontSee('>Master Data<', false)->assertDontSee('<span class="nav-link-title">Pelanggan</span>', false)
            ->assertDontSee('Produk &amp; Stok', false)
            ->assertDontSee('User Management')->assertDontSee('Update Aplikasi')
            ->assertDontSee('>Pengaturan<', false)
            ->assertDontSee('Ringkasan Laporan')->assertDontSee('Laporan Keuangan')
            ->assertDontSee('Export CSV')
            ->assertDontSee('Penjualan Hari Ini')->assertDontSee('Penjualan Bulan Ini')
            ->assertDontSee('Penjualan 7 Hari Terakhir')->assertDontSee('Sisa Tagihan')
            ->assertDontSee('Isi Stok');
        $admin = $this->admin();
        foreach (['/customers','/customers/create',"/customers/{$customer->id}",'/products','/products/create',
                  "/products/{$product->id}/edit",'/categories','/suppliers','/stock-opnames','/reports',
                  '/settings/users','/settings/users/create','/settings/update','/settings/backup'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($admin)->get('/dashboard')->assertOk()
            ->assertSee('>Master Data<', false)->assertSee('Penjualan Hari Ini');
        // Urutan menu: Laporan di atas Pengaturan
        $html = $this->actingAs($admin)->get('/dashboard')->assertOk()->getContent();
        $this->assertLessThan(strpos($html, '>Pengaturan<'), strpos($html, '>Laporan<'));
        $this->assertStringContainsString('User Management', $html);
        $this->assertStringContainsString('Update Aplikasi', $html);
    }
    public function test_kasir_cannot_refund_but_can_pay(): void {
        $this->seed();
        $tx = Transaction::where('status','!=','batal')->firstOrFail();
        $item = $tx->items()->whereNull('refunded_at')->firstOrFail();
        $kasir = User::where('email','kasir@simo.test')->firstOrFail();
        $this->actingAs($kasir)->post("/transactions/{$tx->id}/items/{$item->id}/refund", ['reason'=>'uji'])->assertForbidden();
        $this->actingAs($kasir)->post("/transactions/{$tx->id}/refund-all", ['reason'=>'uji'])->assertForbidden();
        $this->actingAs($kasir)->delete("/transactions/{$tx->id}")->assertForbidden();
        $this->assertDatabaseHas('transactions', ['id'=>$tx->id]);
        $this->assertNull($item->fresh()->refunded_at);
        // Detail kasir: tanpa tombol refund/hapus, select status tanpa opsi Batal.
        $html = $this->actingAs($kasir)->get("/transactions/{$tx->id}")->assertOk()
            ->assertDontSee('Refund / Batal Semua Nota')->assertDontSee('Hapus Transaksi')
            ->assertSee('Cetak Nota')->getContent();
        $this->assertStringNotContainsString('<option value="batal"', $html);
        $this->actingAs($kasir)->get("/transactions/{$tx->id}/print")->assertOk();
    }
    public function test_kasir_buat_transaksi_pelanggan_baru_cepat_bayar_dan_status(): void {
        $kasir = $this->kasir();
        $frame = $this->makeFrame(['stock'=>5]);
        // Form: combobox pelanggan lama + field pelanggan baru inline,
        // tanpa link ke halaman master data pelanggan (403 untuk kasir).
        $this->actingAs($kasir)->get('/transactions/create')->assertOk()
            ->assertSee('name="new_customer_name"', false)
            ->assertSee('name="new_customer_phone"', false)
            ->assertSee('name="new_customer_address"', false)
            ->assertDontSee('/customers/create', false);
        // Buat transaksi + pelanggan baru cepat + DP tunai sekaligus.
        $this->actingAs($kasir)->post('/transactions', [
            'new_customer_name'=>'Sari Baru','new_customer_phone'=>'081234567890',
            'new_customer_address'=>'Jl. Melati 1','frame_id'=>$frame->id,
            'transaction_date'=>now()->toDateString(),
            'payment_method'=>'tunai','cash_received'=>50000,
        ])->assertRedirect();
        $customer = Customer::where('name','Sari Baru')->firstOrFail();
        $this->assertSame('081234567890', $customer->phone);
        $this->assertSame('Jl. Melati 1', $customer->address);
        $tx = Transaction::where('customer_id',$customer->id)->firstOrFail();
        $this->assertEquals(50000, (float) $tx->paid_amount);
        $this->assertSame(4, $frame->fresh()->stock);
        // Pelunasan oleh kasir.
        $this->actingAs($kasir)->post("/transactions/{$tx->id}/payments", [
            'payment_method'=>'tunai','cash_received'=>150000,
        ])->assertRedirect();
        $this->assertSame('lunas', $tx->fresh()->payment_status);
        // Status pengerjaan/pengambilan non-batal boleh.
        foreach (['diproses','selesai','diambil'] as $status) {
            $this->actingAs($kasir)->patch("/transactions/{$tx->id}/status", ['status'=>$status])->assertRedirect();
            $this->assertSame($status, $tx->fresh()->status);
        }
        // Status batal = 403 dan stok TIDAK kembali (jalur fraud ditutup).
        $this->actingAs($kasir)->patch("/transactions/{$tx->id}/status", ['status'=>'batal'])->assertForbidden();
        $this->assertSame('diambil', $tx->fresh()->status);
        $this->assertSame(4, $frame->fresh()->stock);
        $this->assertFalse((bool) $tx->fresh()->stock_restored);
    }
    public function test_transaksi_wajib_pelanggan_lama_atau_baru_dan_pilihan_lama_didahulukan(): void {
        $kasir = $this->kasir();
        $frame = $this->makeFrame();
        // Dua-duanya kosong: validasi jelas, tidak ada transaksi/pelanggan.
        $this->actingAs($kasir)->post('/transactions', [
            'frame_id'=>$frame->id,'transaction_date'=>now()->toDateString(),
        ])->assertSessionHasErrors('customer_id');
        $this->assertSame(0, Transaction::count());
        // Dua-duanya diisi: pelanggan terpilih dipakai, field baru diabaikan.
        $lama = Customer::create(['name'=>'Pelanggan Lama','phone'=>'0811']);
        $this->actingAs($kasir)->post('/transactions', [
            'customer_id'=>$lama->id,'new_customer_name'=>'Tidak Dibuat',
            'new_customer_phone'=>'0899','frame_id'=>$frame->id,
            'transaction_date'=>now()->toDateString(),
        ])->assertRedirect();
        $this->assertDatabaseMissing('customers', ['name'=>'Tidak Dibuat']);
        $this->assertSame($lama->id, Transaction::latest('id')->firstOrFail()->customer_id);
        // Admin juga bisa pelanggan baru cepat.
        $admin = $this->admin();
        $this->actingAs($admin)->post('/transactions', [
            'new_customer_name'=>'Baru Via Admin','frame_id'=>$frame->id,
            'transaction_date'=>now()->toDateString(),
        ])->assertRedirect();
        $this->assertDatabaseHas('customers', ['name'=>'Baru Via Admin']);
    }
    public function test_admin_tetap_bisa_batal_refund_opname_dan_master(): void {
        $admin = $this->admin(); $kasir = $this->kasir();
        $frame = $this->makeFrame(['stock'=>5]);
        $customer = Customer::create(['name'=>'Pelanggan Admin']);
        $this->actingAs($kasir)->post('/transactions', [
            'customer_id'=>$customer->id,'frame_id'=>$frame->id,
            'transaction_date'=>now()->toDateString(),
            'payment_method'=>'tunai','cash_received'=>200000,
        ])->assertRedirect();
        $tx = Transaction::latest('id')->firstOrFail();
        $this->assertSame(4, $frame->fresh()->stock);
        // Admin: select status ada opsi Batal + tombol refund/hapus tampil.
        $html = $this->actingAs($admin)->get("/transactions/{$tx->id}")->assertOk()
            ->assertSee('Refund / Batal Semua Nota')->assertSee('Hapus Transaksi')->getContent();
        $this->assertStringContainsString('<option value="batal"', $html);
        // Admin refund item: stok kembali.
        $item = $tx->items()->firstOrFail();
        $this->actingAs($admin)->post("/transactions/{$tx->id}/items/{$item->id}/refund",
            ['reason'=>'uji admin'])->assertRedirect();
        $this->assertSame(5, $frame->fresh()->stock);
        // Admin opname + master data.
        $this->actingAs($admin)->post('/stock-opnames', [
            'product_id'=>$frame->id,'physical_stock'=>8,'reason'=>'barang_masuk',
        ])->assertRedirect(route('stock-opnames.index'));
        $this->assertSame(8, $frame->fresh()->stock);
        $this->actingAs($admin)->post('/customers', ['name'=>'Dari Master'])->assertRedirect(route('customers.index'));
        $this->actingAs($admin)->put("/products/{$frame->id}", [
            'sku'=>$frame->sku,'name'=>'Frame Role Baru','category_id'=>$frame->category_id,
            'purchase_price'=>110000,'selling_price'=>210000,'min_stock'=>3,'unit'=>'pcs','is_active'=>1,
        ])->assertRedirect(route('products.index'));
        $this->assertEquals(210000, (float) $frame->fresh()->selling_price);
        // Admin status batal: stok kembali sekali.
        $this->actingAs($kasir)->post('/transactions', [
            'customer_id'=>$customer->id,'frame_id'=>$frame->id,
            'transaction_date'=>now()->toDateString(),
        ])->assertRedirect();
        $tx2 = Transaction::latest('id')->firstOrFail();
        $this->assertSame(7, $frame->fresh()->stock);
        $this->actingAs($admin)->patch("/transactions/{$tx2->id}/status", ['status'=>'batal'])->assertRedirect();
        $this->assertSame('batal', $tx2->fresh()->status);
        $this->assertSame(8, $frame->fresh()->stock);
    }
    public function test_admin_user_management_crud_and_guards(): void {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/settings/users', [
            'name'=>'Nadia Magang','email'=>'nadia@simo.test','role'=>'kasir',
            'password'=>'rahasia1','is_active'=>1,
        ])->assertRedirect(route('settings.users.index'));
        $nadia = User::where('email','nadia@simo.test')->firstOrFail();
        $this->assertSame('kasir', $nadia->role);
        $this->assertTrue(Hash::check('rahasia1', $nadia->password));
        // reset password + nonaktifkan
        $this->actingAs($admin)->put("/settings/users/{$nadia->id}", [
            'name'=>'Nadia Magang','email'=>'nadia@simo.test','role'=>'kasir','password'=>'baru1234',
        ])->assertRedirect(route('settings.users.index'));
        $nadia->refresh();
        $this->assertFalse($nadia->is_active);
        $this->assertTrue(Hash::check('baru1234', $nadia->password));
        // user nonaktif tidak bisa login
        $this->post('/logout');
        $this->post('/login', ['email'=>'nadia@simo.test','password'=>'baru1234'])->assertSessionHasErrors('email');
        $this->assertGuest();
        // admin tidak bisa hapus/nonaktifkan diri sendiri / admin terakhir
        $this->actingAs($admin)->delete("/settings/users/{$admin->id}")->assertSessionHasErrors('user');
        $this->actingAs($admin)->put("/settings/users/{$admin->id}", [
            'name'=>$admin->name,'email'=>$admin->email,'role'=>'kasir','is_active'=>1,
        ])->assertSessionHasErrors('role');
        $this->assertSame('admin', $admin->fresh()->role);
        // hapus kasir boleh
        $this->actingAs($admin)->delete("/settings/users/{$nadia->id}")->assertRedirect();
        $this->assertDatabaseMissing('users', ['id'=>$nadia->id]);
    }
    public function test_update_page_admin_only_and_requires_confirm(): void {
        $admin = $this->admin(); $kasir = $this->kasir();
        $this->actingAs($kasir)->get('/settings/update')->assertForbidden();
        $this->actingAs($kasir)->post('/settings/update', ['confirm'=>1])->assertForbidden();
        $this->actingAs($admin)->get('/settings/update')->assertOk()
            ->assertSee('Update Aplikasi')->assertSee('Cek Update')->assertSee('Update Sekarang');
        $this->actingAs($admin)->post('/settings/update', [])->assertSessionHasErrors('confirm');
    }
}
