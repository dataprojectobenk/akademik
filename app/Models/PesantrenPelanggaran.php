<?php

namespace App\Models;

use App\Enums\Pesantren\StatusPelanggaran;
use App\Enums\Pesantren\TingkatPelanggaran;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'semester_id',
    'santri_id',
    'kategori_id',
    'tanggal',
    'tingkat',
    'poin',
    'uraian',
    'tindakan_pembinaan',
    'status',
    'catatan_penyelesaian',
    'dicatat_oleh',
    'diselesaikan_oleh',
    'selesai_at',
])]
class PesantrenPelanggaran extends Model
{
    protected $table = 'pesantren_pelanggarans';

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'tingkat' => TingkatPelanggaran::class,
            'poin' => 'integer',
            'status' => StatusPelanggaran::class,
            'selesai_at' => 'datetime',
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class);
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(PesantrenPelanggaranKategori::class, 'kategori_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public function penyelesai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diselesaikan_oleh');
    }
}
