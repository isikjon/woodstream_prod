<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:6'
        ]);

        \Log::info('Login attempt', ['email' => $credentials['email']]);

        if (Auth::attempt($credentials, true)) {
            $request->session()->regenerate();
            
            $user = Auth::user();
            \Log::info('Login successful', [
                'user_id' => $user->id,
                'is_admin' => $user->is_admin,
                'name' => $user->name
            ]);
            
            return response()->json([
                'success' => true,
                'is_admin' => $user->is_admin,
                'name' => $user->name,
                'message' => 'Вход выполнен успешно'
            ]);
        }

        \Log::warning('Login failed', ['email' => $credentials['email']]);
        
        return response()->json([
            'success' => false,
            'message' => 'Неверный email или пароль'
        ], 401);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'success' => true,
            'message' => 'Выход выполнен'
        ]);
    }

    public function checkAuth()
    {
        if (Auth::check()) {
            return response()->json([
                'authenticated' => true,
                'is_admin' => Auth::user()->is_admin,
                'user' => [
                    'name' => Auth::user()->name,
                    'email' => Auth::user()->email
                ]
            ]);
        }

        return response()->json([
            'authenticated' => false
        ]);
    }
}

