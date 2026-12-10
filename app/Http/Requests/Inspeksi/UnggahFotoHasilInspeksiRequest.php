<?php

namespace App\Http\Requests\Inspeksi;

use App\Models\HasilInspeksi;
use App\Models\Pengguna;
use App\Models\TugasInspeksi;
use App\Services\HasilInspeksiService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UnggahFotoHasilInspeksiRequest extends FormRequest
{
    /**
     * Hanya Petugas Lapangan aktif yang ditugaskan yang boleh menambah foto
     * pada draf terbaru. Hasil SUBMITTED tetap terkunci.
     */
    public function authorize(): bool
    {
        $pengguna = $this->user();
        $tugas = $this->route('tugas');

        if (! $pengguna instanceof Pengguna || ! $tugas instanceof TugasInspeksi) {
            return false;
        }

        $hasilTerbaru = $tugas->hasilTerbaru;

        return $hasilTerbaru instanceof HasilInspeksi
            && Gate::forUser($pengguna)->allows('lampirkanFoto', $hasilTerbaru);
    }

    /**
     * Batas maksimal per permintaan. Total foto yang sudah tersimpan tetap
     * diperiksa oleh HasilInspeksiService::lampirkanFoto().
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'foto' => [
                'required',
                'array',
                'min:1',
                'max:'.HasilInspeksiService::MAKSIMAL_FOTO,
            ],
            'foto.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'foto' => 'foto',
            'foto.*' => 'foto',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'foto.required' => 'Minimal satu foto harus dilampirkan.',
            'foto.array' => 'Foto harus dikirim sebagai daftar berkas.',
            'foto.min' => 'Minimal satu foto harus dilampirkan.',
            'foto.max' => 'Jumlah foto maksimal '.HasilInspeksiService::MAKSIMAL_FOTO.' berkas per permintaan.',
            'foto.*.image' => 'Setiap lampiran harus berupa berkas gambar.',
            'foto.*.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
        ];
    }
}
