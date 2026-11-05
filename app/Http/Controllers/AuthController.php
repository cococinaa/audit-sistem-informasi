<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        $users = User::all();
        return view('auth.login', compact('users'));
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            AuditService::log('LOGIN', 'User', Auth::user()->email, 'User berhasil masuk sistem ERP.', Auth::user());
            return redirect()->intended(route('dashboard'))->with('success', 'Selamat datang kembali, ' . Auth::user()->name . '!');
        }

        return back()->withErrors([
            'email' => 'Kredensial email atau password tidak sesuai.',
        ])->onlyInput('email');
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:users,email',
            'role' => 'required|in:owner,sales,warehouse,procurement,finance,cashier,master_admin,auditor',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $roleDepartments = [
            'owner'        => 'Executive',
            'sales'        => 'Sales',
            'warehouse'    => 'Warehouse',
            'procurement'  => 'Procurement',
            'finance'      => 'Finance',
            'cashier'      => 'Store POS',
            'master_admin' => 'IT & System Administration',
            'auditor'      => 'Internal Audit & Compliance',
        ];

        try {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => $data['role'],
                'employee_code' => 'EMP-' . str_pad(User::count() + 1, 3, '0', STR_PAD_LEFT),
                'department' => $roleDepartments[$data['role']] ?? 'Operations',
            ]);

            Auth::login($user);
            $request->session()->regenerate();
            AuditService::log('REGISTER', 'User', $user->email, "Pengguna baru terdaftar dengan peran {$user->role} ({$user->name}).", $user);

            return redirect()->route('dashboard')->with('success', "Registrasi berhasil! Selamat datang di Rona Studio ERP, {$user->name}.");
        } catch (Exception $e) {
            return back()->with('error', 'Gagal mendaftarkan akun: ' . $e->getMessage())->withInput();
        }
    }

    public function quickLogin(Request $request, string $role)
    {
        // Hanya Owner yang dapat berganti peran setelah login (SR-16)
        // User yang belum login masih bisa quick-login dari halaman login
        if (Auth::check() && !Auth::user()->isOwner()) {
            abort(403, 'Akses ditolak: Hanya Owner yang dapat berganti peran.');
        }

        $roleMap = [
            'owner' => 'owner',
            'pemilik' => 'owner',
            'sales' => 'sales',
            'penjualan' => 'sales',
            'warehouse' => 'warehouse',
            'gudang' => 'warehouse',
            'procurement' => 'procurement',
            'pembelian' => 'procurement',
            'finance' => 'finance',
            'keuangan' => 'finance',
            'cashier' => 'cashier',
            'kasir' => 'cashier',
        ];

        $targetRole = $roleMap[strtolower(trim($role))] ?? strtolower(trim($role));
        $user = User::where('role', $targetRole)->first();
        if (!$user) {
            $user = User::where('role', 'owner')->first() ?? User::first();
        }

        Auth::login($user);
        $request->session()->regenerate();
        AuditService::log('QUICK_SWITCH_ROLE', 'User', $user->email, "Beralih peran menjadi {$user->role} ({$user->name}).", $user);

        // Safe redirect
        $referer = $request->headers->get('referer');
        if (!$referer || str_contains($referer, 'login') || str_contains($referer, 'register') || str_contains($referer, 'quick-login')) {
            return redirect()->route('dashboard')->with('success', "Berhasil masuk sebagai {$user->name} (" . strtoupper($user->role) . ")");
        }

        return redirect()->to($referer)->with('success', "Berhasil beralih akun sebagai {$user->name} (" . strtoupper($user->role) . ")");
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            AuditService::log('LOGOUT', 'User', Auth::user()->email, 'User keluar sistem ERP.', Auth::user());
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar.');
    }
}
