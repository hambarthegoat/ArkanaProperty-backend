<?php

namespace App\Filament\Resources\Rumah\Schemas;

use App\Enums\RumahStatus;
use App\Models\TipeRumah;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class RumahForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('kode_rumah')
                    ->label('Kode Rumah')
                    ->disabled()
                    ->dehydrated(false)
                    ->visibleOn('edit'),
                Select::make('id_tipe')
                    ->label('Perumahan / Tipe Rumah')
                    ->options(fn () => TipeRumah::with('perumahan')->get()
                        ->mapWithKeys(fn (TipeRumah $tipe) => [$tipe->id => $tipe->perumahan->nama_perumahan.' — '.$tipe->nama_tipe]))
                    ->searchable()
                    ->required()
                    ->disabledOn('edit'),
                TextInput::make('blok')
                    ->placeholder('Blok A')
                    ->maxLength(50)
                    ->visibleOn('create'),
                TextInput::make('nomor_kavling')
                    ->label('Nomor Kavling')
                    ->placeholder('A-01')
                    ->required()
                    ->maxLength(50)
                    ->visibleOn('create'),
                TextInput::make('jumlah_rumah')
                    ->label('Jumlah Rumah')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(20)
                    ->default(1)
                    ->helperText('Setiap rumah mendapat kode unik sendiri. Mengisi kavling yang sudah ada akan menambah rumah ke kavling tersebut.')
                    ->visibleOn('create'),
                Select::make('status')
                    ->options(RumahStatus::class)
                    ->default(RumahStatus::Tersedia)
                    ->live()
                    ->required(),
                Select::make('id_leads')
                    ->label('Pembeli (Lead)')
                    ->relationship('leads', 'nama_calon')
                    ->searchable()
                    ->preload()
                    ->hidden(fn (Get $get) => in_array($get('status'), [null, RumahStatus::Tersedia, RumahStatus::Tersedia->value], true))
                    ->helperText('Kosongkan bila belum ada pembeli. Status "Tersedia" otomatis melepas pembeli.'),
            ]);
    }
}
