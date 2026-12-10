<?php

namespace App\Policies;

use App\Models\Pengguna;
use App\Models\TugasInspeksi;
use App\Policies\Concerns\OtorisasiInspeksi;

class TugasInspeksiPolicy
{
    use OtorisasiInspeksi;

    /**
     * Petugas Lapangan aktif yang ditugaskan boleh melihat tugasnya sendiri.
     * Pengawas aktif hanya memperoleh akses baca.
     */
    public function view(Pengguna $pengguna, TugasInspeksi $tugas): bool
    {
        return $this->petugasLapanganAktifDitugaskan($pengguna, $tugas)
            || $this->pengawasAktif($pengguna);
    }
}
