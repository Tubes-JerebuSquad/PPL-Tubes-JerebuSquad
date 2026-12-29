<?php

namespace App\Http\Requests\Pengawas;

use Illuminate\Foundation\Http\FormRequest;

class KeputusanVerifikasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $wajibCatatan = $this->routeIs('pengawas.verifikasi-laporan.verifikasi')
            ? 'nullable'
            : 'required';

        return [
            'catatan' => [$wajibCatatan, 'string', 'min:5', 'max:2000'],
            'tingkat_urgensi' => ['nullable', 'string', 'in:RENDAH,SEDANG,TINGGI,KRITIS'],
        ];
    }
}