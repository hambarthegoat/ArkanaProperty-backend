<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A plot of land in a project, optionally inside a block. One kavling can
 * hold one or more houses (tb_rumah).
 */
class Kavling extends Model
{
    use HasFactory;

    protected $table = 'tb_kavling';

    protected $fillable = [
        'id_perumahan',
        'id_blok',
        'nomor_kavling',
    ];

    public function perumahan(): BelongsTo
    {
        return $this->belongsTo(Perumahan::class, 'id_perumahan');
    }

    public function blok(): BelongsTo
    {
        return $this->belongsTo(Blok::class, 'id_blok');
    }

    public function rumah(): HasMany
    {
        return $this->hasMany(Rumah::class, 'id_kavling');
    }
}
