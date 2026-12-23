<?php
namespace Tests\Feature;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionActionMenuTest extends TestCase {
    use RefreshDatabase;

    private User $admin;
    private User $kasir;
    private Customer $customer;
    private Product $frame;
    private Product $lens;

    protected function setUp(): void {
        parent::setUp();
        $this->admin = User::factory()->create(['role'=>'admin','is_active'=>true]);
        $this->kasir = User::factory()->create(['role'=>'kasir','is_active'=>true]);
        foreach (['frame'=>'Frame','lensa'=>'Lensa'] as $slug=>$name) {
            Category::firstOrCreate(['slug'=>$slug], ['name'=>$name,'is_active'=>true]);
        }
        $this->customer = Customer::create(['name'=>'Budi Santoso','phone'=>'081234567890']);
        $this->frame = Product::create(['sku'=>'FRM-AKSI-1','name'=>'Frame Aksi','category'=>'frame',
            'category_id'=>Category::where('slug','frame')->value('id'),
            'purchase_price'=>250000,'selling_price'=>450000,'stock'=>10,'min_stock'=>3,'unit'=>'pcs','is_active'=>true]);
        $this->lens = Product::create(['sku'=>'LNS-AKSI-1','name'=>'Lensa Aksi','category'=>'lensa',
            'category_id'=>Category::where('slug','lensa')->value('id'),
            'purchase_price'=>150000,'selling_price'=>300000,'stock'=>5,'min_stock'=>3,'unit'=>'pasang','is_active'=>true]);
    }

    private function makeTransaction(array $overrides = []): Transaction {
        $this->actingAs($this->kasir)->post('/transactions', array_merge([
            'customer_id'=>$this->customer->id,'frame_id'=>$this->frame->id,
            'transaction_date'=>now()->toDateString(),'pickup_date'=>now()->addDays(3)->toDateString(),
            'discount'=>0,'paid_amount'=>200000,'payment_method'=>'tunai','cash_received'=>200000,
        ], $overrides))->assertRedirect();
        return Transaction::latest('id')->first();
    }

    public function test_kasir_hanya_cetak_ulang_admin_titik_tiga_lengkap(): void {
        $trx = $this->makeTransaction();

        $kasirHtml = $this->actingAs($this->kasir)->get('/transactions')->assertOk()
            ->assertSee('Cetak Ulang')->getContent();
        $this->assertStringNotContainsString('tx-menu-btn', $kasirHtml);
        $this->assertStringNotContainsString('Edit Transaksi', $kasirHtml);

        $this->actingAs($this->admin)->get('/transactions')->assertOk()
            ->assertSee('tx-menu-btn', false)
            ->assertSee('Lihat Detail')->assertSee('Edit Transaksi')
            ->assertSee('Cetak Ulang Struk')->assertSee('Refund')->assertSee('Hapus')
            ->assertSee(route('transactions.edit', $trx), false);
    }

    public function test_admin_edit_item_stok_dan_total_terhitung_ulang(): void {
        $trx = $this->makeTransaction(); // frame 450rb, dibayar 200rb, stok frame 9
        $this->assertSame(9, $this->frame->fresh()->stock);

        $other = Customer::create(['name'=>'Siti Rahmawati','phone'=>'081298765432']);
        $this->actingAs($this->admin)->get(route('transactions.edit', $trx))->assertOk()
            ->assertSee('Edit Transaksi '.$trx->code);

        // Ganti frame -> lensa, diskon 50rb, pelanggan & status & resep berubah.
        $this->actingAs($this->admin)->put(route('transactions.update', $trx), [
            'customer_id'=>$other->id,'lens_id'=>$this->lens->id,
            'pickup_date'=>now()->addDays(5)->toDateString(),'status'=>'diproses',
            'discount'=>50000,'od_sph'=>-2.5,'os_sph'=>-2,'pd'=>62,'notes'=>'Edit admin',
        ])->assertRedirect(route('transactions.show', $trx));

        $trx->refresh();
        $this->assertSame($other->id, $trx->customer_id);
        $this->assertSame('diproses', $trx->status);
        $this->assertEquals(300000, (float) $trx->subtotal);
        $this->assertEquals(250000, (float) $trx->total);
        $this->assertEquals(50000, (float) $trx->remaining);
        $this->assertSame('sebagian', $trx->payment_status);
        $this->assertSame(10, $this->frame->fresh()->stock, 'stok frame lama kembali');
        $this->assertSame(4, $this->lens->fresh()->stock, 'stok lensa baru berkurang');
        $this->assertDatabaseHas('activity_logs', ['type'=>'transaksi']);
    }

