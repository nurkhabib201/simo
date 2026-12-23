<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class AuthController extends Controller {
    public function showLogin() {
        if (Auth::check()) return redirect()->route('dashboard');
        return view('auth.login');
    }
    public function login(Request $request) {
        $data = $request->validate(['email'=>'required|email','password'=>'required|string'],
            ['email.required'=>'Email wajib diisi.','email.email'=>'Format email tidak valid.','password.required'=>'Kata sandi wajib diisi.']);
        if (!Auth::attempt($data, $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email'=>'Email atau kata sandi salah. Silakan coba lagi.']);
        }
        $request->session()->regenerate();
        return redirect()->intended(route('dashboard'))->with('success','Selamat datang kembali di SIMO.');
    }
    public function logout(Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('success','Anda sudah keluar. Sampai jumpa!');
    }
}
