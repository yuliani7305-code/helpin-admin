<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AdminUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|min:6',
        ], [
            'email.required'    => 'Email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // Cari admin berdasarkan email
        $admin = AdminUser::where('email', $request->email)->first();

        // Debug: jika admin tidak ditemukan
        if (! $admin) {
            return back()
                ->withErrors(['email' => 'Email tidak terdaftar sebagai admin.'])
                ->withInput();
        }

        // Cek apakah akun aktif
        if (! $admin->is_active) {
            return back()
                ->withErrors(['email' => 'Akun Anda telah dinonaktifkan. Hubungi Super Admin.'])
                ->withInput();
        }

        // Verifikasi password
        if (! Hash::check($request->password, $admin->password)) {
            return back()
                ->withErrors(['email' => 'Password salah. Silakan coba lagi.'])
                ->withInput();
        }

        // Login berhasil
        Auth::guard('admin')->login($admin, $request->boolean('remember'));

        // Update last login
        $admin->forceFill(['last_login_at' => now()])->save();

        // Catat activity log (wrap try-catch agar tidak gagal login jika tabel belum ada)
        try {
            ActivityLog::create([
                'user_id'     => $admin->id,
                'action'      => 'admin.login',
                'description' => "Admin {$admin->name} login ke dashboard",
                'type'        => 'info',
                'ip_address'  => $request->ip(),
                'user_agent'  => $request->userAgent(),
            ]);
        } catch (\Throwable $e) {
            // Lanjut meski log gagal
        }

        return redirect()->intended('/dashboard')
            ->with('success', 'Selamat datang, ' . $admin->name . '!');
    }

    public function logout(Request $request)
    {
        $admin = Auth::guard('admin')->user();

        if ($admin) {
            try {
                ActivityLog::create([
                    'user_id'     => $admin->id,
                    'action'      => 'admin.logout',
                    'description' => "Admin {$admin->name} logout",
                    'type'        => 'info',
                    'ip_address'  => $request->ip(),
                ]);
            } catch (\Throwable $e) {
                //
            }
        }

        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Berhasil logout.');
    }
}
