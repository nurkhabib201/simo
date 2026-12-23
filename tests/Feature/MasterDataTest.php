<?php
namespace Tests\Feature;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MasterDataTest extends TestCase {
    use RefreshDatabase;

    private function makeProduct(array $overrides = []): Product {
        $category = Category::firstOrCreate(['slug'=>'frame'], ['name'=>'Frame','is_active'=>true]);
        return Product::create(array_merge([
            'sku'=>'FRM-'.uniqid(),'name'=>'Frame Uji','category'=>'frame','category_id'=>$category->id,
            'purchase_price'=>100000,'selling_price'=>200000,'stock'=>10,'min_stock'=>3,
            'unit'=>'pcs','is_active'=>true,
        ], $overrides));
    }

    private function makeTransaction(User $user, array $products, float $paid = 0): Transaction {
        $customer = Customer::create(['name'=>'Pelanggan Uji']);
        $fields = ['customer_id'=>$customer->id,'transaction_date'=>now()->toDateString(),'paid_amount'=>$paid];
        if (isset($products[0])) $fields['frame_id'] = $products[0]->id;
        if (isset($products[1])) $fields['lens_id'] = $products[1]->id;
        $this->actingAs($user)->post('/transactions', $fields)->assertRedirect();
        return Transaction::latest('id')->first();
    }

    public function test_kategori_dan_supplier_crud_dasar_dan_hapus_diblokir_bila_dipakai(): void {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/categories', ['name'=>'Kacamata Renang','description'=>'Untuk renang','is_active'=>1])
            ->assertRedirect(route('categories.index'));
        $category = Category::where('name','Kacamata Renang')->first();
        $this->assertNotNull($category);
        $this->assertSame('kacamata-renang', $category->slug);
        $this->actingAs($user)->put(route('categories.update',$category), ['name'=>'Kacamata Renang Pro','is_active'=>1])
            ->assertRedirect(route('categories.index'));
        $this->assertSame('Kacamata Renang Pro', $category->fresh()->name);

        $this->actingAs($user)->post('/suppliers', ['name'=>'PT Supplier Uji','contact_person'=>'Budi',
            'phone'=>'0812000000','email'=>'budi@supplier.test','city'=>'Jakarta','is_active'=>1])
            ->assertRedirect(route('suppliers.index'));
        $supplier = Supplier::where('name','PT Supplier Uji')->first();
        $this->assertNotNull($supplier);

        // Produk memakai kategori + supplier -> keduanya tidak bisa dihapus
        $product = $this->makeProduct(['category_id'=>$category->id,'category'=>$category->slug,'supplier_id'=>$supplier->id]);
        $this->actingAs($user)->delete(route('categories.destroy',$category))->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id'=>$category->id]);
        $this->actingAs($user)->delete(route('suppliers.destroy',$supplier))->assertSessionHas('error');
        $this->assertDatabaseHas('suppliers', ['id'=>$supplier->id]);

        // Setelah produk dihapus, kategori & supplier bisa dihapus
        $product->delete();
        $this->actingAs($user)->delete(route('categories.destroy',$category))->assertRedirect(route('categories.index'));
        $this->actingAs($user)->delete(route('suppliers.destroy',$supplier))->assertRedirect(route('suppliers.index'));
        $this->assertDatabaseMissing('categories', ['id'=>$category->id]);
        $this->assertDatabaseMissing('suppliers', ['id'=>$supplier->id]);
    }

