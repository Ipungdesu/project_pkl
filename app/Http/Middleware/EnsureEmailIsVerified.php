<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('logout')) {
            return $next($request);
        }

        $user = $request->user();

        if ($user !== null && $user->email_verified_at === null) {
            $request->session()->put('email_verification_user_id', $user->getKey());
            Auth::logout();
            $request->session()->regenerate();

            return redirect()->route('verifikasi');
        }

        return $next($request);
    }
}
