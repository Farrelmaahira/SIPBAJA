<?php

namespace App\Http\Requests\PPBJ;

use App\Rules\NonEmptyPdf;
use Illuminate\Foundation\Http\FormRequest;

class UpdateKlasifikasiPengadaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->Role?->nama === 'PPBJ';
    }

    public function rules(): array
    {
        return [
            'permohonan_mak_id' => ['required', 'integer', 'exists:permohonan_mak,id'],
            'jenis_id' => ['required', 'integer', 'exists:jenis_pengadaan,id'],
            'metode_id' => ['required', 'integer', 'exists:metode_pengadaan,id'],
            'level_id' => ['required', 'integer', 'exists:level_pengadaan,id'],
            'dokumen' => ['bail', 'nullable', 'file', new NonEmptyPdf, 'mimes:pdf', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'permohonan_mak_id.required' => 'Mata anggaran (MAK) wajib dipilih.',
            'permohonan_mak_id.exists' => 'Mata anggaran (MAK) tidak valid.',
            'jenis_id.required' => 'Jenis pengadaan wajib dipilih.',
            'jenis_id.exists' => 'Jenis pengadaan tidak valid.',
            'metode_id.required' => 'Metode pengadaan wajib dipilih.',
            'metode_id.exists' => 'Metode pengadaan tidak valid.',
            'level_id.required' => 'Tingkat level pengadaan wajib dipilih.',
            'dokumen.mimes' => 'Dokumen pengadaan harus berupa berkas PDF.',
            'dokumen.max' => 'Ukuran dokumen pengadaan maksimal 10 MB.',
        ];
    }
}
