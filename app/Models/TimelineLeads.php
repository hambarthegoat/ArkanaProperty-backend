<?php

namespace App\Models;

use App\Enums\TimelineStep;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One timeline step of a lead as set by its marketing.
 */
class TimelineLeads extends Model
{
    protected $table = 'tb_timeline_leads';

    protected $fillable = [
        'id_leads',
        'id_marketing',
        'tahap',
        'selesai',
        'tanggal',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tahap' => TimelineStep::class,
            'selesai' => 'boolean',
            'tanggal' => 'date',
        ];
    }

    public function leads(): BelongsTo
    {
        return $this->belongsTo(Leads::class, 'id_leads');
    }

    public function marketing(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_marketing');
    }
}
