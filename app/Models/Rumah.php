<?php

namespace App\Models;

use App\Enums\RumahStatus;
use App\Support\KodeRumah;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One house (unit) built on a kavling. Every house has its own unique code,
 * a status and, once booked or sold, a buyer (lead).
 */
class Rumah extends Model
{
    use HasFactory;

    protected $table = 'tb_rumah';

    protected $fillable = [
        'id_kavling',
        'id_tipe',
        'id_leads',
        'kode_rumah',
        'nomor_rumah',
        'status',
    ];

    protected static function booted(): void
    {
        // An available house has no buyer, whichever client changes the status.
        static::saving(function (Rumah $rumah) {
            if ($rumah->status === RumahStatus::Tersedia) {
                $rumah->id_leads = null;
            }
        });

        // Number and code are given once and never change afterwards.
        static::creating(function (Rumah $rumah) {
            $kavling = $rumah->kavling()->with('perumahan')->first();

            if (! $rumah->nomor_rumah) {
                $rumah->nomor_rumah = (int) static::where('id_kavling', $rumah->id_kavling)->max('nomor_rumah') + 1;
            }

            if (blank($rumah->kode_rumah)) {
                $rumah->kode_rumah = KodeRumah::generate(
                    $kavling->perumahan->nama_perumahan,
                    $kavling->id_perumahan,
                    $kavling->nomor_kavling,
                    $kavling->id,
                    $rumah->nomor_rumah,
                );
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => RumahStatus::class,
            'nomor_rumah' => 'integer',
        ];
    }

    public function getLabelAttribute(): string
    {
        return $this->kode_rumah;
    }

    public function kavling(): BelongsTo
    {
        return $this->belongsTo(Kavling::class, 'id_kavling');
    }

    public function tipeRumah(): BelongsTo
    {
        return $this->belongsTo(TipeRumah::class, 'id_tipe');
    }

    public function leads(): BelongsTo
    {
        return $this->belongsTo(Leads::class, 'id_leads');
    }
}
