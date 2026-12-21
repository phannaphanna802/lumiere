<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    /** A customer may delete only their own review. */
    public function delete(User $user, Review $review): bool
    {
        return $review->user_id === $user->id;
    }
}
