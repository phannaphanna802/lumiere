<?php

namespace Tests\Feature;

use App\Enums\InventoryMovementType;
use App\Events\LowStockDetected;
use App\Exceptions\InsufficientStockException;
use App\Models\InventoryMovement;
use App\Notifications\AdminAlert;
use App\Services\InventoryService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    public function test_a_sale_reduces_stock_and_writes_a_movement(): void
    {
        $customer = $this->customer();
        $product = $this->product(10);

        $order = $this->placeOrder($customer, $product, 3);

        $this->assertSame(7, $product->fresh()->stock);
        $movement = InventoryMovement::where('product_id', $product->id)->where('type', 'sale')->firstOrFail();
        $this->assertSame(-3, $movement->quantity);
        $this->assertSame(10, $movement->stock_before);
        $this->assertSame(7, $movement->stock_after);
        $this->assertTrue($movement->reference->is($order));
    }

    public function test_stock_can_never_become_negative(): void
    {
        $inventory = app(InventoryService::class);
        $product = $this->product(2);

        try {
            $inventory->remove($product, null, 3);
            $this->fail('Removing more than the available stock must throw.');
        } catch (InsufficientStockException) {
            $this->assertSame(2, $product->fresh()->stock);
            $this->assertSame(0, InventoryMovement::count());
        }

        $this->expectException(InvalidArgumentException::class);
        $inventory->setStock($product, null, -1);
    }

    public function test_the_last_unit_cannot_be_sold_twice(): void
    {
        $product = $this->product(1);
        $first = $this->customer();
        $second = $this->customer();
        $this->cartFor($first, $product, 1);
        $this->cartFor($second, $product, 1);

        $this->actingAs($first)->post('/checkout', $this->checkoutData())->assertSessionMissing('error');
        $this->actingAs($second)->post('/checkout', $this->checkoutData())->assertRedirect('/cart')->assertSessionHas('error');

        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame(1, $first->orders()->count());
        $this->assertSame(0, $second->orders()->count());
    }

    public function test_staff_can_add_remove_and_set_stock(): void
    {
        $staff = $this->staff('staff');
        $product = $this->product(10);
        $url = '/admin/inventory/adjust';

        $this->actingAs($staff)->post($url, ['product_id' => $product->id, 'mode' => 'add', 'quantity' => 15, 'note' => 'Supplier delivery'])->assertSessionHas('success');
        $this->assertSame(25, $product->fresh()->stock);

        $this->actingAs($staff)->post($url, ['product_id' => $product->id, 'mode' => 'remove', 'quantity' => 5, 'note' => 'Damaged in storage'])->assertSessionHas('success');
        $this->assertSame(20, $product->fresh()->stock);

        $this->actingAs($staff)->post($url, ['product_id' => $product->id, 'mode' => 'set', 'quantity' => 8, 'note' => 'Stock count'])->assertSessionHas('success');
        $this->assertSame(8, $product->fresh()->stock);

        $history = InventoryMovement::where('product_id', $product->id)->orderBy('id')->get();
        $this->assertSame([15, -5, -12], $history->pluck('quantity')->all());
        $this->assertSame([25, 20, 8], $history->pluck('stock_after')->all());
        $this->assertSame(['restock', 'adjustment', 'adjustment'], $history->map(fn ($m) => $m->type->value)->all());
        $this->assertTrue($history->every(fn ($m) => $m->user_id === $staff->id && filled($m->note)));

        $this->actingAs($staff)->get('/admin/inventory/history?product='.$product->id)->assertOk()->assertSee('Supplier delivery');
    }

    public function test_an_adjustment_cannot_remove_more_than_is_in_stock(): void
    {
        $staff = $this->staff('staff');
        $product = $this->product(4);

        $this->actingAs($staff)->post('/admin/inventory/adjust', ['product_id' => $product->id, 'mode' => 'remove', 'quantity' => 9, 'note' => 'Oops'])
            ->assertSessionHas('error');
        $this->actingAs($staff)->post('/admin/inventory/adjust', ['product_id' => $product->id, 'mode' => 'set', 'quantity' => -3, 'note' => 'Oops'])
            ->assertSessionHasErrors('quantity');
        $this->actingAs($staff)->post('/admin/inventory/adjust', ['product_id' => $product->id, 'mode' => 'add', 'quantity' => 5])
            ->assertSessionHasErrors('note');

        $this->assertSame(4, $product->fresh()->stock);
        $this->assertSame(0, InventoryMovement::count());
    }

    public function test_variant_stock_is_tracked_separately(): void
    {
        $staff = $this->staff('staff');
        $product = $this->product(0);
        $variant = $this->variant($product, '30 ml', '30.00', 2);

        $this->actingAs($staff)->post('/admin/inventory/adjust', ['product_id' => $product->id, 'variant_id' => $variant->id, 'mode' => 'add', 'quantity' => 6, 'note' => 'Restock'])
            ->assertSessionHas('success');

        $this->assertSame(8, $variant->fresh()->stock);
        $this->assertDatabaseHas('inventory_movements', ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 6, 'stock_after' => 8]);
    }

    public function test_crossing_the_threshold_raises_a_low_stock_alert(): void
    {
        Event::fake([LowStockDetected::class]);
        $inventory = app(InventoryService::class);
        $product = $this->product(8, attributes: ['low_stock_threshold' => 5]);

        $inventory->remove($product, null, 2, InventoryMovementType::Adjustment);
        Event::assertNotDispatched(LowStockDetected::class);

        $inventory->remove($product, null, 2, InventoryMovementType::Adjustment);
        Event::assertDispatchedTimes(LowStockDetected::class, 1);

        // Already low: no second alert for every further sale.
        $inventory->remove($product, null, 1, InventoryMovementType::Adjustment);
        Event::assertDispatchedTimes(LowStockDetected::class, 1);
    }

    public function test_low_stock_alerts_reach_the_inventory_staff(): void
    {
        Notification::fake();
        $staff = $this->staff('staff');
        $customer = $this->customer();
        $product = $this->product(6, attributes: ['low_stock_threshold' => 5]);

        $this->placeOrder($customer, $product, 2);

        Notification::assertSentTo($staff, AdminAlert::class);
        Notification::assertNotSentTo($customer, AdminAlert::class);
    }

    public function test_the_inventory_page_lists_low_stock_products(): void
    {
        $staff = $this->staff('staff');
        $this->product(2, attributes: ['name' => 'Almost Gone Serum', 'low_stock_threshold' => 5]);
        $this->product(50, attributes: ['name' => 'Plenty Cream', 'low_stock_threshold' => 5]);

        $this->actingAs($staff)->get('/admin/inventory?filter=low')->assertOk()->assertSee('Almost Gone Serum')->assertDontSee('Plenty Cream');
    }
}
