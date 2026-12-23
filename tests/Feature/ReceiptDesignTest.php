<?php
namespace Tests\Feature;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class ReceiptDesignTest extends TestCase {
    use RefreshDatabase;
    private const FOOTER = 'Barang yang sudah dibeli tidak bisa dikembalikan, kecuali ada perjanjian/garansi. Terima kasih.';

    private function makePaidTransaction(User $user): Transaction {
        $category = Category::firstOrCreate(['slug'=>'frame'], ['name'=>'Frame','is_active'=>true]);
        $frame = Product::create(['sku'=>'FRM-NOTA','name'=>'Frame Aviator Hitam','category'=>'frame',
            'category_id'=>$category->id,'purchase_price'=>250000,'selling_price'=>450000,
            'stock'=>10,'min_stock'=>3,'unit'=>'pcs','is_active'=>true]);
        $customer = Customer::create(['name'=>'Budi Santoso','phone'=>'081234567890']);
        $this->actingAs($user)->post('/transactions', [
            'customer_id'=>$customer->id,'frame_id'=>$frame->id,
            'transaction_date'=>now()->toDateString(),'paid_amount'=>450000,
            'payment_method'=>'qris','payment_provider'=>'Bank Jateng',
            'payment_reference'=>'QRIS-JTG-001',
            'od_sph'=>-2.25,'od_cyl'=>-0.50,'od_axis'=>180,'os_sph'=>-2.00,'os_cyl'=>-0.25,'os_axis'=>175,'pd'=>62,
        ])->assertRedirect();
        return Transaction::latest('id')->first();
    }

    public function test_default_footer_adalah_footer_garansi(): void {
        $this->assertSame(self::FOOTER, Setting::DEFAULTS['receipt_footer']);
        $this->assertSame(self::FOOTER, Setting::getValue('receipt_footer'));
    }

    public function test_nota_cetak_ada_logo_footer_stamp_dan_resep(): void {
        $user = User::factory()->create(['name'=>'Kasir Magang','role'=>'kasir','is_active'=>true]);
        $trx = $this->makePaidTransaction($user);
        // Tanpa logo upload -> logo SIMO
        $this->actingAs($user)->get(route('transactions.print', $trx))->assertOk()
            ->assertSee('images/simo-logo.svg', false)
            ->assertSee(self::FOOTER)
            ->assertSee('LUNAS')
            ->assertSee('RESEP MATA')
            ->assertSee('Kasir Magang')
            ->assertSee('Budi Santoso')
            ->assertSee('1 x Rp450.000');
    }

    public function test_preview_struk_pengaturan_ada_logo_dan_footer(): void {
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true]);
        $this->actingAs($admin)->get('/settings/receipt')->assertOk()
            ->assertSee('images/simo-logo.svg', false)
            ->assertSee(self::FOOTER)
            ->assertSee('RESEP MATA');
    }

    public function test_detail_transaksi_data_printer_ada_logo_dan_footer(): void {
        $user = User::factory()->create(['role'=>'admin','is_active'=>true]);
        $trx = $this->makePaidTransaction($user);
        $this->actingAs($user)->get(route('transactions.show', $trx))->assertOk()
            ->assertSee('simo-logo.svg', false)
            ->assertSee('tidak bisa dikembalikan', false);
    }
}
