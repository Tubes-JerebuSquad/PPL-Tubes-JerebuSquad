<?php

namespace Tests\Unit;

use App\Enums\StatusHasilInspeksi;
use App\Models\HasilInspeksi;
use Tests\TestCase;

class StatusHasilInspeksiTest extends TestCase
{
    public function test_memiliki_tepat_dua_nilai_status(): void
    {
        $nilai = array_map(
            fn (StatusHasilInspeksi $status): string => $status->value,
            StatusHasilInspeksi::cases(),
        );

        $this->assertSame(['DRAFT', 'SUBMITTED'], $nilai);
    }

    public function test_setiap_nilai_memiliki_label_bahasa_indonesia(): void
    {
        $this->assertSame('Draf', StatusHasilInspeksi::DRAFT->label());
        $this->assertSame('Sudah Dikirim', StatusHasilInspeksi::SUBMITTED->label());
    }

    public function test_pilihan_mengembalikan_seluruh_pasangan_nilai_dan_label(): void
    {
        $this->assertSame([
            'DRAFT' => 'Draf',
            'SUBMITTED' => 'Sudah Dikirim',
        ], StatusHasilInspeksi::pilihan());
    }

    public function test_dari_nilai_menormalisasi_input_dan_mengembalikan_null_jika_tidak_valid(): void
    {
        $this->assertSame(StatusHasilInspeksi::DRAFT, StatusHasilInspeksi::dariNilai('draft'));
        $this->assertSame(StatusHasilInspeksi::DRAFT, StatusHasilInspeksi::dariNilai(' DRAFT '));
        $this->assertSame(StatusHasilInspeksi::DRAFT, StatusHasilInspeksi::dariNilai('DRAF'));
        $this->assertSame(StatusHasilInspeksi::SUBMITTED, StatusHasilInspeksi::dariNilai('submitted'));
        $this->assertNull(StatusHasilInspeksi::dariNilai(null));
        $this->assertNull(StatusHasilInspeksi::dariNilai(''));
        $this->assertNull(StatusHasilInspeksi::dariNilai('TIDAK_VALID'));
    }

    public function test_model_hasil_inspeksi_kompatibel_dengan_default_draft(): void
    {
        $this->assertSame('DRAFT', HasilInspeksi::STATUS_DRAFT);
        $this->assertSame('SUBMITTED', HasilInspeksi::STATUS_SUBMITTED);

        $hasil = new HasilInspeksi;

        $this->assertSame('DRAFT', $hasil->status_hasil);
        $this->assertSame(StatusHasilInspeksi::DRAFT, $hasil->statusHasilEnum());
        $this->assertSame('Draf', $hasil->labelStatusHasil());
    }

    public function test_model_membaca_status_tersimpan_dan_data_lama_secara_aman(): void
    {
        $hasil = new HasilInspeksi;
        $hasil->status_hasil = 'submitted';

        $this->assertSame(StatusHasilInspeksi::SUBMITTED, $hasil->statusHasilEnum());
        $this->assertSame('Sudah Dikirim', $hasil->labelStatusHasil());

        $hasil->status_hasil = 'DRAF';

        $this->assertSame(StatusHasilInspeksi::DRAFT, $hasil->statusHasilEnum());

        $hasil->status_hasil = 'TIDAK_VALID';

        $this->assertNull($hasil->statusHasilEnum());
        $this->assertSame('Tidak Valid', $hasil->labelStatusHasil());
    }
}
