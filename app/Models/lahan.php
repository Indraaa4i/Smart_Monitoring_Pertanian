<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lahan extends Model
{
    use SoftDeletes;

    protected $table = 'lahan';

    protected $fillable = [
        'petani_id', 'nama_lahan', 'luas_lahan', 'lokasi', 'kode_wilayah',
        'tanggal_tanam', 'fase_awal_selesai_pada',
    ];

    protected function casts(): array
    {
        return [
            'luas_lahan' => 'float',
            'tanggal_tanam' => 'date',
            'fase_awal_selesai_pada' => 'date',
        ];
    }

    protected static function booted(): void
    {
        // Petani yang login hanya melihat lahan miliknya sendiri. Berlaku untuk semua
        // query Lahan di halaman web. Endpoint sensor (tanpa login) dan seeder tidak terpengaruh.
        static::addGlobalScope('milik_petani', function (Builder $query) {
            if (auth()->check()) {
                $query->where($query->getModel()->getTable().'.petani_id', auth()->id());
            }
        });

        // Tanggal tanam diganti = siklus baru, jadi konfirmasi "fase selesai" ikut direset.
        static::saving(function (Lahan $lahan) {
            if ($lahan->isDirty('tanggal_tanam') && ! $lahan->isDirty('fase_awal_selesai_pada')) {
                $lahan->fase_awal_selesai_pada = null;
            }
        });
    }

    public function petani(): BelongsTo
    {
        return $this->belongsTo(Petani::class, 'petani_id');
    }

    public function sensor(): HasMany
    {
        return $this->hasMany(Sensor::class, 'lahan_id');
    }

    public function dataSensor(): HasMany
    {
        return $this->hasMany(DataSensor::class, 'lahan_id');
    }

    public function rekomendasi(): HasMany
    {
        return $this->hasMany(Rekomendasi::class, 'lahan_id');
    }
}