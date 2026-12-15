<?php

namespace App\Http\Requests\Admin;

use App\Models\TitikPanas;
use Illuminate\Foundation\Http\FormRequest;

class UbahTitikPanasRequest extends FormRequest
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
        /** @var TitikPanas|null $titikPanas */
        $titikPanas = $this->route('titikPanas');

        return $this->aturanDasar(
            $titikPanas?->titik_panas_id,
            $titikPanas?->sumber_id,
        );
    }
}
