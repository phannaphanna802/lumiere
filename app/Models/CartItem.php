<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = ['product_id', 'product_variant_id', 'quantity'];

    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /** Current unit price read from the database - never from the browser. */
    public function unitPrice(): string
    {
        return $this->variant ? $this->variant->effective_price : $this->product->effective_price;
    }

    public function lineTotalCents(): int
    {
        return Money::toCents($this->unitPrice()) * $this->quantity;
    }

    public function availableStock(): int
    {
        return (int) ($this->variant ? $this->variant->stock : $this->product->stock);
    }

    public function isPurchasable(): bool
    {
        return $this->product
            && $this->product->status->value === 'active'
            && (! $this->product_variant_id || ($this->variant && $this->variant->is_active));
    }
}
