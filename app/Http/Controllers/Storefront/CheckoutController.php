<?php

namespace App\Http\Controllers\Storefront;

use App\Exceptions\CheckoutException;
use App\Exceptions\CouponException;
use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\CheckoutRequest;
use App\Models\Order;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\DeliveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        protected CartService $carts,
        protected CheckoutService $checkout,
        protected DeliveryService $delivery,
    ) {
    }

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $cart = $this->carts->current();

        if (! $cart || $cart->items()->doesntExist()) {
            return redirect()->route('cart.index')->with('error', 'Your bag is empty.');
        }

        if ($notices = $this->carts->sanitize($cart)) {
            return redirect()->route('cart.index')->with('error', implode(' ', $notices));
        }

        $deliveryMethods = $this->delivery->methods();
        $selectedDelivery = array_key_exists((string) old('delivery_method'), $deliveryMethods) ? old('delivery_method') : 'standard';

        // One summary per delivery method so the page can show each total
        // without ever calculating money in JavaScript.
        $summaries = collect($deliveryMethods)->map(
            fn ($method, $key) => $this->carts->summarize($cart, $key, $user)
        );

        return view('storefront.checkout.show', [
            'summary' => $summaries[$selectedDelivery],
            'summaries' => $summaries,
            'deliveryMethods' => $deliveryMethods,
            'selectedDelivery' => $selectedDelivery,
            'paymentMethods' => $this->checkout->enabledPaymentMethods(),
            'addresses' => $user->addresses()->orderByDesc('is_default')->latest()->get(),
            'profile' => $user->profile,
        ]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $user = $request->user();
        $cart = $this->carts->current();

        if (! $cart) {
            return redirect()->route('cart.index')->with('error', 'Your bag is empty.');
        }

        $data = $request->validated();

        try {
            $order = $this->checkout->placeOrder($user, $cart, $data);
        } catch (CouponException $e) {
            // The transaction was rolled back; drop the invalid coupon and let the customer review the new total.
            $this->carts->removeCoupon($cart);

            return back()->withInput()->with('error', $e->getMessage().' '.__('The coupon was removed - please review your total.'));
        } catch (InsufficientStockException|CheckoutException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        if ($request->boolean('save_address')) {
            $user->addresses()->firstOrCreate(
                ['line1' => $data['shipping_line1'], 'city' => $data['shipping_city'], 'country' => $data['shipping_country']],
                [
                    'label' => 'Home',
                    'recipient_name' => $data['customer_name'],
                    'phone' => $data['customer_phone'],
                    'line2' => $data['shipping_line2'] ?? null,
                    'state' => $data['shipping_state'] ?? null,
                    'postal_code' => $data['shipping_postal_code'] ?? null,
                    'is_default' => $user->addresses()->doesntExist(),
                ]
            );
        }

        return redirect()->route('checkout.confirmation', $order);
    }

    public function confirmation(Order $order): View
    {
        $this->authorize('view', $order);

        return view('storefront.checkout.confirmation', [
            'order' => $order->load(['items', 'payment']),
        ]);
    }
}
