<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operator\IndexUsersRequest;
use App\Http\Requests\Operator\ResetAdminPasswordRequest;
use App\Http\Requests\Operator\StoreAdminRequest;
use App\Http\Requests\Operator\UpdateAdminRequest;
use App\Http\Requests\Operator\UpdateUserStatusRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(IndexUsersRequest $request): View
    {
        $filters = $request->validated();
        $now = now();

        $lastLoginAt = ActivityLog::query()
            ->select('created_at')
            ->whereColumn('activity_logs.user_id', 'users.id')
            ->where('category', 'auth')
            ->where('action', 'login_success')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(1);
        $lastLoginIp = ActivityLog::query()
            ->select('ip_address')
            ->whereColumn('activity_logs.user_id', 'users.id')
            ->where('category', 'auth')
            ->where('action', 'login_success')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(1);

        $usersQuery = User::query()
            ->addSelect([
                'last_login_at' => $lastLoginAt,
                'last_login_ip' => $lastLoginIp,
            ])
            ->withCasts(['last_login_at' => 'datetime'])
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $search = Str::lower($search);
                $query->where(function (Builder $query) use ($search): void {
                    $query->whereRaw('LOWER(name) LIKE ?', ['%'.$search.'%'])
                        ->orWhereRaw('LOWER(email) LIKE ?', ['%'.$search.'%']);
                });
            })
            ->when($filters['role'] ?? null, fn (Builder $query, string $role): Builder => $query->where('role', $role));

        match ($filters['status'] ?? null) {
            'active' => $usersQuery->where('status', 'active')
                ->where(fn (Builder $query): Builder => $query->whereNull('locked_until')->orWhere('locked_until', '<=', $now)),
            'suspended' => $usersQuery->where('status', 'suspended'),
            'locked' => $usersQuery->where('status', 'active')->where('locked_until', '>', $now),
            default => null,
        };

        return view('operator.users.index', [
            'users' => $usersQuery->orderBy('name')->paginate(10)->withQueryString(),
            'totalUsers' => User::query()->count(),
            'adminUsers' => User::query()->where('role', 'admin')->count(),
            'suspendedUsers' => User::query()->where('status', 'suspended')->count(),
            'lockedUsers' => User::query()
                ->where('status', 'active')
                ->where('locked_until', '>', $now)
                ->count(),
            'filters' => $filters,
        ]);
    }

    public function storeAdmin(StoreAdminRequest $request): RedirectResponse
    {
        $validated = $request->safe()->only(['name', 'email']);
        $temporaryPassword = Str::random(32);

        DB::transaction(function () use ($request, $validated, $temporaryPassword): void {
            $admin = User::forceCreate([
                ...$validated,
                'password' => $temporaryPassword,
                'role' => 'admin',
                'status' => 'active',
                'email_verified_at' => now(),
                'created_by' => $request->user()->getKey(),
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->getKey(),
                'category' => 'admin',
                'action' => 'admin_created',
                'entity_type' => 'users',
                'entity_id' => $admin->getKey(),
                'ip_address' => $request->ip(),
                'metadata' => ['role' => 'admin'],
            ]);
        });

        return redirect()->route('operator.users.index')
            ->with('temporary_password', $temporaryPassword)
            ->with('temporary_password_email', $validated['email']);
    }

    public function edit(User $user): View
    {
        abort_unless($user->isAdmin(), 404);

        return view('operator.users.edit', ['admin' => $user]);
    }

    public function update(UpdateAdminRequest $request, User $user): RedirectResponse
    {
        $validated = $request->safe()->only(['name', 'email']);

        DB::transaction(function () use ($request, $user, $validated): void {
            $user->update($validated);

            ActivityLog::create([
                'user_id' => $request->user()->getKey(),
                'category' => 'admin',
                'action' => 'admin_updated',
                'entity_type' => 'users',
                'entity_id' => $user->getKey(),
                'ip_address' => $request->ip(),
                'metadata' => ['changed_fields' => array_keys($validated)],
            ]);
        });

        return redirect()->route('operator.users.index')->with('status', 'Akun admin berhasil diperbarui.');
    }

    public function suspend(UpdateUserStatusRequest $request, User $user): RedirectResponse
    {
        return $this->changeStatus($request, $user, 'suspended');
    }

    public function activate(UpdateUserStatusRequest $request, User $user): RedirectResponse
    {
        return $this->changeStatus($request, $user, 'active');
    }

    public function resetPassword(ResetAdminPasswordRequest $request, User $user): RedirectResponse
    {
        $temporaryPassword = Str::random(32);

        DB::transaction(function () use ($request, $user, $temporaryPassword): void {
            $user->forceFill([
                'password' => $temporaryPassword,
                'remember_token' => Str::random(60),
            ])->save();

            $this->revokeDatabaseSessions($user->getKey());

            ActivityLog::create([
                'user_id' => $request->user()->getKey(),
                'category' => 'security',
                'action' => 'password_reset_issued',
                'entity_type' => 'users',
                'entity_id' => $user->getKey(),
                'ip_address' => $request->ip(),
                'metadata' => ['target_role' => 'admin'],
            ]);
        });

        return redirect()->route('operator.users.index')
            ->with('temporary_password', $temporaryPassword)
            ->with('temporary_password_email', $user->email);
    }

    private function changeStatus(
        UpdateUserStatusRequest $request,
        User $user,
        string $status,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $user, $status): void {
            $attributes = ['status' => $status];

            if ($status === 'active') {
                $attributes['locked_until'] = null;
                $attributes['failed_login_count'] = 0;
            }

            $user->forceFill($attributes)->save();

            ActivityLog::create([
                'user_id' => $request->user()->getKey(),
                'category' => 'admin',
                'action' => $status === 'suspended' ? 'user_suspended' : 'user_activated',
                'entity_type' => 'users',
                'entity_id' => $user->getKey(),
                'ip_address' => $request->ip(),
                'metadata' => ['role' => $user->role],
            ]);
        });

        $message = $status === 'suspended'
            ? 'Akun berhasil ditangguhkan.'
            : 'Akun berhasil diaktifkan kembali.';

        return redirect()->route('operator.users.index')->with('status', $message);
    }

    private function revokeDatabaseSessions(int|string $userId): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $connection = config('session.connection');
        $sessions = $connection === null
            ? DB::table(config('session.table'))
            : DB::connection($connection)->table(config('session.table'));

        $sessions->where('user_id', $userId)->delete();
    }
}
