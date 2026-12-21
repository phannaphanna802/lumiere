<?php

namespace App\Enums;

enum InventoryMovementType: string
{
    case Initial = 'initial';
    case Restock = 'restock';
    case Sale = 'sale';
    case Adjustment = 'adjustment';
    case Cancellation = 'cancellation';
    case Return = 'return';

    public function label(): string
    {
        return match ($this) {
            self::Initial => 'Initial stock',
            self::Restock => 'Restock',
            self::Sale => 'Sale',
            self::Adjustment => 'Manual adjustment',
            self::Cancellation => 'Order cancelled',
            self::Return => 'Customer return',
        };
    }
}
