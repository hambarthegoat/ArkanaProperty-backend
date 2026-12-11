<?php

namespace App\Http\Resources;

use App\Models\Rumah;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Rumah */
class RumahResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode_rumah' => $this->kode_rumah,
            'id_kavling' => $this->id_kavling,
            'id_tipe' => $this->id_tipe,
            'blok' => $this->whenLoaded('kavling', fn () => $this->kavling->blok?->nama),
            'nomor_kavling' => $this->whenLoaded('kavling', fn () => $this->kavling->nomor_kavling),
            'nomor_rumah' => $this->nomor_rumah,
            'label' => $this->label,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'id_leads' => $this->when($this->relationLoaded('leads'), $this->id_leads),
            'leads' => $this->whenLoaded('leads', fn () => $this->leads ? [
                'id' => $this->leads->id,
                'nama_calon' => $this->leads->nama_calon,
            ] : null),
            'tipe_rumah' => new TipeRumahResource($this->whenLoaded('tipeRumah')),
        ];
    }
}
