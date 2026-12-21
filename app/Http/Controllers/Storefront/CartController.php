<?php

namespace App\Http\Controllers\Storefront;

use App\Exceptions\CouponException;
use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\AddToCartRequest;
use App\Http\Requests\Storefront\ApplyCouponRequest;
use App\Http\Requests\Storefront\UpdateCartItemRequest;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class CartController extends Controller
{
    public function __construct(protected CartService $carts)
    {
    }

    public function index(Request $request): View
    {
        $cart = $this->carts->current();
        $notices = $cart ? $this->carts->sanitize($cart) : [];

        return view('storefront.cart.index', [
            'summary' => $this->carts->summarize($cart, 'standard', $request->user()),
            'notices' => $notices,
        ]);
    }

    /** Slide-over mini cart (HTML fragment). */
    public function drawer(Request $request): View
    {
        return view('storefront.cart.drawer-content', [
            'summary' => $this->carts->summarize($this->carts->current(), 'standard', $request->user()),
        ]);
    }

    public function store(AddToCartRequest $request): JsonResponse|RedirectResponse
    {
        $product = Product::query()->active()->with('variants')->findOrFail($request->integer('product_id'));
        $variant = $request->filled('variant_id') ? ProductVariant::find($request->integer('variant_id')) : null;

        try {
            $this->carts->add($product, $variant, $request->integer('quantity', 1));
        } catch (InsufficientStockException|InvalidArgumentException $e) {
            return $this->respond($request, $e->getMessage(), false);
        }

        if ($request->boolean('buy_now')) {
            return redirect()->route('checkout.show');
        }

        return $this->respond($request, __(':product was added to your bag.', ['product' => $product->name]));
    }

    public function update(UpdateCartItemRequest $request, CartItem $item): JsonResponse|RedirectResponse
    {
        abort_unless($this->carts->owns($item), 403);

        try {
            $this->carts->updateQuantity($item, $request->integer('quantity'));
        } catch (InsufficientStockException $e) {
            return $this->respond($request, $e->getMessage(), false);
        }

        return $this->respond($request, 'Your bag was updated.');
    }

    public function destroy(Request $request, CartItem $item): JsonResponse|RedirectResponse
    {
        abort_unless($this->carts->owns($item), 403);

        $this->carts->remove($item);

        return $this->respond($request, 'The item was removed from your bag.');
    }

    public function applyCoupon(ApplyCouponRequest $request): RedirectResponse
    {
        $cart = $this->carts->current();

        if (! $cart || $cart->items()->doesntExist()) {
            return back()->withErrors(['code' => __('Add a product to your bag before applying a coupon.')]);
        }

        try {
            $this->carts->applyCoupon($cart, $request->validated('code'), $request->user());
        } catch (CouponException $e) {
            return back()->withErrors(['code' => $e->getMessage()])->withInput();
        }

        return back()->with('success', 'Coupon applied.');
    }

    public function removeCoupon(): RedirectResponse
    {
        if ($cart = $this->carts->current()) {
            $this->carts->removeCoupon($cart);
        }

        return back()->with('success', 'Coupon removed.');
    }

    /** JSON for fetch() requests (progressive enhancement), redirect + flash otherwise. */
    protected function respond(Request $request, string $message, bool $success = true): JsonResponse|RedirectResponse
    {
        $message = __($message);

        if ($request->expectsJson()) {
            return response()->json(
                ['success' => $success, 'message' => $message, 'count' => $this->carts->count()],
                $success ? 200 : 422
            );
        }

        return back()->with($success ? 'success' : 'error', $message);
    }
}
