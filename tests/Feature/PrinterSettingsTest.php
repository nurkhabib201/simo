<?php
namespace Tests\Feature;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class PrinterSettingsTest extends TestCase {
    use RefreshDatabase;
    private function admin(): User { return User::factory()->create(['role'=>'admin','is_active'=>true]); }
    private function kasir(): User { return User::factory()->create(['role'=>'kasir','is_active'=>true]); }

    public function test_admin_can_view_and_save_printer_settings(): void {
        $admin = $this->admin();
        $this->actingAs($admin)->get('/settings/printer')->assertOk()
            ->assertSee('Printer Bluetooth')->assertSee('Hubungkan Printer')->assertSee('Tes Cetak');
        $this->actingAs($admin)->put('/settings/printer', [
            'printer_enabled'=>'1','printer_paper_width'=>'58','printer_auto_print'=>'1',
            'printer_copies'=>2,'printer_auto_cut'=>'1','printer_cash_drawer'=>'1',
            'printer_name'=>'RPP02N','printer_id'=>'bt-123',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertSame('1', Setting::getValue('printer_enabled'));
        $this->assertSame('58', Setting::getValue('printer_paper_width'));
        $this->assertSame('2', Setting::getValue('printer_copies'));
        $this->assertSame('RPP02N', Setting::getValue('printer_name'));
        $this->assertTrue(ActivityLog::where('description','like','%printer Bluetooth%')->exists());
    }
    public function test_kasir_cannot_access_printer_settings(): void {
        $kasir = $this->kasir();
        $this->actingAs($kasir)->get('/settings/printer')->assertForbidden();
        $this->actingAs($kasir)->put('/settings/printer', [
            'printer_enabled'=>'1','printer_paper_width'=>'80','printer_copies'=>1,
        ])->assertForbidden();
        $this->actingAs($kasir)->postJson('/settings/printer/test-log', [])->assertForbidden();
        $this->assertSame('0', Setting::getValue('printer_enabled'));
    }
    public function test_admin_test_print_is_logged(): void {
        $this->actingAs($this->admin())
            ->postJson('/settings/printer/test-log', ['printer_name'=>'RPP02N'])
            ->assertOk()->assertJson(['ok'=>true]);
        $this->assertTrue(ActivityLog::where('description','like','%Tes cetak printer Bluetooth%')->exists());
    }
    public function test_printer_settings_validation(): void {
        $this->actingAs($this->admin())->put('/settings/printer', [
            'printer_paper_width'=>'70','printer_copies'=>9,
        ])->assertSessionHasErrors(['printer_paper_width','printer_copies']);
    }

    public function test_reprint_reconnects_silently_via_shared_connection_manager(): void {
        // Bug: Tes Cetak berhasil tapi Cetak Ulang bilang belum terhubung,
        // karena objek koneksi hanya hidup di satu halaman. Modul printer
        // wajib menyambung ulang diam-diam (getDevices) sebelum pemilih.
        $js = file_get_contents(public_path('js/simo-printer.js'));
        $this->assertStringContainsString('ensureConnected', $js);
        $this->assertStringContainsString('navigator.bluetooth.getDevices', $js);
        $this->assertStringContainsString('Menyambung ulang ke', $js);
        $this->assertStringNotContainsString('Klik Hubungkan Printer dulu', $js);
        $this->assertSame($js, file_get_contents(base_path('docs/simo-printer.js')));
        // Jalur cetak eksplisit tidak boleh berhenti di gerbang "belum diaktifkan"
        foreach (['transactions/print','transactions/show'] as $view) {
            $blade = file_get_contents(resource_path("views/{$view}.blade.php"));
            $this->assertStringNotContainsString('belum diaktifkan Admin', $blade);
            $this->assertStringContainsString('SimoPrinter.printReceipt(data,settings', $blade);
        }
    }

    public function test_koneksi_gagal_retry_pesan_indonesia_dan_rawbt(): void {
        // Screenshot user: toast mentah "Connection Error: Connection attempt
        // failed." Modul wajib retry GATT, pesan Indonesia + langkah, RawBT.
        $js = file_get_contents(public_path('js/simo-printer.js'));
        $this->assertStringContainsString('RETRY_DELAYS = [600, 1200]', $js);
        $this->assertStringContainsString('percobaan " + attempt', $js);
        $this->assertStringContainsString('withTimeout(dev.gatt.connect()', $js);
        $this->assertStringContainsString('Nyalakan ulang printer, dekatkan HP', $js);
        $this->assertStringContainsString('hapus/lupakan pairing printer lama', $js);
        $this->assertStringContainsString('rawbt:base64,', $js);
        $this->assertStringContainsString('ru.a402d.rawbtprinter', $js);
        $this->assertSame($js, file_get_contents(base_path('docs/simo-printer.js')));
        $this->actingAs($this->admin())->get('/settings/printer')->assertOk()
            ->assertSee('Cetak RawBT')->assertSee('RawBT dari Play Store');
        $sim = file_get_contents(base_path('docs/index.html'));
        $this->assertStringContainsString('Cetak RawBT', $sim);
        $this->assertStringContainsString('printerErrorHelp', $sim);
    }
}
