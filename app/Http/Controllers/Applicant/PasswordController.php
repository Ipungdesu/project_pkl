<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuthActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('karir.change-password');
    }

    public function update(Request $request, AuthActivityLogger $activityLogger): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && ($user->isMagang() || $user->isKaryawan()), 403);

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8),
                'regex:/[A-Z]/',
                'regex:/\d/',
                'regex:/[^A-Za-z0-9\s]/',
            ],
        ], [
            'password.min' => 'Sandi baru minimal 8 karakter.',
            'password.regex' => 'Sandi baru harus mengandung huruf kapital, angka, dan simbol.',
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors([
                'current_password' => 'Kata sandi saat ini tidak cocok.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        $activityLogger->record($user, 'security', 'password_updated', $request->ip());

        return back()->with('success', 'Kata sandi Anda berhasil diperbarui.');
    }
}
