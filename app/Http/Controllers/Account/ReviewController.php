<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.reviews', [
            'reviews' => $request->user()->reviews()->with('product.images')->latest()->paginate(8),
        ]);
    }

    public function destroy(Request $request, Review $review, ReviewService $reviews): RedirectResponse
    {
        $this->authorize('delete', $review);

        $reviews->delete($review, $request->user());

        return back()->with('success', 'Your review was deleted.');
    }
}
