<?php

namespace App\Http\Requests\Pengawas;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RealisasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses sudah dijaga middleware 'pengawas'
    }

    public function rules(): array
    {
        $mulai = $this->route('kegiatan')->tanggal_mulai->toDateString();

        return [
            'tanggal_realisasi' => ['required', 'date', 'after_or_equal:'.$mulai, 'before_or_equal:today'],
            'status_pengukuran' => ['required', Rule::in(['TERUKUR', 'SEBAGIAN', 'BELUM_DIUKUR'])],
            'area_terealisasi' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'kuantitas_terealisasi' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'satuan_kuantitas' => ['nullable', 'required_with:kuantitas_terealisasi', 'string', 'max:50'],
            'jumlah_pohon' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'tingkat_kelangsungan_hidup' => ['nullable', 'numeric', 'between:0,100'],
            'catatan_tindak_lanjut' => ['nullable', 'string', 'max:5000'],
        ];
    }
}