<?php

namespace App\Enums;

enum AccountType: string
{
    case Asset = 'asset';
    case Liability = 'liability';
    case Income = 'income';
    case Expense = 'expense';

    public function labelKey(): string
    {
        return 'enums.account_type.'.$this->value;
    }

    public function label(): string
    {
        return __($this->labelKey(), [], 'en');
    }

    public function bilingual(): array
    {
        return bilingual($this->labelKey());
    }

    public function normalBalanceIsDebit(): bool
    {
        return in_array($this, [self::Asset, self::Expense], true);
    }
}
