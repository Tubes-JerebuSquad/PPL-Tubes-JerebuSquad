<?php

namespace Tests\Unit;

use App\Enums\KelasKeyakinan;
use PHPUnit\Framework\TestCase;

class KelasKeyakinanTest extends TestCase
{
    public function test_memiliki_tepat_empat_nilai_sesuai_migration(): void
    {
        $nilai = array_map(
            fn (KelasKeyakinan $kelas): string => $kelas->value,
            KelasKeyakinan::cases(),
        );

        $this->assertSame([
            'UNCERTAIN',
            'STRONG_INDICATION',
            'CONFIRMED',
            'NOT_PROVEN',
        ], $nilai);
    }

    public function test_setiap_nilai_memiliki_label_bahasa_indonesia(): void
    {
        $this->assertSame('Belum Pasti', KelasKeyakinan::UNCERTAIN->label());
        $this->assertSame('Indikasi Kuat', KelasKeyakinan::STRONG_INDICATION->label());
        $this->assertSame('Terkonfirmasi', KelasKeyakinan::CONFIRMED->label());
        $this->assertSame('Tidak Terbukti', KelasKeyakinan::NOT_PROVEN->label());
    }

    public function test_pilihan_mengembalikan_seluruh_pasangan_nilai_dan_label(): void
    {
        $this->assertSame([
            'UNCERTAIN' => 'Belum Pasti',
            'STRONG_INDICATION' => 'Indikasi Kuat',
            'CONFIRMED' => 'Terkonfirmasi',
            'NOT_PROVEN' => 'Tidak Terbukti',
        ], KelasKeyakinan::pilihan());
    }

    public function test_dari_nilai_menormalisasi_input_dan_mengembalikan_null_jika_tidak_valid(): void
    {
        $this->assertSame(KelasKeyakinan::UNCERTAIN, KelasKeyakinan::dariNilai('uncertain'));
        $this->assertSame(KelasKeyakinan::STRONG_INDICATION, KelasKeyakinan::dariNilai(' strong_indication '));
        $this->assertSame(KelasKeyakinan::CONFIRMED, KelasKeyakinan::dariNilai('CONFIRMED'));
        $this->assertSame(KelasKeyakinan::NOT_PROVEN, KelasKeyakinan::dariNilai('not_proven'));
        $this->assertNull(KelasKeyakinan::dariNilai(null));
        $this->assertNull(KelasKeyakinan::dariNilai(''));
        $this->assertNull(KelasKeyakinan::dariNilai('TIDAK_VALID'));
    }
}
