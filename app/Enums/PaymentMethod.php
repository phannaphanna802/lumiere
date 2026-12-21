<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case CashOnDelivery = 'cod';
    case BankTransfer = 'bank_transfer';

    public function label(): string
    {
        return match ($this) {
            self::CashOnDelivery => 'Cash on Delivery',
            self::BankTransfer => 'Bank Transfer',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::CashOnDelivery => 'Pay in cash when your order arrives.',
            self::BankTransfer => 'Transfer to our bank account, then upload your payment slip. We verify it manually.',
        };
    }

    /** Settings key that enables / disables this method. */
    public function settingKey(): string
    {
        return 'payment_'.$this->value.'_enabled';
    }
}
