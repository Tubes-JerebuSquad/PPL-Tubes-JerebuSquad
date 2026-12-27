<?php

namespace App\Policies;

use App\Enums\StatusHasilInspeksi;
use App\Models\BerkasMedia;
use App\Models\HasilInspeksi;
use App\Models\Pengguna;
use App\Models\TugasInspeksi;
use App\Policies\Concerns\OtorisasiInspeksi;

class HasilInspeksiPolicy
{
    use OtorisasiInspeksi;

    /**
     * Petugas Lapangan aktif yang ditugaskan boleh melihat seluruh versi hasil
     * pada tugasnya, termasuk yang sudah SUBMITTED. Pengawas aktif hanya baca.
     */
    public function view(Pengguna $pengguna, HasilInspeksi $hasil): bool
    {
        $tugas = $hasil->tugasInspeksi;

        if ($tugas === null) {
            return false;
        }

        return $this->petugasLapanganAktifDitugaskan($pengguna, $tugas)
            || $this->pengawasAktif($pengguna);
    }

    /**
     * Membuat draf hanya boleh oleh petugas yang ditugaskan dan hanya bila
     * belum ada hasil atau hasil terbaru masih DRAFT. Hasil SUBMITTED tidak
     * boleh ditimpa; pembukaan revisi menunggu mekanisme izin PBI-11.
     */
    public function create(Pengguna $pengguna, TugasInspeksi $tugas): bool
    {
        if (! $this->petugasLapanganAktifDitugaskan($pengguna, $tugas)) {
            return false;
        }

        $hasilTerbaru = $tugas->hasilTerbaru;

        if ($hasilTerbaru === null) {
            return true;
        }

        return $hasilTerbaru->statusHasilEnum() === StatusHasilInspeksi::DRAFT;
    }

    /**
     * Memperbarui draf hanya boleh oleh petugas yang ditugaskan dan hanya
     * selama status hasil masih DRAFT.
     */
    public function update(Pengguna $pengguna, HasilInspeksi $hasil): bool
    {
        return $this->bolehMengubahDraf($pengguna, $hasil);
    }

    /**
     * Melampirkan foto mengikuti aturan yang sama dengan memperbarui draf.
     */
    public function lampirkanFoto(Pengguna $pengguna, HasilInspeksi $hasil): bool
    {
        return $this->bolehMengubahDraf($pengguna, $hasil);
    }

    /**
     * Menghapus foto mengikuti aturan yang sama dengan memperbarui draf,
     * ditambah syarat berkas benar-benar terlampir pada hasil tersebut.
     */
    public function hapusFoto(Pengguna $pengguna, HasilInspeksi $hasil, BerkasMedia $berkasMedia): bool
    {
        return $this->bolehMengubahDraf($pengguna, $hasil)
            && $berkasMedia->tingkat_akses === BerkasMedia::AKSES_PRIVAT
            && $hasil->berkasMedia()
                ->whereKey($berkasMedia->getKey())
                ->exists();
    }

    /**
     * Mengirim hasil mengikuti aturan yang sama dengan memperbarui draf.
     */
    public function kirim(Pengguna $pengguna, HasilInspeksi $hasil): bool
    {
        return $this->bolehMengubahDraf($pengguna, $hasil);
    }

    /**
     * Media privat hanya boleh diakses bila pengguna berhak melihat hasil
     * terkait dan berkas benar-benar terlampir pada hasil tersebut.
     */
    public function lihatMedia(Pengguna $pengguna, HasilInspeksi $hasil, BerkasMedia $berkasMedia): bool
    {
        return $this->view($pengguna, $hasil)
            && $berkasMedia->tingkat_akses === BerkasMedia::AKSES_PRIVAT
            && $hasil->berkasMedia()
                ->whereKey($berkasMedia->getKey())
                ->exists();
    }

    /**
     * Penulisan hanya untuk petugas aktif yang ditugaskan pada tugas terkait
     * dan hanya saat hasil masih DRAFT.
     */
    private function bolehMengubahDraf(Pengguna $pengguna, HasilInspeksi $hasil): bool
    {
        if ($hasil->statusHasilEnum() !== StatusHasilInspeksi::DRAFT) {
            return false;
        }

        $tugas = $hasil->tugasInspeksi;

        return $tugas !== null
            && $this->petugasLapanganAktifDitugaskan($pengguna, $tugas);
    }
}
