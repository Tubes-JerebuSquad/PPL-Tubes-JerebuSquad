<?php

namespace App\Policies\Concerns;

use App\Models\Pengguna;
use App\Models\TugasInspeksi;

/**
 * Aturan dasar otorisasi modul hasil inspeksi.
 *
 * Dipakai bersama oleh TugasInspeksiPolicy dan HasilInspeksiPolicy agar
 * definisi "petugas yang berwenang" hanya ada di satu tempat.
 */
trait OtorisasiInspeksi
{
    /**
     * Hanya Petugas Lapangan aktif yang ditugaskan pada tugas terkait.
     */
    protected function petugasLapanganAktifDitugaskan(Pengguna $pengguna, TugasInspeksi $tugas): bool
    {
        return $pengguna->isAktif()
            && $pengguna->isPetugasLapangan()
            && (int) $tugas->ditugaskan_kepada === (int) $pengguna->pengguna_id;
    }

    /**
     * Pengawas aktif memperoleh akses baca. Cakupan tugas yang boleh dilihat
     * masih menunggu kontrak penugasan dari PBI-11.
     */
    protected function pengawasAktif(Pengguna $pengguna): bool
    {
        return $pengguna->isAktif() && $pengguna->isPengawas();
    }
}
