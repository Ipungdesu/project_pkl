@extends('layouts.operator')

@section('title', 'Kelola Akun User')

@section('content')
    <div class="flex flex-col gap-6">
        <section class="flex flex-col gap-4 rounded-2xl border border-orange-100 bg-gradient-to-r from-orange-50/80 via-white to-amber-50/50 p-6 shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-ewf-orange">Identity &amp; Access Management</span>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-gray-900">Kelola Akun User</h1>
                <p class="mt-1 text-sm text-gray-600">Cari akun, kelola akses, dan pantau status pengguna.</p>
            </div>
            <button type="button" data-dialog-open="create-admin-dialog" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-ewf-orange to-ewf-amber px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:shadow-md">
                <span class="material-symbols-outlined text-[19px]">person_add</span>
                <span>Tambah Akun Admin</span>
            </button>
        </section>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
        @endif

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan akun">
            <article class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Total Pengguna</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-900">{{ number_format($totalUsers, 0, ',', '.') }}</p>
            </article>
            <article class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Akun Admin</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-900">{{ number_format($adminUsers, 0, ',', '.') }}</p>
            </article>
            <article class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Ditangguhkan</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-900">{{ number_format($suspendedUsers, 0, ',', '.') }}</p>
            </article>
            <article class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Terkunci</p>
                <p class="mt-2 text-3xl font-extrabold text-gray-900">{{ number_format($lockedUsers, 0, ',', '.') }}</p>
            </article>
        </section>

        <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
            <form method="GET" action="{{ route('operator.users.index') }}" class="grid grid-cols-1 gap-3 border-b border-gray-100 bg-gray-50/70 p-4 md:grid-cols-[minmax(0,1fr)_12rem_12rem_auto]">
                <label class="sr-only" for="user-search">Cari nama atau email</label>
                <input id="user-search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama atau email..." class="h-10 rounded-lg border border-gray-200 bg-white px-3 text-sm text-gray-900 placeholder:text-gray-400 focus:border-ewf-orange focus:outline-none">
                <label class="sr-only" for="user-role">Filter role</label>
                <select id="user-role" name="role" class="h-10 rounded-lg border border-gray-200 bg-white px-3 text-sm text-gray-700 focus:border-ewf-orange focus:outline-none">
                    <option value="">Semua Role</option>
                    @foreach (['operator', 'admin', 'magang', 'karyawan'] as $role)
                        <option value="{{ $role }}" @selected(($filters['role'] ?? '') === $role)>{{ ucfirst($role) }}</option>
                    @endforeach
                </select>
                <label class="sr-only" for="user-status">Filter status</label>
                <select id="user-status" name="status" class="h-10 rounded-lg border border-gray-200 bg-white px-3 text-sm text-gray-700 focus:border-ewf-orange focus:outline-none">
                    <option value="">Semua Status</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                    <option value="suspended" @selected(($filters['status'] ?? '') === 'suspended')>Ditangguhkan</option>
                    <option value="locked" @selected(($filters['status'] ?? '') === 'locked')>Terkunci</option>
                </select>
                <button type="submit" class="h-10 rounded-lg bg-ewf-orange px-5 text-sm font-semibold text-white transition hover:bg-ewf-orange-hover">Terapkan</button>
            </form>

            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-gray-100 bg-white text-xs font-bold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Pengguna</th>
                            <th scope="col" class="px-4 py-3.5">Role</th>
                            <th scope="col" class="px-4 py-3.5">Status</th>
                            <th scope="col" class="px-4 py-3.5">Login Terakhir</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse ($users as $user)
                            @php($isLocked = $user->locked_until !== null && $user->locked_until->isFuture())
                            <tr class="hover:bg-orange-50/30">
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="font-semibold text-gray-900">{{ $user->name }}</div>
                                    <div class="mt-0.5 text-xs text-gray-500">{{ $user->email }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    <span class="rounded-md bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700">{{ ucfirst($user->role) }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    @if ($user->status === 'suspended')
                                        <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-800">Ditangguhkan</span>
                                    @elseif ($isLocked)
                                        <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">Terkunci</span>
                                    @else
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Aktif</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-xs text-gray-600">
                                    @if ($user->last_login_at)
                                        <div>{{ $user->last_login_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</div>
                                        <div class="mt-0.5 font-ewf-mono text-gray-400">IP {{ $user->last_login_ip ?? '-' }}</div>
                                    @else
                                        <span class="text-gray-400">Belum pernah login</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    @if ($user->role === 'operator')
                                        <span class="text-xs text-gray-400">Akun operator dilindungi</span>
                                    @else
                                        <div class="inline-flex items-center gap-2">
                                            @if ($user->role === 'admin')
                                                <a href="{{ route('operator.users.edit', $user) }}" class="rounded-lg border border-gray-200 px-2.5 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">Ubah</a>
                                                <form method="POST" action="{{ route('operator.users.reset-password', $user) }}" onsubmit="return confirm('Buat password sementara baru untuk admin ini?')">
                                                    @csrf
                                                    <button type="submit" class="rounded-lg border border-amber-200 px-2.5 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-50">Reset Kredensial</button>
                                                </form>
                                            @endif
                                            @if ($user->status === 'suspended')
                                                <form method="POST" action="{{ route('operator.users.activate', $user) }}" onsubmit="return confirm('Aktifkan kembali akun ini?')">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="rounded-lg border border-emerald-200 px-2.5 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-50">Aktifkan</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('operator.users.suspend', $user) }}" onsubmit="return confirm('Tangguhkan akun ini?')">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="rounded-lg border border-red-200 px-2.5 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">Tangguhkan</button>
                                                </form>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-sm text-gray-500">Tidak ada akun yang cocok dengan filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($users->hasPages())
                <div class="border-t border-gray-100 bg-gray-50/70 px-5 py-4">{{ $users->links() }}</div>
            @endif
        </section>
    </div>

    <dialog id="create-admin-dialog" class="w-[calc(100%-2rem)] max-w-xl rounded-2xl p-0 shadow-2xl backdrop:bg-gray-900/60">
        <div class="flex items-start justify-between border-b border-gray-100 bg-gradient-to-r from-orange-50 via-white to-orange-50 px-6 py-5">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Tambah Akun Admin</h2>
                <p class="mt-1 text-xs text-gray-500">Password sementara dibuat otomatis dan hanya ditampilkan sekali.</p>
            </div>
            <button type="button" data-dialog-close="create-admin-dialog" aria-label="Tutup" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <form method="POST" action="{{ route('operator.users.admins.store') }}" class="space-y-4 p-6">
            @csrf
            <input type="hidden" name="_form" value="create-admin">
            <div>
                <label for="admin-name" class="mb-1.5 block text-sm font-semibold text-gray-700">Nama</label>
                <input id="admin-name" name="name" type="text" value="{{ old('name') }}" required maxlength="255" autocomplete="name" class="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 px-3.5 text-sm focus:border-ewf-orange focus:bg-white focus:outline-none">
                @foreach ($errors->getBag('createAdmin')->get('name') as $error)
                    <p class="mt-1 text-xs text-red-700">{{ $error }}</p>
                @endforeach
            </div>
            <div>
                <label for="admin-email" class="mb-1.5 block text-sm font-semibold text-gray-700">Email</label>
                <input id="admin-email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" class="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 px-3.5 text-sm focus:border-ewf-orange focus:bg-white focus:outline-none">
                @foreach ($errors->getBag('createAdmin')->get('email') as $error)
                    <p class="mt-1 text-xs text-red-700">{{ $error }}</p>
                @endforeach
            </div>
            @foreach ($errors->getBag('createAdmin')->get('_form') as $error)
                <p role="alert" class="text-xs text-red-700">{{ $error }}</p>
            @endforeach
            <div class="flex justify-end gap-2 border-t border-gray-100 pt-4">
                <button type="button" data-dialog-close="create-admin-dialog" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Batal</button>
                <button type="submit" class="rounded-lg bg-ewf-orange px-4 py-2 text-sm font-semibold text-white hover:bg-ewf-orange-hover">Buat Akun</button>
            </div>
        </form>
    </dialog>

    @if (session()->has('temporary_password'))
        <dialog id="temporary-password-dialog" class="w-[calc(100%-2rem)] max-w-lg rounded-2xl p-0 shadow-2xl backdrop:bg-gray-900/60">
            <div class="space-y-4 p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Password Sementara</h2>
                        <p class="mt-1 text-sm text-gray-600">Berikan kredensial ini secara aman kepada {{ session('temporary_password_email') }}. Password tidak dapat dilihat kembali setelah dialog ditutup.</p>
                    </div>
                    <button type="button" data-dialog-close="temporary-password-dialog" aria-label="Tutup" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>
                <code class="block break-all rounded-lg border border-amber-200 bg-amber-50 p-4 font-ewf-mono text-sm text-gray-900">{{ session('temporary_password') }}</code>
                <div class="flex justify-end">
                    <button type="button" data-dialog-close="temporary-password-dialog" class="rounded-lg bg-ewf-orange px-4 py-2 text-sm font-semibold text-white hover:bg-ewf-orange-hover">Selesai</button>
                </div>
            </div>
        </dialog>
    @endif

    @push('scripts')
        <script>
            document.querySelectorAll('[data-dialog-open]').forEach((button) => {
                button.addEventListener('click', () => {
                    document.getElementById(button.dataset.dialogOpen).showModal();
                });
            });

            document.querySelectorAll('[data-dialog-close]').forEach((button) => {
                button.addEventListener('click', () => {
                    document.getElementById(button.dataset.dialogClose).close();
                });
            });

            @if ($errors->getBag('createAdmin')->any())
                document.getElementById('create-admin-dialog').showModal();
            @endif

            @if (session()->has('temporary_password'))
                document.getElementById('temporary-password-dialog').showModal();
            @endif
        </script>
    @endpush
@endsection
