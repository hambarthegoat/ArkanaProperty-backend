<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Blok extends Model
{
    protected $table = 'tb_blok';

    protected $fillable = [
        'id_perumahan',
        'nama',
    ];

    public function perumahan(): BelongsTo
    {
        return $this->belongsTo(Perumahan::class, 'id_perumahan');
    }

    public function kavling(): HasMany
    {
        return $this->hasMany(Kavling::class, 'id_blok');
    }

    public function rumah(): HasManyThrough
    {
        return $this->hasManyThrough(Rumah::class, Kavling::class, 'id_blok', 'id_kavling');
    }

    /**
     * Adds jumlah_rumah (number of houses in the block) to each row.
     */
    public function scopeWithJumlahRumah(Builder $query): Builder
    {
        return $query->withCount('rumah as jumlah_rumah');
    }
}
