<?php
namespace Tests\Feature;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchableSelectTest extends TestCase {
    use RefreshDatabase;

    public function test_form_transaksi_memakai_combobox_ketik_cari(): void {
        $user = User::factory()->create();
        Customer::create(['name'=>'Siti Rahmawati','phone'=>'082198765432']);
        Product::create(['sku'=>'FRM-SITI','name'=>'Frame Titanium','brand'=>'RayBan Style','category'=>'frame',
            'purchase_price'=>100000,'selling_price'=>450000,'stock'=>5,'min_stock'=>1,'unit'=>'pcs','is_active'=>true]);
        Product::create(['sku'=>'LEN-HABIS','name'=>'Lensa Habis','brand'=>'Essilor Style','category'=>'lensa',
            'purchase_price'=>80000,'selling_price'=>300000,'stock'=>0,'min_stock'=>1,'unit'=>'pasang','is_active'=>true]);

        $html = $this->actingAs($user)->get(route('transactions.create'))->assertOk()
            ->assertSee('Ketik nama / no HP pelanggan')
            ->assertSee('Ketik nama / merek / SKU frame')
            ->assertSee('data-search="siti rahmawati 082198765432"', false)
            ->assertSee('data-search="frame titanium rayban style frm-siti"', false)
            ->assertSee('Stok habis')
            ->getContent();
        // 4 combobox: pelanggan, frame, lensa, aksesori; bukan dropdown <select> item lagi.
        $this->assertSame(4, substr_count($html, 'data-combo '));
        $this->assertStringNotContainsString('name="frame_id" class="form-select', $html);
        // Produk stok habis ditandai disabled agar tidak bisa dipilih.
        $this->assertMatchesRegularExpression('/data-label="Essilor Style Lensa Habis"[^>]*data-disabled="1"/s', $html);
    }

    public function test_opname_dan_form_produk_memakai_combobox(): void {
        $user = User::factory()->create();
        $category = Category::firstOrCreate(['slug'=>'frame'], ['name'=>'Frame','is_active'=>true]);
        Supplier::create(['name'=>'PT Optik Nusantara','city'=>'Jakarta','contact_person'=>'Bapak Hadi','is_active'=>true]);
        Product::create(['sku'=>'FRM-OP','name'=>'Frame Opname','brand'=>'Titan Pro','category'=>'frame',
            'category_id'=>$category->id,'purchase_price'=>100000,'selling_price'=>200000,
            'stock'=>0,'min_stock'=>1,'unit'=>'pcs','is_active'=>true]);

        $this->actingAs($user)->get(route('stock-opnames.create'))->assertOk()
            ->assertSee('Ketik nama / merek / SKU produk')
            ->assertSee('data-search="frame opname titan pro frm-op"', false);
        $this->actingAs($user)->get(route('products.create'))->assertOk()
            ->assertSee('Ketik nama kategori')
            ->assertSee('Ketik nama / kota / kontak supplier')
            ->assertSee('data-search="pt optik nusantara jakarta bapak hadi', false);
    }
}
