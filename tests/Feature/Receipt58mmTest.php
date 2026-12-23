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

/** Struk 58mm: default kertas 58, @page 58mm margin 0, builder ESC/POS menjaga newline. */
class Receipt58mmTest extends TestCase {
    use RefreshDatabase;

    public function test_default_kertas_struk_dan_printer_58mm(): void {
        $this->assertSame('58', Setting::DEFAULTS['receipt_paper_width']);
        $this->assertSame('58', Setting::DEFAULTS['printer_paper_width']);
        $this->assertSame('58', Setting::getValue('receipt_paper_width'));
        $this->assertSame('58', Setting::getValue('printer_paper_width'));
    }

    public function test_builder_escpos_menjaga_newline_dan_font_a(): void {
        foreach ([public_path('js/simo-printer.js'), base_path('docs/simo-printer.js')] as $file) {
            $js = file_get_contents($file);
            // Bug lama: clean() membuang "\n" sehingga struk tanpa ganti baris.
            $this->assertStringContainsString('split("\\n").map(clean).join("\\n")', $js, $file);
            $this->assertStringContainsString('0x1b, 0x4d, 0x00', $js, $file); // Font A 32 kolom
            $this->assertStringContainsString('0x1b, 0x33, 30', $js, $file);   // line spacing tetap
            $this->assertStringContainsString('paperWidth: "58"', $js, $file); // default 58mm
        }
        $this->assertSame(
            file_get_contents(public_path('js/simo-printer.js')),
            file_get_contents(base_path('docs/simo-printer.js')),
            'simo-printer.js simulator & Laravel harus identik'
        );
    }

    public function test_nota_cetak_58mm_page_margin_nol_dan_label_pendek(): void {
        $kasir = User::factory()->create(['role'=>'kasir','is_active'=>true]);
        $category = Category::firstOrCreate(['slug'=>'frame'], ['name'=>'Frame','is_active'=>true]);
        $frame = Product::create(['sku'=>'FRM-58','name'=>'Frame Aviator Hitam Metal Premium','category'=>'frame',
            'category_id'=>$category->id,'purchase_price'=>250000,'selling_price'=>450000,
            'stock'=>10,'min_stock'=>3,'unit'=>'pcs','is_active'=>true]);
        $customer = Customer::create(['name'=>'Budi Santoso Wijayakusuma','phone'=>'081234567890']);
        $this->actingAs($kasir)->post('/transactions', [
            'customer_id'=>$customer->id,'frame_id'=>$frame->id,
            'transaction_date'=>now()->toDateString(),'pickup_date'=>now()->addDays(2)->toDateString(),
            'paid_amount'=>450000,'payment_method'=>'qris','payment_provider'=>'Bank Jateng',
            'payment_reference'=>'QRIS-JTG-20261223-000123456789ABCDEF',
        ])->assertRedirect();
        $trx = Transaction::latest('id')->first();

        $this->actingAs($kasir)->get(route('transactions.print', $trx))->assertOk()
            ->assertSee('@page{size:58mm auto;margin:0}', false)
            ->assertSee('width:58mm', false)
            ->assertSee('>Nota</span>', false)
            ->assertSee('>Ambil</span>', false)
            ->assertSee('paperWidth:"58"', false);
    }
}
