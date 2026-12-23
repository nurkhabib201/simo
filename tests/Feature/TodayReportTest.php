<?php
namespace Tests\Feature;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class TodayReportTest extends TestCase {
    use RefreshDatabase;
    private function admin(): User { return User::factory()->create(['role'=>'admin','is_active'=>true]); }
    private function kasir(): User { return User::factory()->create(['role'=>'kasir','is_active'=>true]); }
    private function product(string $sku, string $category, float $cost, float $sell): Product {
        $cat = Category::firstOrCreate(['slug'=>$category], ['name'=>ucfirst($category),'is_active'=>true]);
        return Product::create(['sku'=>$sku,'name'=>'Produk '.$sku,'category'=>$category,'category_id'=>$cat->id,
            'purchase_price'=>$cost,'selling_price'=>$sell,'stock'=>20,'min_stock'=>1,'unit'=>'pcs','is_active'=>true]);
    }

    public function test_kasir_laporan_hari_ini_saja_tanpa_laba_hpp_dan_admin_tetap_lengkap(): void {
        $admin = $this->admin(); $kasir = $this->kasir();
        // Harga beli dibuat unik agar terbukti tidak bocor ke halaman kasir.
        $frame = $this->product('FRM-TODAY','frame',111111,200000);
        $lens = $this->product('LEN-TODAY','lensa',77777,150000);
        $acc = $this->product('ACC-TODAY','aksesori',33333,100000);
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        // Kemarin: lunas tunai 150rb — tidak boleh tampil sama sekali.
        $kemarin = Customer::create(['name'=>'Pembeli Kemarin Unik']);
        $this->actingAs($kasir)->post('/transactions', [
            'customer_id'=>$kemarin->id,'lens_id'=>$lens->id,'transaction_date'=>$yesterday,
            'payment_method'=>'tunai','cash_received'=>150000,
        ])->assertRedirect();
        $trxKemarin = Transaction::latest('id')->firstOrFail();

        // Hari ini: A DP tunai, B QRIS lunas, C EDC lunas, D DP transfer.
        $a = Customer::create(['name'=>'Pembeli Hari Ini A']);
        $this->actingAs($kasir)->post('/transactions', [
            'customer_id'=>$a->id,'frame_id'=>$frame->id,'transaction_date'=>$today,
            'payment_method'=>'tunai','cash_received'=>50000,
        ])->assertRedirect();
        $b = Customer::create(['name'=>'Pembeli Hari Ini B']);
        $this->actingAs($kasir)->post('/transactions', [
            'customer_id'=>$b->id,'lens_id'=>$lens->id,'transaction_date'=>$today,
            'payment_method'=>'qris','qris_provider'=>'Bank Jateng','qris_amount'=>150000,
        ])->assertRedirect();
        $c = Customer::create(['name'=>'Pembeli Hari Ini C']);
        $this->actingAs($kasir)->post('/transactions', [
            'customer_id'=>$c->id,'frame_id'=>$frame->id,'transaction_date'=>$today,
            'payment_method'=>'edc','edc_provider'=>'Bank Jateng','edc_amount'=>200000,
        ])->assertRedirect();
        $d = Customer::create(['name'=>'Pembeli Hari Ini D']);
        $this->actingAs($kasir)->post('/transactions', [
            'customer_id'=>$d->id,'accessory_id'=>$acc->id,'transaction_date'=>$today,
            'payment_method'=>'transfer','transfer_provider'=>'BCA','transfer_amount'=>40000,
        ])->assertRedirect();
        // Hari ini tapi batal (admin): tidak dihitung & tidak ditampilkan.
        $batal = Customer::create(['name'=>'Pembeli Batal Hari Ini']);
        $this->actingAs($kasir)->post('/transactions', [
            'customer_id'=>$batal->id,'accessory_id'=>$acc->id,'transaction_date'=>$today,
        ])->assertRedirect();
        $trxBatal = Transaction::latest('id')->firstOrFail();
        $this->actingAs($admin)->patch("/transactions/{$trxBatal->id}/status", ['status'=>'batal'])->assertRedirect();

        // Total hari ini 650rb/4 trx, dibayar 440rb, sisa 210rb,
        // DP sebagian 2 trx senilai 90rb. Parameter tanggal apa pun diabaikan.
        foreach (['/reports/today', "/reports/today?date={$yesterday}",
                  "/reports/today?from={$yesterday}&to={$yesterday}&preset=custom",
                  '/reports/today?preset=bulanan'] as $url) {
            $response = $this->actingAs($kasir)->get($url)->assertOk()
                ->assertViewIs('reports.today')
                ->assertSee('Laporan Hari Ini')->assertSee('Total Penjualan Hari Ini')
                ->assertSee('Rp650.000')->assertSee('DP / Sudah Dibayar')->assertSee('Rp440.000')
                ->assertSee('Sisa Tagihan')->assertSee('Rp210.000')
                ->assertSee('Pembeli Hari Ini A')->assertSee('Pembeli Hari Ini D')
                ->assertSee('Tunai')->assertSee('QRIS')->assertSee('EDC Bank')->assertSee('Transfer')
                ->assertSee('Bank Jateng')->assertSee('BCA')
                ->assertDontSee('Pembeli Kemarin Unik')->assertDontSee($trxKemarin->code)
                ->assertDontSee('Pembeli Batal Hari Ini')->assertDontSee($trxBatal->code)
                ->assertDontSee('Laba')->assertDontSee('HPP')->assertDontSee('Margin')
                ->assertDontSee('Harga Beli')->assertDontSee('Rp111.111')->assertDontSee('Rp77.777')
                ->assertDontSee('Laporan Keuangan')->assertDontSee('Ringkasan Laporan')
                ->assertDontSee('Export CSV');
            $summary = $response->viewData('summary');
            $this->assertSame(4, $summary['count']);
            $this->assertEquals(650000, $summary['total_sales']);
            $this->assertEquals(440000, $summary['paid']);
            $this->assertEquals(210000, $summary['remaining']);
            $this->assertSame(2, $summary['dp_count']);
            $this->assertEquals(90000, $summary['dp_amount']);
            foreach (['hpp','gross_profit','margin_percent','cost_price','purchase_price'] as $key) {
                $this->assertArrayNotHasKey($key, $summary);
            }
            $transactions = $response->viewData('transactions');
            $this->assertCount(4, $transactions);
            foreach ($transactions as $t) {
                foreach (['hpp','gross_profit','margin_percent','cost_price','purchase_price','items'] as $key) {
                    $this->assertObjectNotHasProperty($key, $t);
                }
            }
            $byMethod = collect($response->viewData('byMethod'))->keyBy('method');
            $this->assertEquals(50000, $byMethod['tunai']->total_nilai);
            $this->assertEquals(150000, $byMethod['qris']->total_nilai);
            $this->assertEquals(200000, $byMethod['edc']->total_nilai);
            $this->assertEquals(40000, $byMethod['transfer']->total_nilai);
            $this->assertEquals(440000, $response->viewData('receiptsTotal'));
        }
        $this->assertSame(url('/reports/today'), route('reports.today'));

        // Laporan lengkap/keuangan + export tetap khusus admin.
        foreach (['/reports','/reports/finance','/reports/finance?preset=harian',
                  '/reports/export-csv','/reports/export-finance-csv'] as $url) {
            $this->actingAs($kasir)->get($url)->assertForbidden();
        }
        // Admin: laporan hari ini + keuangan lengkap sama-sama bisa.
        $this->actingAs($admin)->get('/reports/today')->assertOk()
            ->assertSee('Laporan Hari Ini')->assertSee('Rp650.000')->assertSee('Pembeli Hari Ini A');
        $this->actingAs($admin)->get('/reports/finance?preset=harian')->assertOk()
            ->assertSee('Laporan Keuangan')->assertSee('Laba Kotor');
        $this->actingAs($admin)->get('/reports')->assertOk();

        // Sidebar kasir: Dashboard, Transaksi, Laporan Hari Ini saja.
        $this->actingAs($kasir)->get('/dashboard')->assertOk()
            ->assertSee('>Dashboard<', false)->assertSee('>Transaksi<', false)
            ->assertSee('>Laporan<', false)->assertSee('Laporan Hari Ini')
            ->assertSee('/reports/today', false)
            ->assertDontSee('>Master Data<', false)->assertDontSee('>Pengaturan<', false)
            ->assertDontSee('Ringkasan Laporan')->assertDontSee('Laporan Keuangan')
            ->assertDontSee('Export CSV');
        // Sidebar admin tetap lengkap + item Hari Ini di grup Laporan.
        $this->actingAs($admin)->get('/dashboard')->assertOk()
            ->assertSee('Laporan Hari Ini')->assertSee('Ringkasan Laporan')
            ->assertSee('Laporan Keuangan')->assertSee('>Pengaturan<', false);
    }

