<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\ReviewRequest;
use App\Models\Product;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;

class ReviewController extends Controller
{
    public function store(ReviewRequest $request, Product $product, ReviewService $reviews): RedirectResponse
    {
        abort_unless($product->status->value === 'active', 404);

        $reviews->submit($request->user(), $product, $request->validated());

        return redirect()->to(route('products.show', $product).'#reviews')
            ->with('success', 'Thank you! Your review will be published once it has been approved.');
    }
}
