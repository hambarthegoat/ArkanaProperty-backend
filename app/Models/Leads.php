<?php

namespace App\Models;

use App\Enums\LeadPriority;
use App\Enums\LeadProgress;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Leads extends Model
{
    use HasFactory;

    protected $table = 'tb_leads';

    protected $fillable = [
        'id_perumahan',
        'id_tipe',
        'id_marketing',
        'id_akun_leads',
        'nama_calon',
        'no_telp',
        'pesan',
        'sumber',
        'status_keseriusan',
        'status_progres',
        'keterangan_status',
        'tanggal_status',
        'prioritas',
        'catatan',
        'file_bukti_transfer',
    ];

    protected $attributes = [
        'status_keseriusan' => 'pending',
        'status_progres' => 'progres',
        'sumber' => 'website',
    ];

    protected function casts(): array
    {
        return [
            'status_keseriusan' => LeadStatus::class,
            'status_progres' => LeadProgress::class,
            'sumber' => LeadSource::class,
            'tanggal_status' => 'datetime',
            'prioritas' => LeadPriority::class,
        ];
    }

    public function perumahan(): BelongsTo
    {
        return $this->belongsTo(Perumahan::class, 'id_perumahan');
    }

    public function tipeRumah(): BelongsTo
    {
        return $this->belongsTo(TipeRumah::class, 'id_tipe');
    }

    public function marketing(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_marketing');
    }

    public function akunLeads(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_akun_leads');
    }

    public function rumah(): HasOne
    {
        return $this->hasOne(Rumah::class, 'id_leads')->latestOfMany();
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ReportMarketing::class, 'id_leads');
    }

    public function timeline(): HasMany
    {
        return $this->hasMany(TimelineLeads::class, 'id_leads');
    }

    /**
     * All houses held by this lead (booking or sold), not only the latest.
     */
    public function rumahDimiliki(): HasMany
    {
        return $this->hasMany(Rumah::class, 'id_leads');
    }

    public function hasBuktiTransfer(): bool
    {
        return filled($this->file_bukti_transfer);
    }
}
