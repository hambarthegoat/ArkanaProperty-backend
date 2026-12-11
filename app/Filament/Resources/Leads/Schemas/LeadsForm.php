<?php

namespace App\Filament\Resources\Leads\Schemas;

use App\Enums\LeadPriority;
use App\Enums\LeadProgress;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Akun;
use App\Models\TipeRumah;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LeadsForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Calon Pembeli')
                    ->columns(2)
                    ->schema([
                        TextInput::make('nama_calon')
                            ->label('Nama')
                            ->required(),
                        TextInput::make('no_telp')
                            ->label('No. WhatsApp')
                            ->tel()
                            ->required(),
                        Select::make('id_perumahan')
                            ->label('Perumahan')
                            ->relationship('perumahan', 'nama_perumahan')
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Mengikuti tipe rumah yang dipilih.')
                            ->visibleOn('edit'),
                        Select::make('id_tipe')
                            ->label('Perumahan / Tipe Diminati')
                            ->options(fn () => TipeRumah::with('perumahan')->get()
                                ->mapWithKeys(fn (TipeRumah $tipe) => [$tipe->id => $tipe->perumahan->nama_perumahan.' — '.$tipe->nama_tipe]))
                            ->searchable()
                            ->required(fn (string $operation) => $operation === 'create'),
                        Select::make('sumber')
                            ->label('Sumber')
                            ->options(LeadSource::class)
                            ->disabled()
                            ->dehydrated(false)
                            ->visibleOn('edit'),
                        Textarea::make('pesan')
                            ->disabledOn('edit')
                            ->columnSpanFull(),
                    ]),
                Section::make('Penanganan')
                    ->columns(2)
                    ->schema([
                        Select::make('status_keseriusan')
                            ->label('Status Validasi')
                            ->options(LeadStatus::class)
                            ->disabled()
                            ->visibleOn('edit')
                            ->helperText('Gunakan aksi Validasi / Tolak untuk mengubah status.'),
                        Select::make('id_marketing')
                            ->label('Marketing')
                            ->options(fn () => Akun::where('role', 'marketing')->orderBy('nama')->get()
                                ->mapWithKeys(fn (Akun $akun) => [$akun->id => $akun->nama ?? $akun->username]))
                            ->helperText(fn (string $operation) => $operation === 'create' ? 'Opsional: langsung tugaskan ke marketing.' : null)
                            ->disabled(fn (string $operation, $record) => $operation !== 'create' && $record?->status_keseriusan !== LeadStatus::Validated),
                        Select::make('status_progres')
                            ->label('Status Progres')
                            ->options(LeadProgress::class)
                            ->disabled()
                            ->visibleOn('edit')
                            ->helperText('Diperbarui oleh marketing (progres / closing / batal).'),
                        Textarea::make('keterangan_status')
                            ->label('Keterangan Status')
                            ->disabled()
                            ->visibleOn('edit'),
                        Select::make('prioritas')
                            ->options(LeadPriority::class)
                            ->visibleOn('edit'),
                        Textarea::make('catatan')
                            ->visibleOn('edit')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
