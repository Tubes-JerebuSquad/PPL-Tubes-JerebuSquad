<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'kegiatan_id',
    'direkam_oleh',
    'nomor_versi',
    'tanggal_realisasi',
    'area_terealisasi',
    'kuantitas_terealisasi',
    'satuan_kuantitas',
    'jumlah_pohon',
    'tingkat_kelangsungan_hidup',
    'catatan_tindak_lanjut',
    'status_pengukuran',
])]
class HasilKegiatan extends Model
{
    public const CREATED_AT = 'dibuat_pada';

    // Tabel tidak punya kolom pembaruan: setiap pemantauan adalah versi baru.
    public const UPDATED_AT = null;

    protected $table = 'hasil_kegiatan';

    protected $primaryKey = 'hasil_kegiatan_id';

    protected function casts(): array
    {
        return [
            'nomor_versi' => 'integer',
            'tanggal_realisasi' => 'date',
            'area_terealisasi' => 'decimal:2',
            'kuantitas_terealisasi' => 'decimal:2',
            'jumlah_pohon' => 'integer',
            'tingkat_kelangsungan_hidup' => 'decimal:2',
            'dibuat_pada' => 'datetime',
        ];
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(KegiatanKonservasi::class, 'kegiatan_id', 'kegiatan_id');
    }

    public function perekam(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'direkam_oleh', 'pengguna_id');
    }
}