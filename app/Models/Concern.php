<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A skin concern (hydration, radiance ...). Featured concerns are the
 * "collections" shown on the homepage.
 */
class Concern extends Model
{
    protected $fillable = ['name', 'slug', 'tagline', 'description', 'image', 'is_featured', 'sort_order'];

    protected function casts(): array
    {
        return ['is_featured' => 'boolean'];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function getImageUrlAttribute(): string
    {
        return media_url($this->image);
    }
}