    public function test_pelunasan_hari_ini_masuk_penerimaan_tapi_transaksi_kemarin_tidak_masuk_penjualan(): void {
        $kasir = $this->kasir();
        $frame = $this->product('FRM-PELUNASAN','frame',100000,200000);
        $customer = Customer::create(['name'=>'Pembeli DP Kemarin']);
        // Transaksi kemarin DP tunai 50rb, hari ini dilunasi 150rb.
        $this->actingAs($kasir)->post('/transactions', [
            'customer_id'=>$customer->id,'frame_id'=>$frame->id,
            'transaction_date'=>now()->subDay()->toDateString(),
            'payment_method'=>'tunai','cash_received'=>50000,
        ])->assertRedirect();
        $trx = Transaction::latest('id')->firstOrFail();
        $this->actingAs($kasir)->post("/transactions/{$trx->id}/payments", [
            'payment_method'=>'tunai','cash_received'=>150000,
        ])->assertRedirect();

        $response = $this->actingAs($kasir)->get('/reports/today')->assertOk()
            // Uang pelunasan diterima hari ini tampil di penerimaan...
            ->assertSee('Total Penerimaan Hari Ini')->assertSee('Rp150.000')
            // ...tetapi transaksi kemarin tidak masuk penjualan/daftar hari ini.
            ->assertDontSee('Pembeli DP Kemarin')->assertDontSee($trx->code)
            ->assertSee('Belum ada transaksi hari ini');
        $summary = $response->viewData('summary');
        $this->assertSame(0, $summary['count']);
        $this->assertEquals(0, $summary['total_sales']);
        $this->assertEquals(150000, $response->viewData('receiptsTotal'));
    }

    public function test_tamu_dialihkan_ke_login(): void {
        $this->get('/reports/today')->assertRedirect(route('login'));
    }
}
