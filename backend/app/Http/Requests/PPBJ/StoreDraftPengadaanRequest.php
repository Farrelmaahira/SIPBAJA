<?php

namespace App\Http\Requests\PPBJ;

use App\Models\LevelPengadaan;
use App\Rules\NonEmptyPdf;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
            'items.*.pp_id' => ['nullable', 'string'],
            'items.*.dokumen' => ['bail', 'required', 'file', new NonEmptyPdf, 'max:20480', 'mimes:pdf,doc,docx'],
        ];
    }

    /**
     * Memastikan penanggung jawab PP wajib dipilih jika level pengadaan adalah 50 - 200 Juta.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $items = $this->input('items', []);
            if (! is_array($items) || $items === []) {
                return;
            }

            $levelIds = collect($items)
                ->pluck('level_id')
                ->filter(fn ($id) => is_numeric($id))
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();

            if ($levelIds->isEmpty()) {
                return;
            }

            $levels = LevelPengadaan::whereIn('id', $levelIds)->get()->keyBy('id');

            foreach ($items as $index => $item) {
                $levelId = isset($item['level_id']) && is_numeric($item['level_id']) ? (int) $item['level_id'] : null;
                if (! $levelId) {
                    continue;
                }

                $level = $levels->get($levelId);
                if (! $level) {
                    continue;
                }

                $requiresPp = (bool) $level->perlu_review_pp
                    || str_contains((string) $level->nama, '50-200')
                    || (int) $level->min_nominal === 50000000;

                if ($requiresPp && empty($item['pp_id'])) {
                    $validator->errors()->add(
                        "items.{$index}.pp_id",
                        'Penanggung jawab PP wajib dipilih untuk level 50 - 200 Juta.'
                    );
                }
            }
        });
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
            'items.*.dokumen.required' => 'Dokumen pengadaan wajib diunggah.',
            'items.*.dokumen.max' => 'Ukuran berkas dokumen pengadaan maksimal 20 MB.',
            'items.*.dokumen.mimes' => 'Format berkas dokumen pengadaan harus berupa PDF, DOC, atau DOCX.',
        ];
    }
}
