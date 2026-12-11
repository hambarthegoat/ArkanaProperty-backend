<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LeadSource: string implements HasColor, HasLabel
{
    case Website = 'website';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Website => 'Form Website',
            self::Admin => 'Input Admin',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Website => 'gray',
            self::Admin => 'info',
        };
    }
}
