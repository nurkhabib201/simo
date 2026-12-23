<?php
namespace Tests\Feature;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class SimoTest extends TestCase {
    use RefreshDatabase;
    public function test_guest_diarahkan_ke_login(): void {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('SIMO');
    }
    public function test_admin_bisa_login_dan_melihat_dashboard(): void {
        $user = User::factory()->create(['email'=>'admin@simo.test']);
        $this->post('/login', ['email'=>'admin@simo.test','password'=>'password'])
            ->assertRedirect(route('dashboard'));
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Dashboard SIMO');
    }
    public function test_buat_transaksi_mengurangi_stok_dan_menghitung_sisa(): void {
        $user = User::factory()->create();
        $customer = Customer::create(['name'=>'Budi Santoso','phone'=>'081234567890']);
        $frame = Product::create(['sku'=>'FRM-T','name'=>'Frame Uji','category'=>'frame',
            'purchase_price'=>100000,'selling_price'=>200000,'stock'=>5,'min_stock'=>1,'unit'=>'pcs','is_active'=>true]);
        $lens = Product::create(['sku'=>'LEN-T','name'=>'Lensa Uji','category'=>'lensa',
            'purchase_price'=>80000,'selling_price'=>150000,'stock'=>7,'min_stock'=>1,'unit'=>'pasang','is_active'=>true]);
        $response = $this->actingAs($user)->post('/transactions', [
            'customer_id'=>$customer->id,'frame_id'=>$frame->id,'lens_id'=>$lens->id,
            'transaction_date'=>now()->toDateString(),'pickup_date'=>now()->addDays(3)->toDateString(),
            'discount'=>50000,'paid_amount'=>100000,'payment_method'=>'transfer',
            'od_sph'=>-2.25,'od_cyl'=>-0.5,'od_axis'=>180,'os_sph'=>-2.0,'pd'=>62,
        ]);
        $trx = \App\Models\Transaction::first();
        $response->assertRedirect(route('transactions.show', $trx));
        $this->assertSame(4, $frame->fresh()->stock);
        $this->assertSame(6, $lens->fresh()->stock);
        $this->assertEquals(300000, (float)$trx->total);   // 200rb+150rb-50rb
        $this->assertEquals(200000, (float)$trx->remaining);
        $this->assertSame('sebagian', $trx->payment_status);
        // Pelunasan
        $this->actingAs($user)->post(route('transactions.payments.store',$trx),
            ['amount'=>200000,'payment_method'=>'qris'])->assertRedirect();
        $this->assertSame('lunas', $trx->fresh()->payment_status);
        $this->assertEquals(0, (float)$trx->fresh()->remaining);
    }
    public function test_batalkan_transaksi_mengembalikan_stok_sekali_saja(): void {
        $user = User::factory()->create();
        $customer = Customer::create(['name'=>'Siti Rahmawati']);
        $frame = Product::create(['sku'=>'FRM-B','name'=>'Frame Batal','category'=>'frame',
            'purchase_price'=>100000,'selling_price'=>200000,'stock'=>3,'min_stock'=>1,'unit'=>'pcs','is_active'=>true]);
        $this->actingAs($user)->post('/transactions', [
            'customer_id'=>$customer->id,'frame_id'=>$frame->id,
            'transaction_date'=>now()->toDateString(),'paid_amount'=>0,
        ]);
        $trx = \App\Models\Transaction::first();
        $this->assertSame(2, $frame->fresh()->stock);
        $this->actingAs($user)->patch(route('transactions.status',$trx), ['status'=>'batal']);
        $this->assertSame(3, $frame->fresh()->stock);
        // Hapus setelah batal: stok tidak boleh kembali dua kali
        $this->actingAs($user)->delete(route('transactions.destroy',$trx));
        $this->assertSame(3, $frame->fresh()->stock);
        $this->assertDatabaseMissing('transactions', ['id'=>$trx->id]);
    }
}
