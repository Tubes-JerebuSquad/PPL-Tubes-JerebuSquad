<?php

namespace App\Http\Requests\Pengawas;

use App\Support\PenugasanInspeksi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanPenugasanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isPengawas();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ditugaskan_kepada' => [
                'required',
                'integer',
                Rule::exists('pengguna', 'pengguna_id')->where(function ($q) {
                    $q->whereIn('peran_id', \Illuminate\Support\Facades\DB::table('peran')->where('nama_peran', 'Petugas Lapangan')->select('peran_id'))
                        ->where('status_akun', 'ACTIVE');
                }),
            ],
            'prioritas' => ['required', Rule::in(array_keys(PenugasanInspeksi::PRIORITAS))],
            'tenggat_waktu' => ['nullable', 'date', 'after_or_equal:today'],
            'instruksi' => ['nullable', 'string', 'max:2000'],
            'jenis_tindak_lanjut' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ditugaskan_kepada.required' => 'Petugas lapangan wajib dipilih.',
            'ditugaskan_kepada.exists' => 'Petugas yang dipilih tidak valid atau tidak aktif.',
            'prioritas.required' => 'Prioritas wajib dipilih.',
            'prioritas.in' => 'Prioritas tidak valid.',
            'tenggat_waktu.after_or_equal' => 'Tenggat tidak boleh di masa lalu.',
        ];
    }

    /**
     * @return array{ditugaskan_kepada:int, prioritas:string, tenggat_waktu:?string, instruksi:?string, jenis_tindak_lanjut:?string}
     */
    public function dataPenugasan(): array
    {
        $d = $this->validated();

        return [
            'ditugaskan_kepada' => (int) $d['ditugaskan_kepada'],
            'prioritas' => $d['prioritas'],
            'tenggat_waktu' => $d['tenggat_waktu'] ?? null,
            'instruksi' => $d['instruksi'] ?? null,
            'jenis_tindak_lanjut' => $d['jenis_tindak_lanjut'] ?? null,
        ];
    }
}