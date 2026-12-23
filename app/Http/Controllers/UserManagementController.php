<?php
namespace App\Http\Controllers;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
class UserManagementController extends Controller {
    public function index(Request $request) {
        $users = User::query()
            ->when($request->q, fn($q) => $q->where(fn($w) => $w->where('name','like',"%{$request->q}%")->orWhere('email','like',"%{$request->q}%")))
            ->when($request->role, fn($q) => $q->where('role', $request->role))
            ->orderByRaw("CASE WHEN role='admin' THEN 0 ELSE 1 END")->orderBy('name')
            ->paginate(15)->withQueryString();
        return view('settings.users.index', compact('users'));
    }
    public function create() { return view('settings.users.form', ['user' => new User(['role'=>'kasir','is_active'=>true])]); }
    public function store(Request $request) {
        $data = $this->validateUser($request, null, true);
        $user = User::create([
            'name'=>$data['name'],'email'=>$data['email'],'role'=>$data['role'],
            'position'=>$data['position'] ?? null,
            'is_active'=>$request->boolean('is_active'),'password'=>Hash::make($data['password']),
        ]);
        ActivityLog::record('user', "Menambah user {$user->name} ({$user->email}) sebagai {$user->role_label}.");
        return redirect()->route('settings.users.index')->with('success', "User {$user->name} ({$user->role_label}) ditambahkan.");
    }
    public function edit(User $user) { return view('settings.users.form', compact('user')); }
    public function update(Request $request, User $user) {
        $data = $this->validateUser($request, $user, false);
        $active = $request->boolean('is_active');
        if ($user->id === $request->user()->id && (!$active || $data['role'] !== 'admin')) {
            return back()->withInput()->withErrors(['role'=>'Anda tidak bisa menonaktifkan atau menurunkan role akun Anda sendiri.']);
        }
        if ($user->isAdmin() && (!$active || $data['role'] !== 'admin') && $this->activeAdminCount(except:$user->id) < 1) {
            return back()->withInput()->withErrors(['role'=>'Tidak bisa mengubah admin aktif terakhir. Buat admin lain dulu.']);
        }
        $user->fill(['name'=>$data['name'],'email'=>$data['email'],'role'=>$data['role'],
            'position'=>$data['position'] ?? null,'is_active'=>$active]);
        if (!empty($data['password'])) $user->password = Hash::make($data['password']);
        $user->save();
        ActivityLog::record('user', "Mengubah user {$user->name} ({$user->email}) menjadi {$user->role_label}, status ".($active?'aktif':'nonaktif').(!empty($data['password'])?', password direset':'').'.');
        return redirect()->route('settings.users.index')->with('success', "User {$user->name} diperbarui.");
    }
    public function destroy(Request $request, User $user) {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user'=>'Anda tidak bisa menghapus akun Anda sendiri.']);
        }
        if ($user->isAdmin() && $user->is_active && $this->activeAdminCount(except:$user->id) < 1) {
            return back()->withErrors(['user'=>'Tidak bisa menghapus admin aktif terakhir.']);
        }
        $label = "{$user->name} ({$user->email}, {$user->role_label})";
        $user->delete();
        ActivityLog::record('user', "Menghapus user {$label}.");
        return back()->with('success', "User {$label} dihapus.");
    }
    private function activeAdminCount(?int $except = null): int {
        return User::where('role','admin')->where('is_active',true)
            ->when($except, fn($q)=>$q->where('id','!=',$except))->count();
    }
    private function validateUser(Request $request, ?User $user, bool $passwordRequired): array {
        return $request->validate([
            'name'=>'required|string|max:120',
            'email'=>['required','email','max:160', Rule::unique('users','email')->ignore($user?->id)],
            'role'=>'required|in:admin,kasir',
            'position'=>'nullable|string|max:100',
            'password'=>($passwordRequired?'required':'nullable').'|string|min:6|max:100',
        ], [
            'name.required'=>'Nama wajib diisi.','email.required'=>'Email wajib diisi.',
            'email.email'=>'Format email tidak valid.','email.unique'=>'Email sudah dipakai user lain.',
            'role.in'=>'Role harus Admin atau Kasir.','password.required'=>'Password wajib diisi untuk user baru.',
            'password.min'=>'Password minimal 6 karakter.',
        ]);
    }
}
