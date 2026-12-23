<?php
namespace Tests\Feature;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashierPaymentTest extends TestCase {
    use RefreshDatabase;

    private User $user;
    private Customer $customer;
    private Product $frame; // Rp200.000
    private Product $lens;  // Rp150.000

    protected function setUp(): void {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->customer = Customer::create(['name'=>'Pelanggan Kasir','phone'=>'081200000001']);
        $this->frame = Product::create(['sku'=>'FRM-K','name'=>'Frame Kasir','category'=>'frame',
            'purchase_price'=>100000,'selling_price'=>200000,'stock'=>10,'min_stock'=>1,'unit'=>'pcs','is_active'=>true]);
        $this->lens = Product::create(['sku'=>'LEN-K','name'=>'Lensa Kasir','category'=>'lensa',
            'purchase_price'=>80000,'selling_price'=>150000,'stock'=>10,'min_stock'=>1,'unit'=>'pasang','is_active'=>true]);
    }

    private function createTransaction(array $payment): Transaction {
        $this->actingAs($this->user)->post('/transactions', array_merge([
            'customer_id'=>$this->customer->id,'frame_id'=>$this->frame->id,'lens_id'=>$this->lens->id,
            'transaction_date'=>now()->toDateString(),
        ], $payment))->assertRedirect();
        return Transaction::latest('id')->firstOrFail();
    } // total selalu Rp350.000

    public function test_tunai_uang_pas_lunas_tanpa_kembalian(): void {
        $trx = $this->createTransaction(['payment_method'=>'tunai','cash_received'=>350000]);
        $this->assertSame('lunas', $trx->payment_status);
        $this->assertEquals(350000, (float) $trx->paid_amount);
        $this->assertEquals(0, (float) $trx->remaining);
        $this->assertDatabaseHas('payments', [
            'transaction_id'=>$trx->id,'amount'=>350000,'payment_method'=>'tunai',
            'cash_received'=>350000,'change_amount'=>0,'user_id'=>$this->user->id,
        ]);
        $this->assertDatabaseHas('activity_logs', ['type'=>'pembayaran']);
    }

    public function test_tunai_kembalian_dihitung_server_dan_tidak_ikut_tercatat(): void {
        $trx = $this->createTransaction(['payment_method'=>'tunai','cash_received'=>500000]);
        $this->assertSame('lunas', $trx->payment_status);
        // Tercatat hanya sebesar total; kelebihan adalah kembalian.
        $this->assertEquals(350000, (float) $trx->paid_amount);
        $payment = $trx->payments()->firstOrFail();
        $this->assertEquals(500000, (float) $payment->cash_received);
        $this->assertEquals(150000, (float) $payment->change_amount);
        $this->actingAs($this->user)->get(route('transactions.show', $trx))->assertOk()
            ->assertSee('Uang diterima Rp500.000')->assertSee('Kembalian Rp150.000');
        $this->actingAs($this->user)->get(route('transactions.print', $trx))->assertOk()
            ->assertSee('Kembalian Rp150.000');
    }

    public function test_dp_tunai_uang_kurang_dari_total(): void {
        $trx = $this->createTransaction(['payment_method'=>'tunai','cash_received'=>100000]);
        $this->assertSame('sebagian', $trx->payment_status);
        $this->assertEquals(100000, (float) $trx->paid_amount);
        $this->assertEquals(250000, (float) $trx->remaining);
        $this->assertDatabaseHas('payments', [
            'transaction_id'=>$trx->id,'amount'=>100000,'cash_received'=>100000,'change_amount'=>0,
        ]);
    }

    public function test_simpan_transaksi_belum_bayar_tanpa_catatan_pembayaran(): void {
        $trx = $this->createTransaction(['payment_method'=>'tunai','cash_received'=>'']);
        $this->assertSame('belum_bayar', $trx->payment_status);
        $this->assertEquals(350000, (float) $trx->remaining);
        $this->assertSame(0, $trx->payments()->count());
        $this->assertNull($trx->payment_method);
    }

