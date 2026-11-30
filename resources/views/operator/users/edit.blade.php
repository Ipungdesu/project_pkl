@extends('layouts.operator')

@section('title', 'Ubah Akun Admin')

@section('content')
    <section class="mx-auto w-full max-w-2xl">
        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm sm:p-8">
            <a href="{{ route('operator.users.index') }}" class="text-sm font-semibold text-ewf-orange hover:text-ewf-orange-hover">&larr; Kembali ke Kelola Akun</a>
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-gray-900">Ubah Akun Admin</h1>
            <p class="mt-1 text-sm text-gray-600">Perbarui nama dan email akun admin.</p>

            <form method="POST" action="{{ route('operator.users.update', $admin) }}" class="mt-6 space-y-5">
                @csrf
                @method('PUT')
                <div>
                    <label for="admin-name" class="mb-1.5 block text-sm font-semibold text-gray-700">Nama</label>
                    <input id="admin-name" name="name" type="text" value="{{ old('name', $admin->name) }}" required maxlength="255" class="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 px-3.5 text-sm focus:border-ewf-orange focus:bg-white focus:outline-none">
                    @foreach ($errors->getBag('updateAdmin')->get('name') as $error)
                        <p class="mt-1 text-xs text-red-700">{{ $error }}</p>
                    @endforeach
                </div>
                <div>
                    <label for="admin-email" class="mb-1.5 block text-sm font-semibold text-gray-700">Email</label>
                    <input id="admin-email" name="email" type="email" value="{{ old('email', $admin->email) }}" required maxlength="255" class="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 px-3.5 text-sm focus:border-ewf-orange focus:bg-white focus:outline-none">
                    @foreach ($errors->getBag('updateAdmin')->get('email') as $error)
                        <p class="mt-1 text-xs text-red-700">{{ $error }}</p>
                    @endforeach
                </div>
                <div class="flex justify-end gap-2 border-t border-gray-100 pt-5">
                    <a href="{{ route('operator.users.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Batal</a>
                    <button type="submit" class="rounded-lg bg-ewf-orange px-4 py-2 text-sm font-semibold text-white hover:bg-ewf-orange-hover">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </section>
@endsection
