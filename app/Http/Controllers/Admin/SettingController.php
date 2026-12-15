<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\FileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class SettingController extends Controller
{
    /**
     * Tampilkan halaman pengaturan akun & profil admin.
     */
    public function index(Request $request): View
    {
        $user = $this->authorizePanelUser($request);

        return view('admin.pengaturan', [
            'user' => $user,
        ]);
    }

    /**
     * Perbarui data profil admin.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $this->authorizePanelUser($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
        ]);

        $user->fill([
            'name' => $validated['name'],
            'email' => mb_strtolower($validated['email']),
        ])->save();

        ActivityLog::create([
            'user_id' => $user->getKey(),
            'category' => 'security',
            'action' => 'profile_updated',
            'entity_type' => 'users',
            'entity_id' => $user->id,
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', 'Informasi profil berhasil diperbarui.');
    }

    /**
     * Unggah dan perbarui foto profil admin.
     */
    public function updateAvatar(Request $request): RedirectResponse
    {
        $user = $this->authorizePanelUser($request);

        $validated = $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'avatar.required' => 'Pilih file foto profil terlebih dahulu.',
            'avatar.image' => 'File yang diunggah harus berupa gambar.',
            'avatar.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $avatar = $validated['avatar'];
        if (! $avatar instanceof UploadedFile) {
            throw new RuntimeException('Foto profil tidak valid.');
        }

        $oldPath = $user->avatar_path;
        $newPath = $avatar->storePublicly('avatars', FileStorage::publicDiskName());

        if (! is_string($newPath)) {
            throw new RuntimeException('Foto profil gagal disimpan.');
        }

        try {
            DB::transaction(function () use ($request, $user, $newPath): void {
                $user->forceFill([
                    'avatar_path' => $newPath,
                ])->save();

                ActivityLog::create([
                    'user_id' => $user->getKey(),
                    'category' => 'security',
                    'action' => 'avatar_updated',
                    'entity_type' => 'users',
                    'entity_id' => $user->id,
                    'ip_address' => $request->ip(),
                ]);
            });
        } catch (Throwable $exception) {
            $this->deleteStoredAvatar($newPath);

            throw $exception;
        }

        if ($oldPath !== null && $oldPath !== $newPath) {
            $this->deleteStoredAvatar($oldPath);
        }

        return back()->with('success', 'Foto profil berhasil diperbarui.');
    }

    /**
     * Hapus foto profil admin dan kembalikan ke avatar bawaan.
     */
    public function destroyAvatar(Request $request): RedirectResponse
    {
        $user = $this->authorizePanelUser($request);
        $oldPath = $user->avatar_path;

        if ($oldPath === null) {
            return back()->with('success', 'Foto profil sudah menggunakan avatar bawaan.');
        }

        DB::transaction(function () use ($request, $user): void {
            $user->forceFill([
                'avatar_path' => null,
            ])->save();

            ActivityLog::create([
                'user_id' => $user->getKey(),
                'category' => 'security',
                'action' => 'avatar_removed',
                'entity_type' => 'users',
                'entity_id' => $user->id,
                'ip_address' => $request->ip(),
            ]);
        });

        $this->deleteStoredAvatar($oldPath);

        return back()->with('success', 'Foto profil berhasil dihapus.');
    }

    /**
     * Perbarui kata sandi admin.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $this->authorizePanelUser($request);

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini tidak cocok.']);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        ActivityLog::create([
            'user_id' => $user->getKey(),
            'category' => 'security',
            'action' => 'password_updated',
            'entity_type' => 'users',
            'entity_id' => $user->id,
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', 'Kata sandi Anda berhasil diperbarui.');
    }

    private function authorizePanelUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && ($user->isAdmin() || $user->isOperator()), 403);

        return $user;
    }

    private function deleteStoredAvatar(string $path): void
    {
        if (! FileStorage::publicDisk()->delete($path)) {
            Log::warning('Foto profil admin gagal dihapus dari storage.', ['path' => $path]);
        }
    }
}