    public function test_qris_bank_jateng_tercatat_lengkap_dengan_nomor_transaksi(): void {
        $trx = $this->createTransaction([
            'payment_method'=>'qris','qris_provider'=>'Bank Jateng','qris_notes'=>'QRIS Bank Jateng',
            'qris_reference'=>'QRIS-JTG-20261223-001','qris_amount'=>350000,
        ]);
        $this->assertSame('lunas', $trx->payment_status);
        $this->assertSame('qris', $trx->payment_method);
        $this->assertDatabaseHas('payments', [
            'transaction_id'=>$trx->id,'amount'=>350000,'payment_method'=>'qris',
            'provider'=>'Bank Jateng','notes'=>'QRIS Bank Jateng',
            'reference_number'=>'QRIS-JTG-20261223-001','user_id'=>$this->user->id,
        ]);
        $this->actingAs($this->user)->get(route('transactions.show', $trx))->assertOk()
            ->assertSee('QRIS · Bank Jateng')->assertSee('QRIS-JTG-20261223-001');
        $this->actingAs($this->user)->get(route('transactions.print', $trx))->assertOk()
            ->assertSee('QRIS · Bank Jateng')->assertSee('QRIS-JTG-20261223-001');
        $log = \App\Models\ActivityLog::where('type','pembayaran')->latest('id')->firstOrFail();
        $this->assertStringContainsString('QRIS · Bank Jateng', $log->description);
        $this->assertStringContainsString('QRIS-JTG-20261223-001', $log->description);
    }

    public function test_edc_bank_jateng_tercatat_dengan_approval_dan_kartu(): void {
        $trx = $this->createTransaction([
            'payment_method'=>'edc','edc_provider'=>'Bank Jateng','edc_notes'=>'EDC Bank Jateng',
            'edc_reference'=>'APPR-482910','edc_card_type'=>'debit','edc_card_last4'=>'4321',
            'edc_amount'=>200000, // DP lewat EDC
        ]);
        $this->assertSame('sebagian', $trx->payment_status);
        $this->assertEquals(150000, (float) $trx->remaining);
        $this->assertDatabaseHas('payments', [
            'transaction_id'=>$trx->id,'amount'=>200000,'payment_method'=>'edc',
            'provider'=>'Bank Jateng','notes'=>'EDC Bank Jateng','reference_number'=>'APPR-482910',
            'card_type'=>'debit','card_last4'=>'4321',
        ]);
        $this->actingAs($this->user)->get(route('transactions.print', $trx))->assertOk()
            ->assertSee('EDC Bank · Bank Jateng')->assertSee('APPR-482910')->assertSee('Kartu Debit ****4321');
    }

    public function test_pelunasan_qris_setelah_dp_tunai(): void {
        $trx = $this->createTransaction(['payment_method'=>'tunai','cash_received'=>100000]);
        $this->actingAs($this->user)->post(route('transactions.payments.store', $trx), [
            'payment_method'=>'qris','qris_provider'=>'Bank Jateng','qris_notes'=>'QRIS Bank Jateng',
            'qris_reference'=>'QRIS-JTG-20261223-777','qris_amount'=>250000,
            'paid_at'=>now()->toDateString(),
        ])->assertRedirect()->assertSessionHas('success');
        $trx->refresh();
        $this->assertSame('lunas', $trx->payment_status);
        $this->assertEquals(0, (float) $trx->remaining);
        $this->assertSame(2, $trx->payments()->count());
        $this->assertDatabaseHas('payments', [
            'transaction_id'=>$trx->id,'amount'=>250000,'payment_method'=>'qris',
            'provider'=>'Bank Jateng','reference_number'=>'QRIS-JTG-20261223-777',
            'user_id'=>$this->user->id,
        ]);
    }

