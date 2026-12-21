<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerProfile extends Model
{
    protected $fillable = ['phone', 'date_of_birth', 'gender', 'skin_type_id', 'marketing_opt_in'];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date', 'marketing_opt_in' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function skinType(): BelongsTo
    {
        return $this->belongsTo(SkinType::class);
    }
}
