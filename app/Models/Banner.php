<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    public const PLACEMENTS = [
        'hero' => 'Hero (homepage top)',
        'promo' => 'Promotional banner',
        'story' => 'Store story',
        'announcement' => 'Announcement bar',
    ];

    protected $fillable = ['placement', 'eyebrow', 'title', 'subtitle', 'image', 'cta_label', 'cta_url', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopePlacement(Builder $query, string $placement): Builder
    {
        return $query->where('placement', $placement)->orderBy('sort_order')->orderBy('id');
    }

    /** Absolute link for the call-to-action; internal paths ("/shop") respect the app URL / sub-folder. */
    public function getLinkAttribute(): ?string
    {
        if (blank($this->cta_url)) {
            return null;
        }

        return str_starts_with($this->cta_url, '/') ? url($this->cta_url) : $this->cta_url;
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? media_url($this->image) : null;
    }
}
