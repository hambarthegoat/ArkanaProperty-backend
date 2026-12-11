<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\Actions\LeadActions;
use App\Filament\Resources\Leads\LeadsResource;
use App\Models\TipeRumah;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLeads extends EditRecord
{
    protected static string $resource = LeadsResource::class;

    /**
     * The project always follows the chosen house type.
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (filled($data['id_tipe'] ?? null)) {
            $data['id_perumahan'] = TipeRumah::findOrFail($data['id_tipe'])->id_perumahan;
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            LeadActions::assign()->after(fn () => $this->refreshFormData(['id_marketing'])),
            LeadActions::validate()->after(fn () => $this->refreshFormData(['status_keseriusan', 'id_marketing', 'prioritas'])),
            LeadActions::reject()->after(fn () => $this->refreshFormData(['status_keseriusan'])),
            LeadActions::downloadBuktiTransfer(),
            DeleteAction::make(),
        ];
    }
}
