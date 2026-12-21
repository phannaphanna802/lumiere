<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class Page extends Model
{
    public const SLUGS = ['privacy-policy', 'terms-and-conditions', 'shipping-policy', 'return-policy'];

    protected $fillable = ['slug', 'title', 'body'];

    /**
     * Markdown => HTML. Raw HTML inside the Markdown is stripped and unsafe
     * links (javascript:) are removed, so CMS content cannot inject scripts.
     */
    public function getHtmlAttribute(): HtmlString
    {
        return new HtmlString(Str::markdown((string) $this->body, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]));
    }
}
