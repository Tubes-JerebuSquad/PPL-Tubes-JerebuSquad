<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;

trait AturanTitikPanas
{
    protected function prepareForValidation(): void
    {
        $idEksternal = $this->input('id_rekaman_eksternal');
        $atribut = $this->input('atribut_titik_panas');

        $this->merge([
            'id_rekaman_eksternal' => is_string($idEksternal) && trim($idEksternal) === ''
                ? null
                : (is_string($idEksternal) ? trim($idEksternal) : $idEksternal),
            'atribut_titik_panas' => is_string($atribut) && trim($atribut) === ''
                ? null
                : $atribut,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function aturanDasar(?int $titikPanasId = null, ?int $sumberEksistingId = null): array
    {
        $aturanSumber = [
            'required',
            'integer',
            Rule::exists('sumber_data', 'sumber_id')->where(function (Builder $query) use ($sumberEksistingId): void {
                if ($sumberEksistingId !== null) {
                    $query->where(function (Builder $sub) use ($sumberEksistingId): void {
                        $sub->where('is_aktif', true)->orWhere('sumber_id', $sumberEksistingId);
                    });
                } else {
                    $query->where('is_aktif', true);
                }
            }),
        ];

        $aturanIdEksternal = ['nullable', 'string', 'max:200'];
        if (filled($this->input('id_rekaman_eksternal'))) {
            $unik = Rule::unique('titik_panas', 'id_rekaman_eksternal')
                ->where(fn (Builder $query) => $query->where('sumber_id', $this->integer('sumber_id')));

            if ($titikPanasId !== null) {
                $unik->ignore($titikPanasId, 'titik_panas_id');
            }

            $aturanIdEksternal[] = $unik;
        }

        return [
            'sumber_id' => $aturanSumber,
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'terdeteksi_pada' => ['nullable', 'date'],
            'nilai_keyakinan' => ['nullable', 'numeric', 'min:0', 'max:999.999'],
            'id_rekaman_eksternal' => $aturanIdEksternal,
            'atribut_titik_panas' => [
                'nullable',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null || trim((string) $value) === '') {
                        return;
                    }

                    $decoded = json_decode((string) $value, true);
                    if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                        $fail('Atribut tambahan harus berupa format JSON yang valid (contoh: {"satelit":"VIIRS"}).');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sumber_id.required' => 'Sumber data wajib dipilih.',
            'sumber_id.exists' => 'Sumber data yang dipilih tidak ditemukan atau tidak aktif.',
            'latitude.required' => 'Latitude wajib diisi.',
            'latitude.numeric' => 'Latitude harus berupa angka.',
            'latitude.between' => 'Latitude harus berada di antara -90 dan 90.',
            'longitude.required' => 'Longitude wajib diisi.',
            'longitude.numeric' => 'Longitude harus berupa angka.',
            'longitude.between' => 'Longitude harus berada di antara -180 dan 180.',
            'terdeteksi_pada.date' => 'Waktu deteksi harus berupa tanggal dan waktu yang valid.',
            'nilai_keyakinan.numeric' => 'Nilai keyakinan harus berupa angka.',
            'nilai_keyakinan.min' => 'Nilai keyakinan minimal 0.',
            'nilai_keyakinan.max' => 'Nilai keyakinan maksimal 999.999.',
            'id_rekaman_eksternal.max' => 'ID rekaman eksternal maksimal 200 karakter.',
            'id_rekaman_eksternal.unique' => 'Kombinasi sumber data dan ID rekaman eksternal sudah terdaftar.',
        ];
    }
}
