<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SimpanTitikPanasRequest extends FormRequest
{
    use AturanTitikPanas;

    public function authorize(): bool
    {
        $pengguna = $this->user();

        return $pengguna !== null && $pengguna->isAktif() && $pengguna->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->aturanDasar();
    }
}
