<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiResponseCache extends Model
{
    protected $table = 'ai_response_cache';

    protected $fillable = ['cache_key', 'answer', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }
}
