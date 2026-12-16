<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhManual extends Model
{
    protected $table = 'ph_manual';

    protected $fillable = ['lahan_id', 'sisi', 'ph', 'waktu_ukur', 'catatan'];

    protected function casts(): array
    {
        return ['ph' => 'float', 'waktu_ukur' => 'datetime'];
    }

    public function lahan(): BelongsTo
    {
        return $this->belongsTo(Lahan::class, 'lahan_id');
    }
}