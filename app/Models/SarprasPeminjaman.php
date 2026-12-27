<?php

namespace App\Models;

use App\Enums\Pesantren\JenisPeminjamanSarpras;
use App\Enums\Pesantren\StatusPeminjamanSarpras;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'kode_peminjaman',
    'semester_id',
    'lokasi_id',
    'inventaris_id',
    'pemohon_id',
    'jenis',
    'nama_kebutuhan',
    'jumlah',
    'keperluan',
    'tanggal_pakai',
    'tanggal_kembali_rencana',
    'tanggal_kembali_aktual',
    'status',
    'disetujui_oleh',
    'catatan_petugas',
])]
class SarprasPeminjaman extends Model
{
    protected $table = 'sarpras_peminjamans';

    protected function casts(): array
    {
        return [
            'jenis' => JenisPeminjamanSarpras::class,
            'jumlah' => 'integer',
            'tanggal_pakai' => 'date:Y-m-d',
            'tanggal_kembali_rencana' => 'date:Y-m-d',
            'tanggal_kembali_aktual' => 'date:Y-m-d',
            'status' => StatusPeminjamanSarpras::class,
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(SarprasLokasi::class, 'lokasi_id');
    }

    public function inventaris(): BelongsTo
    {
        return $this->belongsTo(SarprasInventaris::class, 'inventaris_id');
    }

    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pemohon_id');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }
}
