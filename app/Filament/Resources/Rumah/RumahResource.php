<?php

namespace App\Filament\Resources\Rumah;

use App\Filament\Resources\Rumah\Pages\CreateRumah;
use App\Filament\Resources\Rumah\Pages\EditRumah;
use App\Filament\Resources\Rumah\Pages\ListRumah;
use App\Filament\Resources\Rumah\Schemas\RumahForm;
use App\Filament\Resources\Rumah\Tables\RumahTable;
use App\Models\Rumah;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class RumahResource extends Resource
{
    protected static ?string $model = Rumah::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|UnitEnum|null $navigationGroup = 'Properti';

    protected static ?string $navigationLabel = 'Kavling & Rumah';

    protected static ?string $modelLabel = 'rumah';

    protected static ?string $pluralModelLabel = 'rumah';

    protected static ?string $slug = 'rumah';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'kode_rumah';

    public static function form(Schema $schema): Schema
    {
        return RumahForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RumahTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRumah::route('/'),
            'create' => CreateRumah::route('/create'),
            'edit' => EditRumah::route('/{record}/edit'),
        ];
    }
}
