<?php

namespace App\Http\Requests\Inspeksi;

use App\Enums\KelasKeyakinan;
use App\Models\HasilInspeksi;
use App\Models\Pengguna;
use App\Models\TugasInspeksi;
use App\Support\WaktuInspeksi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SimpanDrafHasilInspeksiRequest extends FormRequest
{
    /**
     * Hanya Petugas Lapangan aktif yang ditugaskan yang boleh membuat draf baru
     * atau memperbarui draf yang masih DRAFT. Hasil SUBMITTED tetap terkunci.
     */
    public function authorize(): bool
    {
        $pengguna = $this->user();
        $tugas = $this->route('tugas');

        if (! $pengguna instanceof Pengguna || ! $tugas instanceof TugasInspeksi) {
            return false;
        }

        $hasilTerbaru = $tugas->hasilTerbaru;

        if ($hasilTerbaru instanceof HasilInspeksi) {
            return Gate::forUser($pengguna)->allows('update', $hasilTerbaru);
        }

        return Gate::forUser($pengguna)->allows('create', [HasilInspeksi::class, $tugas]);
    }

    /**
     * Rapikan input agar nilai kosong/spasi dan variasi huruf tidak lolos.
     */
    protected function prepareForValidation(): void
    {
        foreach (['temuan', 'interpretasi', 'rekomendasi'] as $kolom) {
            if (is_string($this->input($kolom))) {
                $this->merge([$kolom => trim($this->input($kolom))]);
            }
        }

        if (is_string($this->input('kelas_keyakinan'))) {
            $this->merge([
                'kelas_keyakinan' => strtoupper(trim($this->input('kelas_keyakinan'))),
            ]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'temuan' => ['required', 'string'],
            'kelas_keyakinan' => [
                'required',
                'string',
                Rule::in(array_column(KelasKeyakinan::cases(), 'value')),
            ],
            'diinspeksi_pada' => ['required', 'date'],
            'interpretasi' => ['nullable', 'string'],
            'rekomendasi' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'hapus_lokasi' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'temuan' => 'temuan',
            'kelas_keyakinan' => 'kelas keyakinan',
            'diinspeksi_pada' => 'waktu inspeksi',
            'interpretasi' => 'interpretasi',
            'rekomendasi' => 'rekomendasi',
            'latitude' => 'latitude',
            'longitude' => 'longitude',
            'hapus_lokasi' => 'hapus lokasi',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'temuan.required' => 'Temuan hasil inspeksi wajib diisi.',
            'temuan.string' => 'Temuan hasil inspeksi harus berupa teks.',
            'kelas_keyakinan.required' => 'Kelas keyakinan wajib dipilih.',
            'kelas_keyakinan.in' => 'Kelas keyakinan tidak dikenal.',
            'diinspeksi_pada.required' => 'Waktu inspeksi wajib diisi.',
            'diinspeksi_pada.date' => 'Waktu inspeksi harus berupa tanggal yang valid.',
            'interpretasi.string' => 'Interpretasi harus berupa teks.',
            'rekomendasi.string' => 'Rekomendasi harus berupa teks.',
            'latitude.numeric' => 'Latitude harus berupa angka.',
            'latitude.between' => 'Latitude harus berada pada rentang -90 sampai 90.',
            'latitude.required_with' => 'Latitude dan longitude harus diisi bersamaan.',
            'longitude.numeric' => 'Longitude harus berupa angka.',
            'longitude.between' => 'Longitude harus berada pada rentang -180 sampai 180.',
            'longitude.required_with' => 'Latitude dan longitude harus diisi bersamaan.',
            'hapus_lokasi.boolean' => 'Hapus lokasi harus berupa boolean.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $adaKoordinat = filled($this->input('latitude')) || filled($this->input('longitude'));

            if ($this->boolean('hapus_lokasi') && $adaKoordinat) {
                $validator->errors()->add(
                    'hapus_lokasi',
                    'Hapus lokasi tidak boleh digabung dengan latitude/longitude.'
                );
            }

            if (! $validator->errors()->has('diinspeksi_pada')
                && WaktuInspeksi::melebihiSekarang($this->input('diinspeksi_pada'))) {
                $validator->errors()->add(
                    'diinspeksi_pada',
                    WaktuInspeksi::PESAN_MELEBIHI_WAKTU_INI,
                );
            }
        });
    }
}
