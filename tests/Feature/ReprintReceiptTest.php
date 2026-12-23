<?php
namespace Tests\Feature;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReprintReceiptTest extends TestCase {
    use RefreshDatabase;

    private function makeTransaction(User $user): Transaction {
        $category = Category::firstOrCreate(['slug'=>'frame'], ['name'=>'Frame','is_active'=>true]);
        $frame = Product::create(['sku'=>'FRM-CETAK-'.uniqid(),'name'=>'Frame Cetak Ulang','category'=>'frame',
            'category_id'=>$category->id,'purchase_price'=>250000,'selling_price'=>450000,
            'stock'=>10,'min_stock'=>3,'unit'=>'pcs','is_active'=>true]);
        $customer = Customer::create(['name'=>'Budi Santoso','phone'=>'081234567890']);
        $this->actingAs($user)->post('/transactions', [
            'customer_id'=>$customer->id,'frame_id'=>$frame->id,
            'transaction_date'=>now()->toDateString(),'paid_amount'=>450000,
            'payment_method'=>'tunai','cash_received'=>500000,
        ])->assertRedirect();
        return Transaction::latest('id')->first();
    }

    public function test_daftar_transaksi_ada_cetak_ulang_untuk_kasir_dan_admin(): void {
        $kasir = User::factory()->create(['role'=>'kasir','is_active'=>true]);
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true]);
        $trx = $this->makeTransaction($kasir);

        foreach ([$kasir, $admin] as $user) {
            $this->actingAs($user)->get('/transactions')->assertOk()
                ->assertSee('Cetak Ulang')
                ->assertSee(route('transactions.print', $trx), false);
            // Halaman nota (cetak ulang): tombol Bluetooth + Browser
            $this->actingAs($user)->get(route('transactions.print', $trx))->assertOk()
                ->assertSee('Cetak Bluetooth')
                ->assertSee('Cetak Browser')
                ->assertSee('Cetak RawBT')
                ->assertSee($trx->code);
            // Detail: tombol cetak jelas
            $this->actingAs($user)->get(route('transactions.show', $trx))->assertOk()
                ->assertSee('Cetak Nota')
                ->assertSee('Cetak Bluetooth');
        }
    }

    public function test_setelah_bayar_detail_menampilkan_banner_cetak_struk(): void {
        $kasir = User::factory()->create(['role'=>'kasir','is_active'=>true]);
        $trx = $this->makeTransaction($kasir);
        $this->actingAs($kasir)->withSession(['auto_print_tx'=>$trx->id])
            ->get(route('transactions.show', $trx))->assertOk()
            ->assertSee('Pembayaran berhasil')
            ->assertSee('Cetak Struk Bluetooth')
            ->assertSee('Cetak RawBT');
    }

    public function test_kasir_tidak_bisa_hapus_refund_edit_admin_bisa(): void {
        $kasir = User::factory()->create(['role'=>'kasir','is_active'=>true]);
        $admin = User::factory()->create(['role'=>'admin','is_active'=>true]);
        $trx = $this->makeTransaction($kasir);
        $item = $trx->items->first();

        $this->actingAs($kasir)->delete(route('transactions.destroy', $trx))->assertForbidden();
        $this->actingAs($kasir)->post(route('transactions.refund-all', $trx), ['reason'=>'coba'])->assertForbidden();
        $this->actingAs($kasir)->post(route('transactions.items.refund', [$trx, $item]), ['reason'=>'coba'])->assertForbidden();
        $this->assertDatabaseHas('transactions', ['id'=>$trx->id]);

        // Admin bisa refund per item lalu hapus transaksi lain
        $this->actingAs($admin)->post(route('transactions.items.refund', [$trx, $item]), ['reason'=>'garansi'])
            ->assertRedirect();
        $trx2 = $this->makeTransaction($admin);
        $this->actingAs($admin)->delete(route('transactions.destroy', $trx2))->assertRedirect();
        $this->assertDatabaseMissing('transactions', ['id'=>$trx2->id]);
    }
}