    public function test_edit_total_di_bawah_dibayar_ditolak_dan_item_refund_terkunci(): void {
        $trx = $this->makeTransaction(); // dibayar 200rb
        // Total baru 100rb < dibayar 200rb -> ditolak, stok tidak berubah.
        $this->actingAs($this->admin)->put(route('transactions.update', $trx), [
            'customer_id'=>$this->customer->id,'lens_id'=>$this->lens->id,'discount'=>200000,
        ])->assertSessionHasErrors('discount');
        $this->assertSame(9, $this->frame->fresh()->stock);
        $this->assertSame(5, $this->lens->fresh()->stock);

        // Setelah refund item, form edit menampilkan kunci dan item tidak berubah
        // walau request mencoba mengganti item.
        $item = $trx->items->first();
        $this->actingAs($this->admin)->post(route('transactions.items.refund', [$trx, $item]),
            ['reason'=>'garansi'])->assertRedirect();
        $this->actingAs($this->admin)->get(route('transactions.edit', $trx))->assertOk()
            ->assertSee('terkunci');
        $this->actingAs($this->admin)->put(route('transactions.update', $trx), [
            'customer_id'=>$this->customer->id,'lens_id'=>$this->lens->id,'discount'=>0,
            'notes'=>'Catatan baru',
        ])->assertRedirect(route('transactions.show', $trx));
        $this->assertSame(5, $this->lens->fresh()->stock, 'item terkunci: stok lensa tidak berkurang');
        $this->assertSame('Catatan baru', $trx->fresh()->notes);
    }

    public function test_kasir_403_edit_hapus_refund_tapi_bisa_lihat_dan_cetak(): void {
        $trx = $this->makeTransaction();
        $item = $trx->items->first();

        $this->actingAs($this->kasir)->get(route('transactions.edit', $trx))->assertForbidden();
        $this->actingAs($this->kasir)->put(route('transactions.update', $trx), [
            'customer_id'=>$this->customer->id,'frame_id'=>$this->frame->id,
        ])->assertForbidden();
        $this->actingAs($this->kasir)->delete(route('transactions.destroy', $trx))->assertForbidden();
        $this->actingAs($this->kasir)->post(route('transactions.refund-all', $trx), ['reason'=>'x'])->assertForbidden();
        $this->actingAs($this->kasir)->post(route('transactions.items.refund', [$trx, $item]), ['reason'=>'x'])->assertForbidden();

        $this->actingAs($this->kasir)->get(route('transactions.show', $trx))->assertOk();
        $this->actingAs($this->kasir)->get(route('transactions.print', $trx))->assertOk()->assertSee('Cetak Bluetooth');
        $this->assertDatabaseHas('transactions', ['id'=>$trx->id]);
    }

    public function test_admin_hapus_dari_menu_stok_kembali(): void {
        $trx = $this->makeTransaction();
        $this->assertSame(9, $this->frame->fresh()->stock);
        $this->actingAs($this->admin)->delete(route('transactions.destroy', $trx))
            ->assertRedirect(route('transactions.index'));
        $this->assertDatabaseMissing('transactions', ['id'=>$trx->id]);
        $this->assertSame(10, $this->frame->fresh()->stock);
    }
}
