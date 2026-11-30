@extends(auth()->user()?->isOperator() ? 'layouts.operator' : 'layouts.app')

@section('title', 'Kelola Lowongan')

@section('content')
    <div class="flex flex-col gap-6">
        <section class="flex flex-col gap-4 rounded-2xl border border-orange-100 bg-gradient-to-r from-orange-50/80 via-white to-amber-50/50 p-6 shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-ewf-orange">Peluang karier</span>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-gray-900">Kelola Lowongan</h1>
                <p class="mt-1 text-sm text-gray-600">Buat, ubah, dan aktif/nonaktifkan lowongan magang serta kerja.</p>
            </div>
            <a href="{{ route('admin.jobs.create') }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-ewf-orange to-ewf-amber px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:shadow-md">
                <span class="material-symbols-outlined text-[18px]">add</span>
                <span>Buat Lowongan</span>
            </a>
        </section>

        @if (session('status'))
            <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                <ul class="list-disc list-inside">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($jobOpenings as $jobOpening)
                <article class="group overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    <div class="relative aspect-[16/9] overflow-hidden bg-orange-50">
                        @if ($jobOpening->image_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($jobOpening->image_path) }}" alt="Gambar {{ $jobOpening->title }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]">
                        @else
                            <div class="flex h-full items-center justify-center text-ewf-orange">
                                <span class="material-symbols-outlined text-5xl">work</span>
                            </div>
                        @endif
                        <span class="absolute left-3 top-3 rounded-full px-3 py-1 text-xs font-semibold {{ $jobOpening->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-700' }}">
                            {{ $jobOpening->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="flex flex-col gap-4 p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <span class="text-xs font-semibold uppercase tracking-wide text-ewf-orange">{{ $jobOpening->type === 'magang' ? 'Magang' : 'Kerja' }}</span>
                                <h2 class="mt-1 text-lg font-bold leading-snug text-gray-900">{{ $jobOpening->title }}</h2>
                            </div>
                            <span class="material-symbols-outlined text-gray-400">more_horiz</span>
                        </div>
                        <p class="line-clamp-3 min-h-14 text-sm leading-relaxed text-gray-600">{{ $jobOpening->description }}</p>
                        <div class="grid grid-cols-2 gap-3 border-y border-gray-100 py-3 text-sm">
                            <div>
                                <span class="block text-xs text-gray-500">Jumlah posisi</span>
                                <span class="mt-1 inline-flex items-center gap-1 font-semibold text-gray-800">
                                    <span class="material-symbols-outlined text-base text-ewf-orange">groups</span>
                                    {{ number_format($jobOpening->position_count, 0, ',', '.') }} posisi
                                </span>
                            </div>
                            <div>
                                <span class="block text-xs text-gray-500">Deadline</span>
                                <span class="mt-1 block font-semibold text-gray-800">{{ $jobOpening->deadline?->format('d M Y') ?? 'Tidak ditentukan' }}</span>
                            </div>
                            <div class="col-span-2">
                                <span class="block text-xs text-gray-500">Pelamar</span>
                                <span class="mt-1 inline-flex items-center gap-1 font-semibold text-gray-800">
                                    <span class="material-symbols-outlined text-base text-ewf-orange">person</span>
                                    {{ number_format($jobOpening->applications_count, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <a href="{{ route('admin.jobs.edit', $jobOpening) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 px-3 py-2 text-sm font-semibold text-gray-700 transition hover:border-ewf-orange hover:text-ewf-orange">
                                <span class="material-symbols-outlined text-base">edit</span>
                                Ubah
                            </a>
                            <form method="POST" action="{{ route('admin.jobs.toggle', $jobOpening) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-semibold transition {{ $jobOpening->is_active ? 'text-amber-700 hover:bg-amber-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                    <span class="material-symbols-outlined text-base">{{ $jobOpening->is_active ? 'pause_circle' : 'play_circle' }}</span>
                                    {{ $jobOpening->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded-2xl border border-dashed border-orange-200 bg-white px-6 py-14 text-center">
                    <span class="material-symbols-outlined text-5xl text-ewf-orange">work</span>
                    <h2 class="mt-3 text-lg font-bold text-gray-900">Belum ada lowongan</h2>
                    <p class="mt-1 text-sm text-gray-500">Buat lowongan pertama untuk mulai menerima pelamar.</p>
                    <a href="{{ route('admin.jobs.create') }}" class="mt-5 inline-flex items-center gap-2 rounded-xl bg-ewf-orange px-4 py-2.5 text-sm font-semibold text-white hover:bg-ewf-orange-hover">
                        <span class="material-symbols-outlined text-lg">add</span>
                        Buat Lowongan
                    </a>
                </div>
            @endforelse
        </section>
        @if ($jobOpenings->hasPages())
            <div class="rounded-xl border border-gray-100 bg-white px-5 py-4">{{ $jobOpenings->links() }}</div>
        @endif
    </div>
@endsection
