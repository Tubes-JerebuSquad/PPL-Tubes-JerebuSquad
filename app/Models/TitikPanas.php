<?php

namespace App\Models;

use App\Support\LokasiSpasial;
use Database\Factories\TitikPanasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'sumber_id',
    'id_rekaman_eksternal',
    'terdeteksi_pada',
    'nilai_keyakinan',
    'atribut_titik_panas',
    'pertama_diimpor_pada',
    'terakhir_diimpor_pada',
])]
class TitikPanas extends Model
{
    /** @use HasFactory<TitikPanasFactory> */
    use HasFactory;

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = null;

    protected $table = 'titik_panas';

    protected $primaryKey = 'titik_panas_id';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sumber_id' => 'integer',
            'terdeteksi_pada' => 'datetime',
            'nilai_keyakinan' => 'decimal:3',
            'atribut_titik_panas' => 'array',
            'pertama_diimpor_pada' => 'datetime',
            'terakhir_diimpor_pada' => 'datetime',
            'dibuat_pada' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'titik_panas_id';
    }

    /**
     * @return BelongsTo<SumberData, $this>
     */
    public function sumber(): BelongsTo
    {
        return $this->belongsTo(SumberData::class, 'sumber_id', 'sumber_id');
    }

    /**
     * Sertakan kolom latitude dan longitude hasil ekstraksi geometri PostGIS.
     */
    public function scopeDenganKoordinat(Builder $query): void
    {
        $query->select('titik_panas.*');

        if (DB::getDriverName() === 'pgsql') {
            $query->selectRaw('ST_Y(lokasi) as latitude, ST_X(lokasi) as longitude');
        }
    }

    public function scopeCari(Builder $query, ?string $kata): void
    {
        if (blank($kata)) {
            return;
        }

        $kata = trim((string) $kata);

        $query->where(function (Builder $sub) use ($kata): void {
            $sub->whereLike('id_rekaman_eksternal', "%{$kata}%")
                ->orWhereHas('sumber', fn (Builder $sumber) => $sumber->whereLike('nama_sumber', "%{$kata}%"));

            if (DB::getDriverName() === 'pgsql') {
                $sub->orWhereRaw('CAST(atribut_titik_panas AS TEXT) ILIKE ?', ["%{$kata}%"]);
            }
        });
    }

    /**
     * @return array{latitude: float|null, longitude: float|null}
     */
    public function koordinat(): array
    {
        $lat = $this->getAttribute('latitude');
        $lng = $this->getAttribute('longitude');

        if ($lat !== null && $lng !== null) {
            return [
                'latitude' => (float) $lat,
                'longitude' => (float) $lng,
            ];
        }

        return LokasiSpasial::koordinatDariTabel(
            $this->table,
            $this->primaryKey,
            (int) $this->titik_panas_id,
            $this->getAttribute('lokasi'),
        );
    }
}
