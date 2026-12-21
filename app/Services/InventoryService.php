<?php

namespace App\Services;

use App\Enums\InventoryMovementType;
use App\Events\LowStockDetected;
use App\Exceptions\InsufficientStockException;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The ONLY place where stock changes. Every change:
 *  - is atomic (conditional UPDATE or row lock inside a transaction),
 *  - can never make the stock negative,
 *  - writes a row to inventory_movements (the stock ledger).
 */
class InventoryService
{
    /**
     * Take units out of stock.
     *
     * Uses "UPDATE ... SET stock = stock - ? WHERE id = ? AND stock >= ?".
     * The database decides atomically, so two customers buying the last
     * unit at the same time can never both succeed.
     *
     * @throws InsufficientStockException
     */
    public function remove(
        Product $product,
        ?ProductVariant $variant,
        int $quantity,
        InventoryMovementType $type = InventoryMovementType::Sale,
        ?Model $reference = null,
        ?User $actor = null,
        ?string $note = null,
    ): InventoryMovement {
        $this->assertPositive($quantity);

        return DB::transaction(function () use ($product, $variant, $quantity, $type, $reference, $actor, $note) {
            $query = $variant
                ? DB::table('product_variants')->where('id', $variant->id)
                : DB::table('products')->where('id', $product->id);

            $affected = (clone $query)->where('stock', '>=', $quantity)->decrement('stock', $quantity);

            if ($affected === 0) {
                throw InsufficientStockException::for(
                    $product->name.($variant ? " ({$variant->name})" : ''),
                    (int) $query->value('stock')
                );
            }

            $after = (int) $query->value('stock');
            $before = $after + $quantity;

            $movement = $this->record($product, $variant, $type, -$quantity, $before, $after, $reference, $actor, $note);

            if ($after <= $product->low_stock_threshold && $before > $product->low_stock_threshold) {
                DB::afterCommit(fn () => LowStockDetected::dispatch($product, $variant, $after));
            }

            $this->syncModel($product, $variant, $after);

            return $movement;
        });
    }

    /** Put units back into stock (restock, cancelled order, customer return). */
    public function add(
        Product $product,
        ?ProductVariant $variant,
        int $quantity,
        InventoryMovementType $type = InventoryMovementType::Restock,
        ?Model $reference = null,
        ?User $actor = null,
        ?string $note = null,
    ): InventoryMovement {
        $this->assertPositive($quantity);

        return DB::transaction(function () use ($product, $variant, $quantity, $type, $reference, $actor, $note) {
            $query = $variant
                ? DB::table('product_variants')->where('id', $variant->id)
                : DB::table('products')->where('id', $product->id);

            $query->increment('stock', $quantity);

            $after = (int) $query->value('stock');
            $movement = $this->record($product, $variant, $type, $quantity, $after - $quantity, $after, $reference, $actor, $note);

            $this->syncModel($product, $variant, $after);

            return $movement;
        });
    }

    /**
     * Set the stock to an absolute value (stock count / manual correction).
     * Returns null when nothing changed.
     */
    public function setStock(
        Product $product,
        ?ProductVariant $variant,
        int $newStock,
        ?User $actor = null,
        ?string $note = null,
        InventoryMovementType $type = InventoryMovementType::Adjustment,
    ): ?InventoryMovement {
        if ($newStock < 0) {
            throw new InvalidArgumentException('Stock can never be negative.');
        }

        return DB::transaction(function () use ($product, $variant, $newStock, $actor, $note, $type) {
            $query = $variant
                ? DB::table('product_variants')->where('id', $variant->id)
                : DB::table('products')->where('id', $product->id);

            // Row lock: concurrent adjustments are applied one after another.
            $before = (int) (clone $query)->lockForUpdate()->value('stock');

            if ($before === $newStock) {
                return null;
            }

            $query->update(['stock' => $newStock]);
            $movement = $this->record($product, $variant, $type, $newStock - $before, $before, $newStock, null, $actor, $note);

            if ($newStock <= $product->low_stock_threshold && $before > $product->low_stock_threshold) {
                DB::afterCommit(fn () => LowStockDetected::dispatch($product, $variant, $newStock));
            }

            $this->syncModel($product, $variant, $newStock);

            return $movement;
        });
    }

    protected function record(
        Product $product,
        ?ProductVariant $variant,
        InventoryMovementType $type,
        int $signedQuantity,
        int $before,
        int $after,
        ?Model $reference,
        ?User $actor,
        ?string $note,
    ): InventoryMovement {
        return InventoryMovement::create([
            'product_id' => $product->id,
            'product_variant_id' => $variant?->id,
            'user_id' => $actor?->id,
            'type' => $type,
            'quantity' => $signedQuantity,
            'stock_before' => $before,
            'stock_after' => $after,
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'note' => $note,
        ]);
    }

    /** Keep the in-memory models in sync with the value written by the raw query. */
    protected function syncModel(Product $product, ?ProductVariant $variant, int $stock): void
    {
        $model = $variant ?? $product;
        $model->setAttribute('stock', $stock);
        $model->syncOriginalAttribute('stock');
    }

    protected function assertPositive(int $quantity): void
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Quantity must be at least 1.');
        }
    }
}
