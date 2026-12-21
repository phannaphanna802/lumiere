<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * The four policy pages linked from the footer. The texts are SAMPLE texts:
 * replace them with your own legal wording in Admin > Content > Pages.
 */
class PageSeeder extends Seeder
{
    public function run(): void
    {
        $notice = "> **Sample text.** Replace this page with your own wording in *Admin → Content → Pages*.\n\n";

        $pages = [
            'privacy-policy' => ['Privacy Policy', <<<'MD'
## What we collect

When you create an account or place an order we store your name, e-mail address, phone number, delivery addresses and order history. Passwords are stored only as a secure one-way hash.

## How we use it

- To process and deliver your orders
- To answer your questions
- To send our newsletter, only if you subscribed

## Your choices

You can update your details or unsubscribe from the newsletter at any time. To have your account removed, contact us.

## Cookies

We use a session cookie to keep you signed in and to remember your shopping bag. We do not use advertising trackers.
MD],
            'terms-and-conditions' => ['Terms & Conditions', <<<'MD'
## Orders

An order is accepted when we confirm it. Prices are shown in the store currency and include applicable taxes unless stated otherwise.

## Payment

We accept Cash on Delivery and manual bank transfer. Bank transfers are confirmed after our team has verified the payment slip.

## Product information

We describe our products as accurately as possible. Skincare results vary from person to person. Always patch-test a new product.

## Liability

Our products are cosmetic products and are not intended to diagnose or treat any medical condition.
MD],
            'shipping-policy' => ['Shipping Policy', <<<'MD'
## Delivery methods

- **Standard delivery** – arrives within the time shown at checkout
- **Express delivery** – for when your ritual cannot wait

Delivery fees and the free-delivery threshold are shown in your bag and at checkout before you place the order.

## Tracking

You can follow every step of your order under *My account → Orders*.

## Failed deliveries

If nobody is available, our courier will contact you to arrange a new delivery.
MD],
            'return-policy' => ['Return Policy', <<<'MD'
## Returns

If you are not happy with your purchase you can request a return from *My account → Orders* within the return period after delivery.

## Conditions

- Products must be unopened, or opened and used no more than twice
- Include all original packaging

## Refunds

Once the returned parcel has been received and checked, we refund the amount you paid using the original payment method or a bank transfer.
MD],
        ];

        foreach ($pages as $slug => [$title, $body]) {
            Page::firstOrCreate(['slug' => $slug], ['title' => $title, 'body' => $notice.$body]);
        }
    }
}
