<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    // Orders are only written by CheckoutService / OrderService with
    // server-computed values, so we guard just the primary key.
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'shipping_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'processing_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'returned_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    /** Customers see /account/orders/LM-XXXX instead of a guessable numeric id. */
    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class)->withTrashed();
    }

    public function scopeRevenue(Builder $query): Builder
    {
        return $query->whereIn('status', OrderStatus::revenueStatuses());
    }

    public function getShippingAddressAttribute(): string
    {
        return collect([
            $this->shipping_line1, $this->shipping_line2, $this->shipping_city,
            $this->shipping_state, $this->shipping_postal_code, $this->shipping_country,
        ])->filter()->implode(', ');
    }

    public function getItemsCountAttribute(): int
    {
        return (int) $this->items->sum('quantity');
    }

    public function canBeCancelledByCustomer(): bool
    {
        return $this->status === OrderStatus::Pending;
    }

    public function canRequestReturn(): bool
    {
        $window = (int) setting('return_window_days', 14);

        return $this->status === OrderStatus::Delivered
            && $this->delivered_at !== null
            && $this->delivered_at->copy()->addDays($window)->isFuture();
    }

    public function awaitsBankTransferProof(): bool
    {
        return $this->payment_method === PaymentMethod::BankTransfer
            && in_array($this->payment_status, [PaymentStatus::Unpaid, PaymentStatus::Failed], true)
            && $this->status->holdsStock();
    }
}
