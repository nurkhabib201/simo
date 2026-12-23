<?php
namespace Tests\Feature;
use App\Models\Category;
use App\Models\Customer;
use App\Models\EmployeeEvaluation;
use App\Models\EyeExamination;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Support\FinanceReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class MedicalFinanceEmployeeTest extends TestCase {
    use RefreshDatabase;
    private function admin(): User { return User::factory()->create(['role'=>'admin','is_active'=>true]); }
    private function kasir(): User { return User::factory()->create(['role'=>'kasir','is_active'=>true]); }
    private function product(string $sku, string $category, float $cost, float $sell): Product {
        $cat = Category::firstOrCreate(['slug'=>$category], ['name'=>ucfirst($category),'is_active'=>true]);
        return Product::create(['sku'=>$sku,'name'=>'Produk '.$sku,'category'=>$category,'category_id'=>$cat->id,
            'purchase_price'=>$cost,'selling_price'=>$sell,'stock'=>20,'min_stock'=>1,'unit'=>'pcs','is_active'=>true]);
    }

    public function test_rekam_medis_crud_admin_kasir_403_dan_timeline_pelanggan(): void {
        $admin = $this->admin(); $kasir = $this->kasir();
        $customer = Customer::create(['name'=>'Pasien Uji','phone'=>'0812']);
        $payload = ['customer_id'=>$customer->id,'user_id'=>$admin->id,
            'examined_at'=>now()->toDateString(),'complaint'=>'Mata lelah membaca',
            'visus_od'=>'6/12','visus_os'=>'6/9',
            'od_sph'=>-2.25,'od_cyl'=>-0.50,'od_axis'=>180,'os_sph'=>-2.00,'os_cyl'=>-0.75,'os_axis'=>170,'pd'=>62,
            'recommendation'=>'Lensa anti radiasi','next_control_date'=>now()->addMonths(6)->toDateString()];
        $this->actingAs($admin)->post('/eye-examinations', $payload)->assertRedirect();
        $exam = EyeExamination::firstOrFail();
        $this->assertSame('6/12', $exam->visus_od);
        $this->assertDatabaseHas('activity_logs', ['type'=>'rekam_medis']);
        foreach (['/eye-examinations','/eye-examinations/create',"/eye-examinations/{$exam->id}","/eye-examinations/{$exam->id}/edit"] as $url) {
            $this->actingAs($kasir)->get($url)->assertForbidden();
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($kasir)->post('/eye-examinations', $payload)->assertForbidden();
        $this->actingAs($kasir)->put("/eye-examinations/{$exam->id}", $payload)->assertForbidden();
        $this->actingAs($kasir)->delete("/eye-examinations/{$exam->id}")->assertForbidden();
        $this->assertSame(1, EyeExamination::count());
        // Update + timeline di detail pelanggan (admin).
        $this->actingAs($admin)->put("/eye-examinations/{$exam->id}",
            array_merge($payload, ['complaint'=>'Keluhan diperbarui']))->assertRedirect();
        $this->actingAs($admin)->get("/customers/{$customer->id}")->assertOk()
            ->assertSee('Timeline Riwayat Pemeriksaan')->assertSee('Riwayat Pembelian')
            ->assertSee('Rekam Medis')->assertSee('Keluhan diperbarui')
            ->assertSee('OD -2.25 / -0.50 x180');
        // Menu admin ada Rekam Medis; kasir tidak.
        $this->actingAs($admin)->get('/dashboard')->assertSee('>Rekam Medis<', false)
            ->assertSee('Laporan Keuangan')->assertSee('>Karyawan<', false);
        $this->actingAs($kasir)->get('/dashboard')->assertDontSee('>Rekam Medis<', false)
            ->assertDontSee('Laporan Keuangan')->assertDontSee('>Karyawan<', false);
        $this->actingAs($admin)->delete("/eye-examinations/{$exam->id}")->assertRedirect(route('eye-examinations.index'));
        $this->assertSame(0, EyeExamination::count());
    }

    public function test_pakai_resep_terakhir_kasir_boleh_dari_rekam_medis_lalu_transaksi(): void {
        $admin = $this->admin(); $kasir = $this->kasir();
        $customer = Customer::create(['name'=>'Pasien Resep']);
        $frame = $this->product('FRM-RX','frame',100000,200000);
        // Belum ada resep: 404 JSON jelas.
        $this->actingAs($kasir)->getJson("/customers/{$customer->id}/latest-prescription")
            ->assertNotFound()->assertJsonPath('message', 'Belum ada resep terakhir untuk pelanggan ini.');
        // Transaksi beresep oleh kasir.
        $this->actingAs($kasir)->post('/transactions', [
            'customer_id'=>$customer->id,'frame_id'=>$frame->id,
            'transaction_date'=>now()->subDays(10)->toDateString(),
            'od_sph'=>-1.00,'os_sph'=>-1.25,'pd'=>60,
        ])->assertRedirect();
        $this->actingAs($kasir)->getJson("/customers/{$customer->id}/latest-prescription")
            ->assertOk()->assertJsonPath('prescription.od_sph', -1)
            ->assertJsonPath('prescription.pd', 60);
        // Rekam medis lebih baru menang.
        EyeExamination::create(['customer_id'=>$customer->id,'user_id'=>$admin->id,
            'examined_at'=>now()->toDateString(),'od_sph'=>-2.50,'od_cyl'=>-0.50,'od_axis'=>90,
            'os_sph'=>-2.25,'pd'=>62]);
        $this->actingAs($kasir)->getJson("/customers/{$customer->id}/latest-prescription")
            ->assertOk()->assertJsonPath('source', 'Rekam Medis')
            ->assertJsonPath('prescription.od_sph', -2.5)
            ->assertJsonPath('prescription.od_axis', 90);
        // Tombol di form transaksi kasir.
        $this->actingAs($kasir)->get('/transactions/create')->assertOk()
            ->assertSee('Pakai Resep Terakhir')->assertSee('useLastPrescription', false);
    }

    public function test_laporan_keuangan_laba_harian_bulanan_refund_dan_snapshot_hpp(): void {
        $admin = $this->admin(); $kasir = $this->kasir();
        $customer = Customer::create(['name'=>'Pembeli Keuangan']);
        $frame = $this->product('FRM-FIN','frame',100000,200000);
        $lens = $this->product('LEN-FIN','lensa',80000,150000);
        // A hari ini: 200+150-50 diskon = bersih 300rb, HPP 180rb, laba 120rb (40%).
        $this->actingAs($kasir)->post('/transactions', [
            'customer_id'=>$customer->id,'frame_id'=>$frame->id,'lens_id'=>$lens->id,'discount'=>50000,
            'transaction_date'=>now()->toDateString(),
            'payment_method'=>'qris','qris_provider'=>'Bank Jateng','qris_amount'=>300000,
        ])->assertRedirect();
        // B hari ini: frame 200rb lunas tunai lalu item di-refund admin.
        $this->actingAs($kasir)->post('/transactions', [
            'customer_id'=>$customer->id,'frame_id'=>$frame->id,
            'transaction_date'=>now()->toDateString(),
            'payment_method'=>'tunai','cash_received'=>200000,
        ])->assertRedirect();
        $trxB = Transaction::latest('id')->firstOrFail();
        $this->actingAs($admin)->post("/transactions/{$trxB->id}/items/{$trxB->items->first()->id}/refund",
            ['reason'=>'tidak cocok'])->assertRedirect();
        // C hari ini dibatalkan admin: tidak dihitung.
        $this->actingAs($kasir)->post('/transactions', [
            'customer_id'=>$customer->id,'lens_id'=>$lens->id,
            'transaction_date'=>now()->toDateString(),
        ])->assertRedirect();
        $trxC = Transaction::latest('id')->firstOrFail();
        $this->actingAs($admin)->patch("/transactions/{$trxC->id}/status", ['status'=>'batal'])->assertRedirect();
        // D bulan lalu: frame 200rb (di luar preset harian/bulanan bulan ini bila tanggal 1).
        $old = now()->subDays(40);
        $this->actingAs($kasir)->post('/transactions', [
            'customer_id'=>$customer->id,'frame_id'=>$frame->id,
            'transaction_date'=>$old->toDateString(),
            'payment_method'=>'tunai','cash_received'=>200000,
        ])->assertRedirect();
        // Snapshot: harga beli berubah setelah penjualan, HPP historis tetap.
        $frame->update(['purchase_price'=>999000]);

        $today = now()->toDateString();
        $fin = FinanceReport::summary($today, $today);
        $this->assertEquals(300000, $fin['net_sales']);
        $this->assertEquals(180000, $fin['hpp']);
        $this->assertEquals(120000, $fin['gross_profit']);
        $this->assertEquals(40.0, $fin['margin_percent']);
        $this->assertEquals(200000, $fin['refund_total']);
        // Custom termasuk transaksi lama: bersih 500rb, HPP 280rb, laba 220rb.
        $all = FinanceReport::summary($old->toDateString(), $today);
        $this->assertEquals(500000, $all['net_sales']);
        $this->assertEquals(280000, $all['hpp']);
        $this->assertEquals(220000, $all['gross_profit']);

        $this->actingAs($kasir)->get('/reports/finance?preset=harian')->assertForbidden();
        $this->actingAs($kasir)->get('/reports/export-finance-csv')->assertForbidden();
        $this->actingAs($admin)->get('/reports/finance?preset=harian')->assertOk()
            ->assertSee('Penjualan Bersih')->assertSee('Rp300.000')
            ->assertSee('Laba Kotor')->assertSee('Rp120.000')->assertSee('40,00%')
            ->assertSee('QRIS')->assertSee('Bank Jateng')->assertSee('financeChart', false);
        foreach (['mingguan','bulanan'] as $preset) {
            $this->actingAs($admin)->get("/reports/finance?preset=$preset")->assertOk()->assertSee('Laba Kotor');
        }
        $csv = $this->actingAs($admin)->get('/reports/export-finance-csv?preset=harian')
            ->assertOk()->streamedContent();
        $this->assertStringContainsString('"Penjualan Bersih";300000', $csv);
        $this->assertStringContainsString('"Laba Kotor";120000', $csv);
        $this->assertStringContainsString('QRIS;"Bank Jateng";1;300000', $csv);
        // Dashboard: admin lihat keuangan hari ini, kasir tidak.
        $this->actingAs($admin)->get('/dashboard')->assertOk()
            ->assertSee('Keuangan Hari Ini')->assertSee('Laba Kotor');
        $this->actingAs($kasir)->get('/dashboard')->assertOk()
            ->assertDontSee('Keuangan Hari Ini')->assertDontSee('Laba Kotor');
    }

    public function test_karyawan_jadwal_evaluasi_kinerja_dan_kasir_403(): void {
        $admin = $this->admin(); $kasir = $this->kasir();
        $customer = Customer::create(['name'=>'Pembeli Karyawan']);
        $frame = $this->product('FRM-EMP','frame',100000,200000);
        // Kasir melayani + menerima pembayaran 200rb hari ini.
        $this->actingAs($kasir)->post('/transactions', [
            'customer_id'=>$customer->id,'frame_id'=>$frame->id,
            'transaction_date'=>now()->toDateString(),
            'payment_method'=>'tunai','cash_received'=>200000,
        ])->assertRedirect();

        foreach (['/settings/employees',"/settings/employees/{$kasir->id}"] as $url) {
            $this->actingAs($kasir)->get($url)->assertForbidden();
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($admin)->put("/settings/employees/{$kasir->id}/position",
            ['position'=>'Kasir Magang SMK'])->assertRedirect();
        $this->assertSame('Kasir Magang SMK', $kasir->fresh()->position);
        $schedules = [];
        foreach (range(1,7) as $day) {
            $schedules[$day] = $day === 7
                ? ['is_off'=>1]
                : ['start_time'=>'09:00','end_time'=>$day === 6 ? '14:00' : '16:00'];
        }
        $this->actingAs($kasir)->put("/settings/employees/{$kasir->id}/schedules", ['schedules'=>$schedules])
            ->assertForbidden();
        $this->actingAs($admin)->put("/settings/employees/{$kasir->id}/schedules", ['schedules'=>$schedules])
            ->assertRedirect();
        $this->assertSame(7, WorkSchedule::where('user_id',$kasir->id)->count());
        $this->assertTrue(WorkSchedule::where('user_id',$kasir->id)->where('day_of_week',7)->first()->is_off);
        $this->assertSame('09:00–16:00',
            WorkSchedule::where('user_id',$kasir->id)->where('day_of_week',1)->first()->time_label);
        // Jam selesai sebelum mulai ditolak.
        $bad = $schedules; $bad[1] = ['start_time'=>'16:00','end_time'=>'09:00'];
        $this->actingAs($admin)->put("/settings/employees/{$kasir->id}/schedules", ['schedules'=>$bad])
            ->assertSessionHasErrors('schedules.1.end_time');

        $eval = ['period_start'=>now()->startOfMonth()->toDateString(),
            'period_end'=>now()->endOfMonth()->toDateString(),
            'target_amount'=>400000,'score'=>88,'notes'=>'Bagus'];
        $this->actingAs($kasir)->post("/settings/employees/{$kasir->id}/evaluations", $eval)->assertForbidden();
        $this->actingAs($admin)->post("/settings/employees/{$kasir->id}/evaluations", $eval)->assertRedirect();
        $evaluation = EmployeeEvaluation::firstOrFail();
        $this->assertSame($admin->id, $evaluation->evaluator_id);
        // Kinerja + capaian 200rb/400rb = 50% tampil di halaman karyawan.
        $this->actingAs($admin)->get("/settings/employees/{$kasir->id}")->assertOk()
            ->assertSee('Jadwal Kerja Mingguan')->assertSee('Riwayat Evaluasi')
            ->assertSee('Rp200.000')->assertSee('50,0%')->assertSee('88');
        $this->actingAs($admin)->get('/settings/employees')->assertOk()
            ->assertSee($kasir->name)->assertSee('Kasir Magang SMK')->assertSee('Rp200.000');
        $this->actingAs($kasir)->delete("/settings/employees/{$kasir->id}/evaluations/{$evaluation->id}")
            ->assertForbidden();
        $this->actingAs($admin)->delete("/settings/employees/{$kasir->id}/evaluations/{$evaluation->id}")
            ->assertRedirect();
        $this->assertSame(0, EmployeeEvaluation::count());
        $this->assertDatabaseHas('activity_logs', ['type'=>'karyawan']);
    }

    public function test_seeder_demo_rekam_medis_jadwal_evaluasi_dan_hpp(): void {
        $this->seed();
        $this->assertGreaterThanOrEqual(4, EyeExamination::count());
        $this->assertSame(14, WorkSchedule::count());
        $this->assertGreaterThanOrEqual(1, EmployeeEvaluation::count());
        $this->assertSame('Petugas RO (Refractionist Optician)',
            User::where('email','admin@simo.test')->first()->position);
        $this->assertSame(0, \App\Models\TransactionItem::where('cost_price',0)->count());
        // Seed ulang idempoten untuk data baru.
        $this->seed();
        $this->assertSame(4, EyeExamination::count());
        $this->assertSame(14, WorkSchedule::count());
    }
}