    public function test_stok_opname_mengubah_stok_dan_mencatat_riwayat(): void {
        $user = User::factory()->create();
        $product = $this->makeProduct(['stock'=>3]);
        $this->actingAs($user)->get(route('stock-opnames.create', ['product_id'=>$product->id]))
            ->assertOk()->assertSee($product->name);
        $this->actingAs($user)->post('/stock-opnames', [
            'product_id'=>$product->id,'physical_stock'=>15,'reason'=>'barang_masuk','notes'=>'Kiriman supplier',
        ])->assertRedirect(route('stock-opnames.index'));
        $this->assertSame(15, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_opnames', [
            'product_id'=>$product->id,'system_stock'=>3,'physical_stock'=>15,'difference'=>12,'reason'=>'barang_masuk',
        ]);
        $this->assertDatabaseHas('activity_logs', ['type'=>'stok_opname']);
    }

    public function test_alert_stok_kurang_dari_5_muncul_di_dashboard_dan_topbar(): void {
        $user = User::factory()->create();
        $this->makeProduct(['name'=>'Frame Hampir Habis','stock'=>2]);
        $this->makeProduct(['name'=>'Frame Stok Aman','stock'=>20]);
        $response = $this->actingAs($user)->get('/dashboard')->assertOk();
        $response->assertSee('Alert Stok');
        $response->assertSee('Frame Hampir Habis');
        $response->assertSee('Isi Stok');
        // Badge lonceng topbar = 1 produk
        $response->assertSee('bell-badge', false);
        // Halaman produk juga memberi badge peringatan
        $this->actingAs($user)->get('/products')->assertOk()->assertSee('perlu diisi');
    }

    public function test_produk_baru_stok_awal_jadi_opname_dan_update_tidak_mengubah_stok(): void {
        $user = User::factory()->create();
        $category = Category::firstOrCreate(['slug'=>'frame'], ['name'=>'Frame','is_active'=>true]);
        $this->actingAs($user)->post('/products', [
            'sku'=>'FRM-AWAL','name'=>'Frame Awal','category_id'=>$category->id,
            'purchase_price'=>100000,'selling_price'=>200000,'initial_stock'=>7,'min_stock'=>3,
            'unit'=>'pcs','is_active'=>1,
        ])->assertRedirect(route('products.index'));
        $product = Product::where('sku','FRM-AWAL')->first();
        $this->assertSame(7, $product->stock);
        $this->assertDatabaseHas('stock_opnames', ['product_id'=>$product->id,'reason'=>'stok_awal','physical_stock'=>7]);

        // Update produk (termasuk mencoba menyelipkan stock) tidak mengubah stok
        $this->actingAs($user)->put(route('products.update',$product), [
            'sku'=>'FRM-AWAL','name'=>'Frame Awal Baru','category_id'=>$category->id,
            'purchase_price'=>110000,'selling_price'=>210000,'stock'=>99,'initial_stock'=>99,
            'min_stock'=>3,'unit'=>'pcs','is_active'=>1,
        ])->assertRedirect(route('products.index'));
        $this->assertSame(7, $product->fresh()->stock);
        $this->assertSame('Frame Awal Baru', $product->fresh()->name);
    }

    public function test_refund_per_item_stok_kembali_total_berkurang_anti_dobel(): void {
        $user = User::factory()->create();
        $frame = $this->makeProduct(['name'=>'Frame Refund','stock'=>5,'selling_price'=>200000]);
        $lensCategory = Category::firstOrCreate(['slug'=>'lensa'], ['name'=>'Lensa','is_active'=>true]);
        $lens = $this->makeProduct(['name'=>'Lensa Refund','category'=>'lensa','category_id'=>$lensCategory->id,
            'stock'=>5,'selling_price'=>150000,'unit'=>'pasang']);
        $trx = $this->makeTransaction($user, [$frame,$lens], 350000); // lunas 350rb
        $this->assertSame(4, $frame->fresh()->stock);
        $this->assertEquals(350000, (float)$trx->total);

        $item = $trx->items()->where('product_id',$frame->id)->first();
        $this->actingAs($user)->post(route('transactions.items.refund',[$trx,$item]),
            ['reason'=>'Frame tidak cocok'])->assertRedirect();
        $this->assertSame(5, $frame->fresh()->stock); // stok kembali
        $trx->refresh();
        $this->assertEquals(150000, (float)$trx->total); // total berkurang
        $this->assertEquals(200000, $trx->overpaid); // kelebihan bayar
        $this->assertNotNull($item->fresh()->refunded_at);
        $this->assertEquals(200000, (float)$item->fresh()->refund_amount);
        $this->assertDatabaseHas('activity_logs', ['type'=>'refund_item']);

        // Anti dobel: refund item yang sama lagi ditolak, stok & total tidak berubah
        $this->actingAs($user)->post(route('transactions.items.refund',[$trx,$item]),
            ['reason'=>'Coba lagi'])->assertSessionHas('error');
        $this->assertSame(5, $frame->fresh()->stock);
        $this->assertEquals(150000, (float)$trx->fresh()->total);

        // Alasan wajib
        $lensItem = $trx->items()->where('product_id',$lens->id)->first();
        $this->actingAs($user)->post(route('transactions.items.refund',[$trx,$lensItem]), [])
            ->assertSessionHasErrors('reason');
    }

    public function test_refund_semua_nota_batal_stok_kembali_sekali_saja(): void {
        $user = User::factory()->create();
        $frame = $this->makeProduct(['name'=>'Frame Nota','stock'=>5,'selling_price'=>200000]);
        $lensCategory = Category::firstOrCreate(['slug'=>'lensa'], ['name'=>'Lensa','is_active'=>true]);
        $lens = $this->makeProduct(['name'=>'Lensa Nota','category'=>'lensa','category_id'=>$lensCategory->id,
            'stock'=>5,'selling_price'=>150000,'unit'=>'pasang']);
        $trx = $this->makeTransaction($user, [$frame,$lens], 100000);
        $this->assertSame(4, $frame->fresh()->stock);
        $this->assertSame(4, $lens->fresh()->stock);

        $this->actingAs($user)->post(route('transactions.refund-all',$trx),
            ['reason'=>'Pelanggan batal total'])->assertRedirect();
        $trx->refresh();
        $this->assertSame('batal', $trx->status);
        $this->assertNotNull($trx->refunded_at);
        $this->assertEquals(0, (float)$trx->total);
        $this->assertEquals(100000, $trx->overpaid);
        $this->assertSame(5, $frame->fresh()->stock);
        $this->assertSame(5, $lens->fresh()->stock);
        $this->assertSame(0, $trx->items()->whereNull('refunded_at')->count());
        $this->assertDatabaseHas('activity_logs', ['type'=>'refund_nota']);

        // Refund lagi ditolak; hapus setelah refund tidak mengembalikan stok dua kali
        $this->actingAs($user)->post(route('transactions.refund-all',$trx),
            ['reason'=>'Lagi'])->assertSessionHas('error');
        $this->actingAs($user)->delete(route('transactions.destroy',$trx));
        $this->assertSame(5, $frame->fresh()->stock);
        $this->assertSame(5, $lens->fresh()->stock);
    }

    public function test_pengaturan_profil_dan_struk_tersimpan_dan_dipakai_di_nota(): void {
        $user = User::factory()->create();
        $this->actingAs($user)->put('/settings/profile', [
            'business_name'=>'Optik Sakur Jaya','business_owner'=>'Sakur',
            'business_address'=>'Jl. Kenanga No. 1, Jakarta','business_phone'=>'021-111',
            'business_whatsapp'=>'0812999888','business_email'=>'halo@sakur.test',
            'business_hours'=>'Setiap hari 09.00–21.00','business_npwp'=>'',
        ])->assertRedirect();
        $this->assertSame('Optik Sakur Jaya', Setting::getValue('business_name'));

        Storage::fake('public');
        $logo = UploadedFile::fake()->image('logo.png', 120, 60);
        $this->actingAs($user)->put('/settings/receipt', [
            'receipt_header'=>'Selamat datang di Optik Sakur','receipt_footer'=>'Garansi frame 30 hari.',
            'receipt_show_logo'=>1,'receipt_show_address'=>1,'receipt_show_phone'=>1,
            'receipt_paper_width'=>'58','logo'=>$logo,
        ])->assertRedirect();
        $this->assertSame('58', Setting::getValue('receipt_paper_width'));
        $this->assertSame('Garansi frame 30 hari.', Setting::getValue('receipt_footer'));
        $logoPath = Setting::getValue('receipt_logo');
        $this->assertNotEmpty($logoPath);
        Storage::disk('public')->assertExists($logoPath);

        // Nota cetak memakai profil + pengaturan struk
        $frame = $this->makeProduct(['stock'=>5]);
        $trx = $this->makeTransaction($user, [$frame], 0);
        $this->actingAs($user)->get(route('transactions.print',$trx))->assertOk()
            ->assertSee('Optik Sakur Jaya')
            ->assertSee('Jl. Kenanga No. 1, Jakarta')
            ->assertSee('Garansi frame 30 hari.')
            ->assertSee('storage/'.$logoPath, false);
        $this->assertDatabaseHas('activity_logs', ['type'=>'pengaturan']);
    }

    public function test_backup_download_dan_restore_json(): void {
        $user = User::factory()->create();
        $this->makeProduct(['name'=>'Produk Backup','stock'=>9]);
        Customer::create(['name'=>'Pelanggan Backup']);

        $response = $this->actingAs($user)->get('/settings/backup/download')->assertOk();
        $payload = json_decode($response->streamedContent(), true);
        $this->assertSame('SIMO', $payload['app']);
        $this->assertNotEmpty($payload['data']['products']);
        $this->assertNotEmpty(Setting::getValue('last_backup_at'));
        $this->assertDatabaseHas('activity_logs', ['type'=>'backup']);

        // Ubah data, lalu restore dari file backup -> data kembali seperti semula
        Product::query()->delete();
        Customer::query()->delete();
        $file = UploadedFile::fake()->createWithContent('backup-simo.json', json_encode($payload));
        $this->actingAs($user)->post('/settings/backup/restore', ['backup_file'=>$file,'confirm'=>1])
            ->assertRedirect(route('settings.backup'));
        $this->assertDatabaseHas('products', ['name'=>'Produk Backup']);
        $this->assertDatabaseHas('customers', ['name'=>'Pelanggan Backup']);
        $this->assertDatabaseHas('activity_logs', ['type'=>'restore']);

        // File bukan backup SIMO ditolak
        $bad = UploadedFile::fake()->createWithContent('salah.json', '{"bukan":"backup"}');
        $this->actingAs($user)->post('/settings/backup/restore', ['backup_file'=>$bad,'confirm'=>1])
            ->assertSessionHas('error');
    }

    public function test_tombol_transaksi_baru_tidak_dobel_di_layout(): void {
        $user = User::factory()->create();
        $html = $this->actingAs($user)->get('/dashboard')->assertOk()->getContent();
        // Hanya tombol header dashboard + menu accordion "Buat Transaksi Baru";
        // tidak ada tombol di topbar samping pencarian / kartu sidebar.
        $this->assertSame(1, substr_count($html, '> Transaksi Baru</a>'));
        $this->assertStringContainsString('Buat Transaksi Baru', $html);
    }
}
