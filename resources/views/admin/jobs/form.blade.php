<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label class="mb-1.5 block text-sm font-semibold text-gray-700" for="title">Judul lowongan</label>
        <input id="title" name="title" type="text" required value="{{ old('title', $jobOpening->title) }}" class="w-full rounded-xl border-gray-200 text-sm focus:border-ewf-orange focus:ring-ewf-orange">
    </div>
    <div>
        <label class="mb-1.5 block text-sm font-semibold text-gray-700" for="type">Tipe lowongan</label>
        <select id="type" name="type" required class="w-full rounded-xl border-gray-200 text-sm focus:border-ewf-orange focus:ring-ewf-orange">
            <option value="magang" @selected(old('type', $jobOpening->type) === 'magang')>Magang</option>
            <option value="kerja" @selected(old('type', $jobOpening->type) === 'kerja')>Kerja</option>
        </select>
    </div>
    <div>
        <label class="mb-1.5 block text-sm font-semibold text-gray-700" for="position_count">Jumlah posisi</label>
        <input id="position_count" name="position_count" type="number" min="1" max="65535" required value="{{ old('position_count', $jobOpening->position_count ?? 1) }}" class="w-full rounded-xl border-gray-200 text-sm focus:border-ewf-orange focus:ring-ewf-orange">
    </div>
    <div class="sm:col-span-2">
        <label class="mb-1.5 block text-sm font-semibold text-gray-700" for="deadline">Batas akhir pendaftaran</label>
        <input id="deadline" name="deadline" type="date" value="{{ old('deadline', optional($jobOpening->deadline)->format('Y-m-d')) }}" class="w-full rounded-xl border-gray-200 text-sm focus:border-ewf-orange focus:ring-ewf-orange">
    </div>
    <div class="sm:col-span-2">
        <label class="mb-1.5 block text-sm font-semibold text-gray-700" for="image">Gambar lowongan</label>
        @if ($jobOpening->image_path)
            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($jobOpening->image_path) }}" alt="Gambar saat ini untuk {{ $jobOpening->title }}" class="mb-3 h-44 w-full rounded-xl object-cover sm:w-80">
        @endif
        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" {{ $jobOpening->exists ? '' : 'required' }} class="block w-full rounded-xl border border-gray-200 text-sm text-gray-600 file:mr-4 file:rounded-lg file:border-0 file:bg-orange-50 file:px-4 file:py-2.5 file:font-semibold file:text-ewf-orange hover:file:bg-orange-100">
        <p class="mt-1.5 text-xs text-gray-500">Format JPG, PNG, atau WEBP; maksimal 5 MB. Gambar baru wajib saat membuat lowongan.</p>
    </div>
    <div class="sm:col-span-2">
        <label class="mb-1.5 block text-sm font-semibold text-gray-700" for="description">Deskripsi</label>
        <textarea id="description" name="description" rows="5" required class="w-full rounded-xl border-gray-200 text-sm focus:border-ewf-orange focus:ring-ewf-orange">{{ old('description', $jobOpening->description) }}</textarea>
    </div>
    <div class="sm:col-span-2">
        <label class="mb-1.5 block text-sm font-semibold text-gray-700" for="requirements">Persyaratan</label>
        <textarea id="requirements" name="requirements" rows="4" class="w-full rounded-xl border-gray-200 text-sm focus:border-ewf-orange focus:ring-ewf-orange">{{ old('requirements', $jobOpening->requirements) }}</textarea>
    </div>
    <label class="sm:col-span-2 inline-flex items-center gap-2">
        <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $jobOpening->is_active ?? true)) class="rounded border-gray-300 text-ewf-orange focus:ring-ewf-orange">
        <span class="text-sm font-medium text-gray-700">Aktifkan lowongan</span>
    </label>
</div>
