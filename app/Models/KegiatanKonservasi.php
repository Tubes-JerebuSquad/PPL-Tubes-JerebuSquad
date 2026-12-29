<?php

namespace App\Models;

use App\Enums\StatusKegiatan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'kawasan_id',
    'direncanakan_oleh',
    'nama_kegiatan',
    'tujuan',
    'jenis_kegiatan',
    'tanggal_mulai',
    'tanggal_selesai',
    'deskripsi_target',
    'penanggung_jawab',
    'deskripsi_sumber_daya',
    'kuota_peserta',
    'status_kegiatan',
])]
class KegiatanKonservasi extends Model
{
    use HasFactory;

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $table = 'kegiatan_konservasi';

    protected $primaryKey = 'kegiatan_id';

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'kuota_peserta' => 'integer',
            'status_kegiatan' => StatusKegiatan::class,
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'kegiatan_id';
    }

    public function kawasan(): BelongsTo
    {
        return $this->belongsTo(Kawasan::class, 'kawasan_id', 'kawasan_id');
    }

    public function perencana(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'direncanakan_oleh', 'pengguna_id');
    }

    public function partisipasi(): HasMany
    {
        return $this->hasMany(Partisipasi::class, 'kegiatan_id', 'kegiatan_id');
    }

    public function hasilKegiatan(): HasMany
    {
        return $this->hasMany(HasilKegiatan::class, 'kegiatan_id', 'kegiatan_id')
        ->orderByDesc('nomor_versi');
    }

    public function scopeTerbuka(Builder $query): void
    {
        $query->where('status_kegiatan', StatusKegiatan::DITERBITKAN->value)
            ->whereDate('tanggal_selesai', '>=', today());
    }

    public function dapatDiubah(): bool
    {
        return $this->status_kegiatan->dapatDiubah();
    }

    public function jumlahPeserta(): int
    {
        return $this->peserta_terdaftar_count ?? $this->partisipasi()->terdaftar()->count();
    }

    public function penuh(): bool
    {
        return $this->kuota_peserta !== null && $this->jumlahPeserta() >= $this->kuota_peserta;
    }

    public function menerimaPendaftaran(): bool
    {
        return $this->status_kegiatan === StatusKegiatan::DITERBITKAN
            && ! $this->tanggal_selesai->isBefore(today())
            && ! $this->penuh();
    }
}