<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Tampilkan halaman login.
     */
    public function login(): View
    {
        return view('auth.login');
    }

    public function register(): View
    {
        return view('auth.register');
    }

    /**
     * Tampilkan halaman lupa password.
     */
    public function forgotPassword(): View
    {
        return view('auth.forgot');
    }
}
