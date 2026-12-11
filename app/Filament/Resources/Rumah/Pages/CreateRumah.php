<?php

namespace App\Filament\Resources\Rumah\Pages;

use App\Filament\Resources\Rumah\RumahResource;
use App\Models\TipeRumah;
use App\Services\RumahService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateRumah extends CreateRecord
{
    protected static string $resource = RumahResource::class;

    /**
     * Resolves (or creates) the block and kavling, then adds the houses;
     * the first new house is returned as the created record.
     */
    protected function handleRecordCreation(array $data): Model
    {
        $houses = app(RumahService::class)->tambah(
            TipeRumah::findOrFail($data['id_tipe']),
            $data['blok'] ?? null,
            $data['nomor_kavling'],
            $data['status'],
            (int) ($data['jumlah_rumah'] ?? 1),
        );

        if (filled($data['id_leads'] ?? null)) {
            $houses->first()->update(['id_leads' => $data['id_leads']]);
        }

        return $houses->first();
    }
}
