<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Filament\Resources\Leads\LeadsResource;
use App\Models\TipeRumah;
use App\Support\Phone;
use Filament\Resources\Pages\CreateRecord;

/**
 * Lead typed in by the admin; the project follows from the chosen type.
 */
class CreateLeads extends CreateRecord
{
    protected static string $resource = LeadsResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [
            ...$data,
            'id_perumahan' => TipeRumah::findOrFail($data['id_tipe'])->id_perumahan,
            'no_telp' => Phone::normalize($data['no_telp']),
            'sumber' => LeadSource::Admin,
            'status_keseriusan' => LeadStatus::Pending,
        ];
    }
}
