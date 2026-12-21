<?php

namespace App\Enums;

enum CouponType: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';

    public function label(): string
    {
        return $this === self::Percent ? 'Percentage' : 'Fixed amount';
    }
}
