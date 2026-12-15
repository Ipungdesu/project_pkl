<?php

namespace App\Http\Requests\Admin;

use App\Services\DocumentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'placement_id' => ['required', 'integer', 'exists:intern_placements,id'],
            'type' => ['required', 'string', Rule::in(DocumentService::MANAGED_TYPES)],
            'nama_tampil' => ['nullable', 'string', 'max:255'],
            'kampus' => ['nullable', 'string', 'max:255'],
            'jurusan' => ['nullable', 'string', 'max:255'],
            'nim' => ['nullable', 'string', 'max:100'],
            'divisi' => ['nullable', 'string', 'max:150'],
            'mentor' => ['nullable', 'string', 'max:150'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'tanggal_surat' => ['nullable', 'date'],
            'penandatangan_nama' => ['nullable', 'string', 'max:150'],
            'penandatangan_jabatan' => ['nullable', 'string', 'max:150'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
