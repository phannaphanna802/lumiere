<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case ReturnRequested = 'return_requested';
    case Returned = 'returned';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::ReturnRequested => 'Return requested',
            default => ucfirst($this->value),
        };
    }

    /** Tailwind colour token used by the <x-badge> component. */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Confirmed, self::Processing => 'blue',
            self::Shipped => 'violet',
            self::Delivered => 'green',
            self::Cancelled => 'red',
            self::ReturnRequested => 'orange',
            self::Returned, self::Refunded => 'slate',
        };
    }

    /**
     * The order state machine: which statuses may follow the current one.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Processing, self::Cancelled],
            self::Processing => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered],
            self::Delivered => [self::ReturnRequested, self::Returned],
            self::ReturnRequested => [self::Returned, self::Delivered],
            self::Cancelled, self::Returned => [self::Refunded],
            self::Refunded => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    /** Statuses that count as realised revenue in reports. */
    public static function revenueStatuses(): array
    {
        return [self::Confirmed->value, self::Processing->value, self::Shipped->value, self::Delivered->value];
    }

    /** Statuses in which the stock of the order is still reserved / sold. */
    public function holdsStock(): bool
    {
        return ! in_array($this, [self::Cancelled, self::Returned, self::Refunded], true);
    }

    /** Column that stores when this status was reached (if any). */
    public function timestampColumn(): ?string
    {
        return match ($this) {
            self::Confirmed => 'confirmed_at',
            self::Processing => 'processing_at',
            self::Shipped => 'shipped_at',
            self::Delivered => 'delivered_at',
            self::Cancelled => 'cancelled_at',
            self::Returned => 'returned_at',
            self::Refunded => 'refunded_at',
            default => null,
        };
    }
}
