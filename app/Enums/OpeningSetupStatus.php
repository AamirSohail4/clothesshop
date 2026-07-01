<?php

namespace App\Enums;

enum OpeningSetupStatus: string
{
    case Draft = 'draft';
    case Completed = 'completed';

    public function labelKey(): string
    {
        return 'opening_setup.status_'.$this->value;
    }
}
