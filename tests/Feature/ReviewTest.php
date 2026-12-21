<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\OrderService;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    protected function review(Product $product, ?User $user = null, int $rating = 5, ReviewStatus $status = ReviewStatus::Pending, string $body = 'A lovely product, I use it every day.'): Review
    {
        $review = new Review(['rating' => $rating, 'title' => 'My review', 'body' => $body]);
        $review->product_id = $product->id;
        $review->user_id = ($user ?? $this->customer())->id;
        $review->status = $status;
        $review->save();

        return $review;
    }

    public function test_a_customer_can_submit_a_review_which_waits_for_moderation(): void
    {
        $customer = $this->customer();
        $product = $this->product();

        $this->actingAs($customer)->post("/products/{$product->slug}/reviews", [
            'rating' => 4, 'title' => 'Silky', 'body' => 'Absorbs quickly and smells wonderful.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $review = Review::firstOrFail();
        $this->assertSame(ReviewStatus::Pending, $review->status);
        $this->assertFalse($review->is_verified_purchase);
        $this->assertSame(0, $product->fresh()->rating_count);

        // Not visible to other visitors until it is approved.
        auth()->logout();
        $this->get("/products/{$product->slug}")->assertOk()->assertDontSee('Absorbs quickly and smells wonderful.');
    }

    public function test_review_input_is_validated_and_guests_cannot_review(): void
    {
        $product = $this->product();

        $this->post("/products/{$product->slug}/reviews", ['rating' => 5, 'body' => 'Absorbs quickly and smells wonderful.'])->assertRedirect('/login');

        $this->actingAs($this->customer())->post("/products/{$product->slug}/reviews", ['rating' => 9, 'body' => 'short'])
            ->assertSessionHasErrors(['rating', 'body']);

        $this->assertSame(0, Review::count());
    }

    public function test_a_buyer_gets_the_verified_purchase_flag(): void
    {
        $admin = $this->staff('admin');
        $customer = $this->customer();
        $product = $this->product(10);
        $order = $this->placeOrder($customer, $product);
        foreach ([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered] as $status) {
            app(OrderService::class)->transition($order, $status, $admin);
        }

        $this->actingAs($customer)->post("/products/{$product->slug}/reviews", ['rating' => 5, 'body' => 'Bought it, love it, will buy again.']);

        $this->assertTrue(Review::firstOrFail()->is_verified_purchase);
    }

    public function test_a_customer_has_one_review_per_product_and_edits_go_back_to_moderation(): void
    {
        $customer = $this->customer();
        $product = $this->product();
        $review = $this->review($product, $customer, 5, ReviewStatus::Approved);

        $this->actingAs($customer)->post("/products/{$product->slug}/reviews", ['rating' => 2, 'body' => 'Changed my mind after a month of use.']);

        $this->assertSame(1, Review::count());
        $review->refresh();
        $this->assertSame(2, $review->rating);
        $this->assertSame(ReviewStatus::Pending, $review->status);
    }

    public function test_review_text_is_escaped_on_the_product_page(): void
    {
        $product = $this->product();
        $this->review($product, null, 5, ReviewStatus::Approved, '<script>alert("xss")</script> Great serum overall.');

        $this->get("/products/{$product->slug}")->assertOk()
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }

    public function test_staff_can_approve_a_review_and_the_rating_is_recalculated(): void
    {
        $staff = $this->staff('staff');
        $product = $this->product();
        $first = $this->review($product, null, 5);
        $second = $this->review($product, null, 2);

        $this->actingAs($staff)->get('/admin/reviews')->assertOk()->assertSee('A lovely product');

        $this->actingAs($staff)->patch("/admin/reviews/{$first->id}", ['status' => 'approved'])->assertSessionHas('success');
        $this->assertSame(ReviewStatus::Approved, $first->fresh()->status);
        $this->assertSame(1, $product->fresh()->rating_count);
        $this->assertEquals(5.0, (float) $product->fresh()->rating_avg);

        $this->actingAs($staff)->patch("/admin/reviews/{$second->id}", ['status' => 'approved']);
        $this->assertSame(2, $product->fresh()->rating_count);
        $this->assertEquals(3.5, (float) $product->fresh()->rating_avg);

        auth()->logout();
        $this->get("/products/{$product->slug}")->assertOk()->assertSee('A lovely product, I use it every day.');
    }

    public function test_staff_can_hide_a_review(): void
    {
        $staff = $this->staff('staff');
        $product = $this->product();
        $review = $this->review($product, null, 1, ReviewStatus::Approved, 'This comment should disappear from the store.');
        $review->forceFill(['is_featured' => true])->save();

        $this->actingAs($staff)->patch("/admin/reviews/{$review->id}", ['status' => 'hidden'])->assertSessionHas('success');

        $review->refresh();
        $this->assertSame(ReviewStatus::Hidden, $review->status);
        $this->assertFalse($review->is_featured, 'A hidden review is removed from the homepage testimonials.');
        $this->assertSame(0, $product->fresh()->rating_count);

        auth()->logout();
        $this->get("/products/{$product->slug}")->assertOk()->assertDontSee('This comment should disappear from the store.');
    }

    public function test_staff_can_delete_a_review(): void
    {
        $staff = $this->staff('staff');
        $product = $this->product();
        $review = $this->review($product, null, 4, ReviewStatus::Approved);
        \App\Jobs\RecalculateProductRating::dispatchSync($product->id);
        $this->assertSame(1, $product->fresh()->rating_count);

        $this->actingAs($staff)->delete("/admin/reviews/{$review->id}")->assertSessionHas('success');

        $this->assertModelMissing($review);
        $this->assertSame(0, $product->fresh()->rating_count);
    }

    public function test_only_approved_reviews_can_be_featured_on_the_homepage(): void
    {
        $staff = $this->staff('staff');
        $pending = $this->review($this->product());
        $approved = $this->review($this->product(), null, 5, ReviewStatus::Approved);

        $this->actingAs($staff)->patch("/admin/reviews/{$pending->id}/feature")->assertSessionHas('error');
        $this->actingAs($staff)->patch("/admin/reviews/{$approved->id}/feature")->assertSessionHas('success');

        $this->assertFalse($pending->fresh()->is_featured);
        $this->assertTrue($approved->fresh()->is_featured);
    }

    public function test_invalid_status_values_are_rejected(): void
    {
        $review = $this->review($this->product());

        $this->actingAs($this->staff('staff'))->patch("/admin/reviews/{$review->id}", ['status' => 'published'])->assertSessionHasErrors('status');

        $this->assertSame(ReviewStatus::Pending, $review->fresh()->status);
    }

    public function test_customers_cannot_moderate_reviews(): void
    {
        $review = $this->review($this->product());
        $customer = $this->customer();

        $this->actingAs($customer)->patch("/admin/reviews/{$review->id}", ['status' => 'approved'])->assertForbidden();
        $this->actingAs($customer)->delete("/admin/reviews/{$review->id}")->assertForbidden();

        $this->assertSame(ReviewStatus::Pending, $review->fresh()->status);
    }

    public function test_a_customer_can_delete_only_their_own_review(): void
    {
        $owner = $this->customer();
        $review = $this->review($this->product(), $owner);

        $this->actingAs($this->customer())->delete("/account/reviews/{$review->id}")->assertForbidden();
        $this->assertModelExists($review);

        $this->actingAs($owner)->get('/account/reviews')->assertOk()->assertSee('My review');
        $this->actingAs($owner)->delete("/account/reviews/{$review->id}")->assertRedirect();
        $this->assertModelMissing($review);
    }
}
