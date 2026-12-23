<?php
namespace Tests\Feature;
use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
class RoleUserManagementTest extends TestCase {
    use RefreshDatabase;
    private function admin(): User { return User::factory()->create(['role'=>'admin','is_active'=>true]); }
    private function kasir(): User { return User::factory()->create(['role'=>'kasir','is_active'=>true]); }

    public function test_login_page_shows_both_demo_accounts(): void {
        $this->get('/login')->assertOk()
            ->assertSee('Admin (Petugas RO)')->assertSee('admin@simo.test')
            ->assertSee('Kasir (Magang SMK/Mahasiswa)')->assertSee('kasir@simo.test');
    }
    public function test_seeded_admin_and_kasir_can_login_with_roles(): void {
        $this->seed();
        $this->post('/login', ['email'=>'admin@simo.test','password'=>'password'])->assertRedirect('/dashboard');
        $this->assertSame('admin', auth()->user()->role);
        $this->post('/logout');
        $this->post('/login', ['email'=>'kasir@simo.test','password'=>'password'])->assertRedirect('/dashboard');
        $this->assertSame('kasir', auth()->user()->role);
        $this->get('/dashboard')->assertOk()->assertSee('Kasir · Magang');
    }
    public function test_kasir_limited_access_and_admin_full(): void {
        $kasir = $this->kasir();
        foreach (['/dashboard','/transactions','/transactions/create','/customers','/customers/create','/products'] as $url) {
            $this->actingAs($kasir)->get($url)->assertOk();
        }
        foreach (['/categories','/suppliers','/stock-opnames','/products/create','/reports',
                  '/settings/profile','/settings/receipt','/settings/users','/settings/update',
                  '/settings/backup','/settings/activity-logs'] as $url) {
            $this->actingAs($kasir)->get($url)->assertForbidden();
        }
        $customer = Customer::create(['name'=>'Uji','phone'=>'0812']);
        $this->actingAs($kasir)->get("/customers/{$customer->id}/edit")->assertForbidden();
        $this->actingAs($kasir)->delete("/customers/{$customer->id}")->assertForbidden();
        // Menu kasir: tanpa Pengaturan/Laporan/User Management
        $this->actingAs($kasir)->get('/dashboard')->assertOk()
            ->assertDontSee('User Management')->assertDontSee('Update Aplikasi')
            ->assertDontSee('>Pengaturan<', false)->assertDontSee('>Laporan<', false);
        $admin = $this->admin();
        foreach (['/settings/users','/settings/users/create','/settings/update','/reports','/settings/backup'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        // Urutan menu: Laporan di atas Pengaturan
        $html = $this->actingAs($admin)->get('/dashboard')->assertOk()->getContent();
        $this->assertLessThan(strpos($html, '>Pengaturan<'), strpos($html, '>Laporan<'));
        $this->assertStringContainsString('User Management', $html);
        $this->assertStringContainsString('Update Aplikasi', $html);
    }
    public function test_kasir_cannot_refund_but_can_pay(): void {
        $this->seed();
        $tx = Transaction::where('status','!=','batal')->firstOrFail();
        $item = $tx->items()->whereNull('refunded_at')->firstOrFail();
        $kasir = User::where('email','kasir@simo.test')->firstOrFail();
        $this->actingAs($kasir)->post("/transactions/{$tx->id}/items/{$item->id}/refund", ['reason'=>'uji'])->assertForbidden();
        $this->actingAs($kasir)->post("/transactions/{$tx->id}/refund-all", ['reason'=>'uji'])->assertForbidden();
        $this->actingAs($kasir)->get("/transactions/{$tx->id}")->assertOk()->assertDontSee('Refund / Batal Semua Nota');
    }
    public function test_admin_user_management_crud_and_guards(): void {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/settings/users', [
            'name'=>'Nadia Magang','email'=>'nadia@simo.test','role'=>'kasir',
            'password'=>'rahasia1','is_active'=>1,
        ])->assertRedirect(route('settings.users.index'));
        $nadia = User::where('email','nadia@simo.test')->firstOrFail();
        $this->assertSame('kasir', $nadia->role);
        $this->assertTrue(Hash::check('rahasia1', $nadia->password));
        // reset password + nonaktifkan
        $this->actingAs($admin)->put("/settings/users/{$nadia->id}", [
            'name'=>'Nadia Magang','email'=>'nadia@simo.test','role'=>'kasir','password'=>'baru1234',
        ])->assertRedirect(route('settings.users.index'));
        $nadia->refresh();
        $this->assertFalse($nadia->is_active);
        $this->assertTrue(Hash::check('baru1234', $nadia->password));
        // user nonaktif tidak bisa login
        $this->post('/logout');
        $this->post('/login', ['email'=>'nadia@simo.test','password'=>'baru1234'])->assertSessionHasErrors('email');
        $this->assertGuest();
        // admin tidak bisa hapus/nonaktifkan diri sendiri / admin terakhir
        $this->actingAs($admin)->delete("/settings/users/{$admin->id}")->assertSessionHasErrors('user');
        $this->actingAs($admin)->put("/settings/users/{$admin->id}", [
            'name'=>$admin->name,'email'=>$admin->email,'role'=>'kasir','is_active'=>1,
        ])->assertSessionHasErrors('role');
        $this->assertSame('admin', $admin->fresh()->role);
        // hapus kasir boleh
        $this->actingAs($admin)->delete("/settings/users/{$nadia->id}")->assertRedirect();
        $this->assertDatabaseMissing('users', ['id'=>$nadia->id]);
    }
    public function test_update_page_admin_only_and_requires_confirm(): void {
        $admin = $this->admin(); $kasir = $this->kasir();
        $this->actingAs($kasir)->get('/settings/update')->assertForbidden();
        $this->actingAs($kasir)->post('/settings/update', ['confirm'=>1])->assertForbidden();
        $this->actingAs($admin)->get('/settings/update')->assertOk()
            ->assertSee('Update Aplikasi')->assertSee('Cek Update')->assertSee('Update Sekarang');
        $this->actingAs($admin)->post('/settings/update', [])->assertSessionHasErrors('confirm');
    }
}
