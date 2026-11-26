@extends('layouts.operator')

@section('title', 'Overview Operator')

@section('content')
    <section class="flex flex-col gap-4 rounded-2xl border border-orange-100 bg-gradient-to-r from-orange-50/80 via-white to-amber-50/50 p-6 shadow-sm sm:p-7">
        <div>
            <span class="rounded-full bg-orange-100 px-3 py-1 text-xs font-bold uppercase tracking-wider text-ewf-orange">Panel Operator</span>
            <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-gray-900 sm:text-3xl">Overview</h1>
            <p class="mt-1 text-sm text-gray-600">Ringkasan operasional sistem dan aktivitas pengguna.</p>
        </div>
        <div>
            <a href="{{ route('admin.jobs.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-ewf-orange to-ewf-amber px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:shadow-md">
                <span class="material-symbols-outlined text-[18px]">work</span>
                <span>Kelola Lowongan</span>
            </a>
        </div>
    </section>
@endsection
