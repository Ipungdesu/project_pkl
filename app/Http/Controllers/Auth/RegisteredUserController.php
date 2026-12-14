<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuthActivityLogger;
use App\Services\OtpDeliveryService;
use App\Services\OtpService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(
        Request $request,
        OtpService $otpService,
        OtpDeliveryService $deliveryService,
        AuthActivityLogger $activityLogger,
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'track' => ['required', 'string', 'in:magang,kerja'],
        ]);

        $existingUser = User::query()->where('email', $validated['email'])->first();

        if (
            $existingUser !== null
            && in_array($existingUser->role, [null, 'magang', 'karyawan'], true)
            && $existingUser->status === 'active'
            && $existingUser->email_verified_at === null
        ) {
            $selectedRole = $validated['track'] === 'magang' ? 'magang' : 'karyawan';

            if ($existingUser->role !== null && $existingUser->role !== $selectedRole) {
                throw ValidationException::withMessages([
                    'track' => 'Jalur akun yang belum diverifikasi tidak dapat diubah.',
                ]);
            }

            if ($existingUser->role === null) {
                $existingUser->forceFill(['role' => $selectedRole])->save();
            }

            $request->session()->regenerate();
            $request->session()->put('email_verification_user_id', $existingUser->getKey());

            return redirect()->route('verifikasi')
                ->with('status', 'Akun ini sudah dibuat, tetapi email belum diverifikasi. Masukkan kode atau minta kode baru.');
        }

        $validated = array_merge($validated, $request->validate([
            'email' => ['unique:users,email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'agree' => ['accepted'],
        ]));

        $user = DB::transaction(function () use ($validated): User {
            $user = (new User)->forceFill([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => $validated['track'] === 'magang' ? 'magang' : 'karyawan',
                'status' => 'active',
            ]);
            $user->save();
            $user->profile()->create(['full_name' => $validated['name']]);

            return $user;
        });

        event(new Registered($user));

        $request->session()->regenerate();
        $request->session()->put('email_verification_user_id', $user->getKey());

        $code = $otpService->issue($user, 'email_verify');

        if ($deliveryService->send($user, $code, 'email_verify')) {
            $activityLogger->record($user, 'auth', 'otp_sent', $request->ip(), [
                'purpose' => 'email_verify',
            ]);
        } else {
            $request->session()->flash(
                'otp_delivery_error',
                'Email verifikasi belum dapat dikirim. Silakan coba lagi nanti.',
            );
        }

        return redirect()->route('verifikasi');
    }
}
