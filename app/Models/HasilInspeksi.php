<?php

namespace App\Models;

use App\Enums\KelasKeyakinan;
use App\Support\LokasiSpasial;
use Database\Factories\HasilInspeksiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'tugas_inspeksi_id',
    'nomor_versi',
    'diinspeksi_oleh',
    'diinspeksi_pada',
    'temuan',
    'interpretasi',
    'kelas_keyakinan',
    'rekomendasi',
    'status_hasil',
])]
class HasilInspeksi extends Model
{
    /** @use HasFactory<HasilInspeksiFactory> */
    use HasFactory;

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = null;

    public const STATUS_DRAFT = 'DRAFT';

    protected $table = 'hasil_inspeksi';

    protected $primaryKey = 'hasil_id';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status_hasil' => self::STATUS_DRAFT,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nomor_versi' => 'integer',
            'diinspeksi_pada' => 'datetime',
            'kelas_keyakinan' => KelasKeyakinan::class,
            'dibuat_pada' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'hasil_id';
    }

    /**
     * @return BelongsTo<TugasInspeksi, $this>
     */
    public function tugasInspeksi(): BelongsTo
    {
        return $this->belongsTo(TugasInspeksi::class, 'tugas_inspeksi_id', 'tugas_inspeksi_id');
    }

    /**
     * @return BelongsTo<Pengguna, $this>
     */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diinspeksi_oleh', 'pengguna_id');
    }

    /**
     * Foto dokumentasi hasil inspeksi, urut sesuai urutan_tampilan.
     *
     * @return BelongsToMany<BerkasMedia, $this>
     */
    public function berkasMedia(): BelongsToMany
    {
        return $this->belongsToMany(BerkasMedia::class, 'foto_hasil_inspeksi', 'hasil_id', 'berkas_media_id')
            ->withPivot('urutan_tampilan')
            ->orderByPivot('urutan_tampilan');
    }

    /**
     * @return array{latitude: float|null, longitude: float|null}
     */
    public function koordinat(): array
    {
        return LokasiSpasial::koordinatDariTabel(
            $this->table,
            $this->primaryKey,
            (int) $this->hasil_id,
            $this->getAttribute('lokasi'),
        );
    }
}