    public function test_pelunasan_tunai_dengan_kembalian(): void {
        $trx = $this->createTransaction(['payment_method'=>'tunai','cash_received'=>100000]);
        $this->actingAs($this->user)->post(route('transactions.payments.store', $trx), [
            'payment_method'=>'tunai','cash_received'=>300000,
        ])->assertRedirect();
        $this->assertSame('lunas', $trx->fresh()->payment_status);
        $this->assertDatabaseHas('payments', [
            'transaction_id'=>$trx->id,'amount'=>250000,'cash_received'=>300000,'change_amount'=>50000,
        ]);
    }

    public function test_validasi_card_last4_harus_tepat_4_angka(): void {
        foreach (['123','12345','12ab'] as $invalid) {
            $this->actingAs($this->user)->post('/transactions', [
                'customer_id'=>$this->customer->id,'frame_id'=>$this->frame->id,
                'transaction_date'=>now()->toDateString(),
                'payment_method'=>'edc','edc_provider'=>'Bank Jateng','edc_amount'=>200000,
                'edc_card_type'=>'debit','edc_card_last4'=>$invalid,
            ])->assertSessionHasErrors('edc_card_last4');
        }
        $this->assertSame(0, Transaction::count());
        $this->assertSame(10, $this->frame->fresh()->stock); // stok tidak berkurang
    }

    public function test_kelebihan_bayar_non_tunai_ditolak(): void {
        $this->actingAs($this->user)->post('/transactions', [
            'customer_id'=>$this->customer->id,'frame_id'=>$this->frame->id,
            'transaction_date'=>now()->toDateString(),
            'payment_method'=>'qris','qris_provider'=>'Bank Jateng','qris_amount'=>500000,
        ])->assertSessionHasErrors('qris_amount');
        $this->assertSame(0, Transaction::count());

        $trx = $this->createTransaction(['payment_method'=>'tunai','cash_received'=>100000]);
        $this->actingAs($this->user)->post(route('transactions.payments.store', $trx), [
            'payment_method'=>'edc','edc_provider'=>'BRI','edc_amount'=>999999,
        ])->assertSessionHasErrors('edc_amount');
        $this->assertEquals(250000, (float) $trx->fresh()->remaining);
        $this->assertSame(1, $trx->payments()->count());
    }

    public function test_provider_dan_metode_tidak_valid_ditolak(): void {
        $this->actingAs($this->user)->post('/transactions', [
            'customer_id'=>$this->customer->id,'frame_id'=>$this->frame->id,
            'transaction_date'=>now()->toDateString(),
            'payment_method'=>'qris','qris_provider'=>'Bank Fiktif','qris_amount'=>200000,
        ])->assertSessionHasErrors('qris_provider');
        $this->actingAs($this->user)->post('/transactions', [
            'customer_id'=>$this->customer->id,'frame_id'=>$this->frame->id,
            'transaction_date'=>now()->toDateString(),
            'payment_method'=>'bitcoin','paid_amount'=>200000,
        ])->assertSessionHasErrors('payment_method');
        $this->assertSame(0, Transaction::count());
    }

