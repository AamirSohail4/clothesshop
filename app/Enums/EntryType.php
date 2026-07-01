<?php

namespace App\Enums;

enum EntryType: string
{
    case Debit = 'debit';
    case Credit = 'credit';

    public function labelKey(): string
    {
        return 'enums.entry_type.'.$this->value;
    }

    public function label(): string
    {
        return __($this->labelKey(), [], 'en');
    }

    public function bilingual(): array
    {
        return bilingual($this->labelKey());
    }
}
