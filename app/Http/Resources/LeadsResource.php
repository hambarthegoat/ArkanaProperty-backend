<?php

namespace App\Http\Resources;

use App\Models\Leads;
use App\Services\LeadTimelineService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Leads */
class LeadsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'id_perumahan' => $this->id_perumahan,
            'id_tipe' => $this->id_tipe,
            'id_marketing' => $this->id_marketing,
            'id_akun_leads' => $this->id_akun_leads,
            'nama_calon' => $this->nama_calon,
            'no_telp' => $this->no_telp,
            'pesan' => $this->pesan,
            'sumber' => $this->sumber?->value,
            'sumber_label' => $this->sumber?->label(),
            'status_keseriusan' => $this->status_keseriusan?->value,
            'status_label' => $this->status_keseriusan?->label(),
            'status_progres' => $this->status_progres?->value,
            'status_progres_label' => $this->status_progres?->label(),
            'keterangan_status' => $this->keterangan_status,
            'tanggal_status' => $this->tanggal_status?->toIso8601String(),
            'prioritas' => $this->prioritas?->value,
            'prioritas_label' => $this->prioritas?->label(),
            'catatan' => $this->catatan,
            'has_bukti_transfer' => $this->hasBuktiTransfer(),
            'perumahan' => $this->whenLoaded('perumahan', fn () => $this->perumahan ? [
                'id' => $this->perumahan->id,
                'nama_perumahan' => $this->perumahan->nama_perumahan,
                'lokasi' => $this->perumahan->lokasi,
            ] : null),
            'tipe_rumah' => $this->whenLoaded('tipeRumah', fn () => $this->tipeRumah ? [
                'id' => $this->tipeRumah->id,
                'nama_tipe' => $this->tipeRumah->nama_tipe,
            ] : null),
            'marketing' => $this->whenLoaded('marketing', fn () => $this->marketing ? new AkunResource($this->marketing) : null),
            'akun_leads' => $this->whenLoaded('akunLeads', fn () => $this->akunLeads ? new AkunResource($this->akunLeads) : null),
            'rumah' => $this->whenLoaded('rumah', fn () => $this->rumah ? new RumahResource($this->rumah) : null),
            'reports' => ReportMarketingResource::collection($this->whenLoaded('reports')),
            'timeline' => $this->whenLoaded('timeline', fn () => app(LeadTimelineService::class)->steps($this->resource)),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
