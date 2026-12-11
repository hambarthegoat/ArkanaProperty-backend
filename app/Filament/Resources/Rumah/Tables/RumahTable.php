<?php

namespace App\Filament\Resources\Rumah\Tables;

use App\Enums\RumahStatus;
use App\Models\Blok;
use App\Models\Perumahan;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RumahTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['kavling.blok', 'tipeRumah.perumahan', 'leads']))
            ->columns([
                TextColumn::make('kode_rumah')
                    ->label('Kode Rumah')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('kavling.nomor_kavling')
                    ->label('Kavling')
                    ->searchable(),
                TextColumn::make('nomor_rumah')
                    ->label('Rumah ke-'),
                TextColumn::make('kavling.blok.nama')
                    ->label('Blok')
                    ->placeholder('-'),
                TextColumn::make('tipeRumah.perumahan.nama_perumahan')
                    ->label('Perumahan'),
                TextColumn::make('tipeRumah.nama_tipe')
                    ->label('Tipe'),
                SelectColumn::make('status')
                    ->options(RumahStatus::class)
                    ->selectablePlaceholder(false),
                TextColumn::make('leads.nama_calon')
                    ->label('Pembeli')
                    ->placeholder('-')
                    ->searchable(),
            ])
            ->defaultSort('kode_rumah')
            ->filters([
                SelectFilter::make('perumahan')
                    ->label('Perumahan')
                    ->options(fn () => Perumahan::orderBy('nama_perumahan')->pluck('nama_perumahan', 'id'))
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $id) => $q->whereHas('kavling', fn (Builder $k) => $k->where('id_perumahan', $id)),
                    )),
                SelectFilter::make('status')
                    ->options(RumahStatus::class),
                SelectFilter::make('blok')
                    ->options(fn () => Blok::with('perumahan')->orderBy('nama')->get()
                        ->mapWithKeys(fn (Blok $blok) => [$blok->id => $blok->nama.' — '.$blok->perumahan->nama_perumahan]))
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $id) => $q->whereHas('kavling', fn (Builder $k) => $k->where('id_blok', $id)),
                    )),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
