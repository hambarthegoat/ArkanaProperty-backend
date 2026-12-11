<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Sales outcome of a lead, kept by its marketing. Every lead starts as
 * "progres"; it becomes "closing" when the purchase goes through or "batal"
 * when the buyer backs out (even after booking or paying the DP).
 */
enum LeadProgress: string implements HasColor, HasLabel
{
    case Progres = 'progres';
    case Closing = 'closing';
    case Batal = 'batal';

    public function label(): string
    {
        return match ($this) {
            self::Progres => 'Progres',
            self::Closing => 'Closing',
            self::Batal => 'Batal',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Progres => 'info',
            self::Closing => 'success',
            self::Batal => 'danger',
        };
    }
}
