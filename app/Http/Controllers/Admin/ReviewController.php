<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function __construct(protected ReviewService $reviews)
    {
    }

    public function index(Request $request): View
    {
        $filters = $request->validate(['status' => ['nullable', Rule::enum(ReviewStatus::class)]]);

        return view('admin.reviews.index', [
            'reviews' => Review::query()
                ->with(['user:id,name,email', 'product:id,name,slug'])
                ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->latest('id')->paginate(12)->withQueryString(),
            'filters' => $filters,
            'statuses' => ReviewStatus::cases(),
            'pendingCount' => Review::where('status', ReviewStatus::Pending->value)->count(),
        ]);
    }

    /** Approve or hide a review. */
    public function update(Request $request, Review $review): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(ReviewStatus::class)]]);
        $status = ReviewStatus::from($data['status']);

        $this->reviews->moderate($review, $status, $request->user());

        return back()->with('success', "Review marked as {$status->label()}.");
    }

    /** Show / hide an approved review in the homepage testimonials. */
    public function feature(Review $review): RedirectResponse
    {
        if ($review->status !== ReviewStatus::Approved) {
            return back()->with('error', 'Only approved reviews can be featured.');
        }

        $review->is_featured = ! $review->is_featured;
        $review->save();

        return back()->with('success', $review->is_featured ? 'Review featured on the homepage.' : 'Review removed from the homepage.');
    }

    public function destroy(Request $request, Review $review): RedirectResponse
    {
        $this->reviews->delete($review, $request->user());

        return back()->with('success', 'Review deleted.');
    }
}