    public function test_laporan_penerimaan_per_metode(): void {
        $make = function (string $code, string $status, array $payments) {
            $trx = Transaction::create([
                'code'=>$code,'customer_id'=>$this->customer->id,'user_id'=>$this->user->id,
                'transaction_date'=>now()->toDateString(),'status'=>$status,
                'subtotal'=>1000000,'discount'=>0,'total'=>1000000,
                'paid_amount'=>collect($payments)->sum('amount'),'remaining'=>0,
            ]);
            foreach ($payments as $payment) {
                $trx->payments()->create(array_merge(['paid_at'=>now()->toDateString()], $payment));
            }
            return $trx;
        };
        $make('TRX-LAP-1', 'diambil', [
            ['amount'=>100000,'payment_method'=>'tunai','cash_received'=>100000,'change_amount'=>0],
            ['amount'=>200000,'payment_method'=>'qris','provider'=>'Bank Jateng','reference_number'=>'QRIS-1'],
        ]);
        $make('TRX-LAP-2', 'selesai', [
            ['amount'=>300000,'payment_method'=>'edc','provider'=>'Bank Jateng'],
            ['amount'=>50000,'payment_method'=>'kartu'], // metode lama -> EDC Bank
            ['amount'=>400000,'payment_method'=>'transfer','provider'=>'BRI'],
            ['amount'=>999000,'payment_method'=>'tunai','paid_at'=>now()->subMonths(2)->toDateString()], // di luar periode
        ]);
        $make('TRX-LAP-3', 'batal', [
            ['amount'=>777000,'payment_method'=>'qris','provider'=>'Bank Jateng'], // nota batal tidak dihitung
        ]);

        $from = now()->startOfMonth()->toDateString();
        $to = now()->toDateString();
        $response = $this->actingAs($this->user)->get(route('reports.index', ['from'=>$from,'to'=>$to]))
            ->assertOk()->assertSee('Penerimaan per Metode Pembayaran')
            ->assertSee('EDC Bank')->assertSee('Rp350.000');
        $byMethod = collect($response->viewData('byMethod'))->keyBy('method');
        $this->assertSame(1, $byMethod['tunai']->frekuensi);
        $this->assertEquals(100000, $byMethod['tunai']->total_nilai);
        $this->assertSame(1, $byMethod['qris']->frekuensi);
        $this->assertEquals(200000, $byMethod['qris']->total_nilai);
        $this->assertSame(2, $byMethod['edc']->frekuensi); // edc + kartu lama
        $this->assertEquals(350000, $byMethod['edc']->total_nilai);
        $this->assertEquals(400000, $byMethod['transfer']->total_nilai);
        $this->assertEquals(1050000, $response->viewData('byMethodTotal'));
    }

    public function test_panel_kasir_tampil_di_form_buat_dan_pelunasan(): void {
        $this->actingAs($this->user)->get(route('transactions.create'))->assertOk()
            ->assertSee('Pembayaran Kasir')->assertSee('Uang Pas')->assertSee('QRIS Bank Jateng')
            ->assertSee('EDC Bank Jateng')->assertSee('mesin QRIS bank')
            ->assertSee('Bayar &amp; Simpan Transaksi', false);
        $trx = $this->createTransaction(['payment_method'=>'tunai','cash_received'=>100000]);
        $this->actingAs($this->user)->get(route('transactions.show', $trx))->assertOk()
            ->assertSee('Sisa Tagihan')->assertSee('Bayar / Lunasi')->assertSee('Uang Pas');
    }

    public function test_seeder_demo_pembayaran_bervariasi_dan_idempoten(): void {
        $this->seed();
        $trxCount = Transaction::count();
        $paymentCount = Payment::count();
        $stockFrame = Product::where('sku','FRM-001')->firstOrFail()->stock;
        $this->assertDatabaseHas('payments', [
            'payment_method'=>'qris','provider'=>'Bank Jateng','notes'=>'QRIS Bank Jateng',
            'reference_number'=>'QRIS-JTG-20261223-001',
        ]);
        $this->assertDatabaseHas('payments', [
            'payment_method'=>'edc','provider'=>'Bank Jateng','notes'=>'EDC Bank Jateng',
            'reference_number'=>'APPR-482910','card_type'=>'debit','card_last4'=>'4321',
        ]);
        $this->assertTrue(Payment::where('payment_method','tunai')
            ->where('change_amount','>',0)->exists(), 'Ada demo tunai dengan kembalian');
        $this->assertTrue(Payment::where('payment_method','transfer')
            ->whereNotNull('reference_number')->exists(), 'Ada demo transfer berreferensi');

        $this->seed(); // seed ulang tidak menduplikasi
        $this->assertSame($trxCount, Transaction::count());
        $this->assertSame($paymentCount, Payment::count());
        $this->assertSame($stockFrame, Product::where('sku','FRM-001')->firstOrFail()->stock);
    }
}
