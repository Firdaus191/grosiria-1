<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Http\Resources\Api\V1\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CustomerAuthController extends Controller
{
    // Menampilkan halaman login pelanggan
    public function showLogin()
    {
        return view('auth.login');
    }

    // Memproses login pelanggan
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $credentials['role'] = 'customer';

        if (!Auth::guard('customer')->attempt(
            $credentials,
            $request->boolean('remember')
        )) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password yang Anda masukkan salah.',
            ]);
        }

        $request->session()->regenerate();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Selamat datang kembali di Grosiria!',
                'data' => UserResource::make(Auth::guard('customer')->user())->resolve(),
            ]);
        }

        return redirect()->intended('/')
            ->with('success', 'Selamat datang kembali di Grosiria!');
    }

    // Menampilkan halaman pendaftaran
    public function showRegister()
    {
        return view('auth.register');
    }

    // Memproses pendaftaran pelanggan
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'role' => 'customer',
            'member_tier' => 'reguler',
            'points_balance' => 0,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Akun berhasil dibuat. Silakan login.',
                'data' => UserResource::make($user)->resolve(),
            ], 201);
        }

        return redirect()->route('login')
            ->with('success', 'Akun berhasil dibuat. Silakan login.');
    }

    // Logout pelanggan
    public function logout(Request $request)
    {
        Auth::guard('customer')->logout();

        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Anda berhasil keluar dari akun.']);
        }

        return redirect()->route('login')
            ->with('success', 'Anda berhasil keluar dari akun.');
    }
}
