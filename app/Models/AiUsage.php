<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiUsage extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'source', 'provider', 'prompt_tokens', 'completion_tokens', 'estimated_cost_usd', 'succeeded', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'estimated_cost_usd' => 'decimal:8',
            'succeeded' => 'boolean',
            'created_at' => 'datetime',
        ];
    }
}
