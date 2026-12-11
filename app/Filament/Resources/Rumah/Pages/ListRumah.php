<?php

namespace App\Filament\Resources\Rumah\Pages;

use App\Filament\Resources\Rumah\RumahResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRumah extends ListRecords
{
    protected static string $resource = RumahResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
