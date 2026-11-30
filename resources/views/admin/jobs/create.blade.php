@extends(auth()->user()?->isOperator() ? 'layouts.operator' : 'layouts.app')

@section('title', 'Buat Lowongan')

@section('content')
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6">
        <section class="rounded-2xl border border-orange-100 bg-gradient-to-r from-orange-50/80 via-white to-amber-50/50 p-6 shadow-sm">
            <a href="{{ route('admin.jobs.index') }}" class="text-sm font-semibold text-ewf-orange hover:text-ewf-orange-hover">&larr; Kembali ke Kelola Lowongan</a>
            <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-gray-900">Buat Lowongan</h1>
            <p class="mt-1 text-sm text-gray-600">Lengkapi detail, jumlah posisi, dan gambar lowongan.</p>
        </section>
        <section class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm sm:p-8">
            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                    <ul class="list-disc list-inside">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            <form method="POST" action="{{ route('admin.jobs.store') }}" enctype="multipart/form-data" class="flex flex-col gap-5">
                @csrf
                @include('admin.jobs.form')
                <div class="flex flex-wrap gap-3 border-t border-gray-100 pt-5">
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-ewf-orange to-ewf-amber px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:shadow-md">Simpan Lowongan</button>
                    <a href="{{ route('admin.jobs.index') }}" class="inline-flex items-center justify-center rounded-xl border border-gray-200 px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">Batal</a>
                </div>
            </form>
        </section>
    </div>
@endsection
