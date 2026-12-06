<?php

namespace App\Http\Requests\PPBJ;

use App\Rules\NonEmptyPdf;
use Illuminate\Foundation\Http\FormRequest;

class StoreDraftPengadaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->Role?->nama === 'PPBJ';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.permohonan_mak_id' => ['required', 'integer'],
            'items.*.jenis_id' => ['required', 'integer', 'exists:jenis_pengadaan,id'],
            'items.*.metode_id' => ['required', 'integer', 'exists:metode_pengadaan,id'],
            'items.*.level_id' => ['required', 'integer', 'exists:level_pengadaan,id'],
            'items.*.dokumen' => ['bail', 'nullable', 'file', new NonEmptyPdf, 'max:20480', 'mimes:pdf,doc,docx'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Setidaknya harus ada satu paket pengadaan.',
            'items.*.permohonan_mak_id.required' => 'Mata Anggaran Kegiatan wajib dipilih.',
            'items.*.jenis_id.required' => 'Jenis pengadaan wajib dipilih.',
            'items.*.metode_id.required' => 'Metode pengadaan wajib dipilih.',
            'items.*.level_id.required' => 'Tingkat level pengadaan wajib dipilih.',
            'items.*.dokumen.max' => 'Ukuran berkas dokumen pengadaan maksimal 20 MB.',
            'items.*.dokumen.mimes' => 'Format berkas dokumen pengadaan harus berupa PDF, DOC, atau DOCX.',
        ];
    }
}
