<?php

namespace App\Models;

use Database\Factories\TugasInspeksiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'laporan_id',
    'ditugaskan_kepada',
    'ditugaskan_oleh',
    'prioritas',
    'tenggat_waktu',
    'instruksi',
    'jenis_tindak_lanjut',
    'status_tugas',
    'ditugaskan_pada',
    'diselesaikan_pada',
])]
class TugasInspeksi extends Model
{
    /** @use HasFactory<TugasInspeksiFactory> */
    use HasFactory;

    public const CREATED_AT = 'ditugaskan_pada';

    public const UPDATED_AT = null;

    public const STATUS_ASSIGNED = 'ASSIGNED';

    public const STATUS_IN_PROGRESS = 'IN_PROGRESS';

    protected $table = 'tugas_inspeksi';

    protected $primaryKey = 'tugas_inspeksi_id';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status_tugas' => self::STATUS_ASSIGNED,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tenggat_waktu' => 'datetime',
            'ditugaskan_pada' => 'datetime',
            'diselesaikan_pada' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'tugas_inspeksi_id';
    }

    /**
     * @return BelongsTo<Laporan, $this>
     */
    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class, 'laporan_id', 'laporan_id');
    }

    /**
     * @return BelongsTo<Pengguna, $this>
     */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'ditugaskan_kepada', 'pengguna_id');
    }

    /**
     * @return BelongsTo<Pengguna, $this>
     */
    public function pemberiTugas(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'ditugaskan_oleh', 'pengguna_id');
    }

    /**
     * Riwayat versi hasil inspeksi dari versi terbaru ke terlama.
     *
     * @return HasMany<HasilInspeksi, $this>
     */
    public function hasilInspeksi(): HasMany
    {
        return $this->hasMany(HasilInspeksi::class, 'tugas_inspeksi_id', 'tugas_inspeksi_id')
            ->orderByDesc('nomor_versi')
            ->orderByDesc('hasil_id');
    }

    /**
     * @return HasOne<HasilInspeksi, $this>
     */
    public function hasilTerbaru(): HasOne
    {
        return $this->hasOne(HasilInspeksi::class, 'tugas_inspeksi_id', 'tugas_inspeksi_id')
            ->ofMany('nomor_versi', 'max');
    }
}
