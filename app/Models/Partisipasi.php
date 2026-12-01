<?php

namespace App\Models;

use App\Enums\StatusPendaftaran;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'kegiatan_id',
    'pengguna_id',
    'status_pendaftaran',
])]
class Partisipasi extends Model
{
    use HasFactory;

    public const CREATED_AT = 'terdaftar_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $table = 'partisipasi';

    protected $primaryKey = 'partisipasi_id';

    protected function casts(): array
    {
        return [
            'status_pendaftaran' => StatusPendaftaran::class,
            'terdaftar_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(KegiatanKonservasi::class, 'kegiatan_id', 'kegiatan_id');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id', 'pengguna_id');
    }

    public function scopeTerdaftar(Builder $query): void
    {
        $query->where('status_pendaftaran', StatusPendaftaran::TERDAFTAR->value);
    }
}