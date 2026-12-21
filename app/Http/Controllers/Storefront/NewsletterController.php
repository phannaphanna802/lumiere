<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\NewsletterRequest;
use App\Models\Newsletter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class NewsletterController extends Controller
{
    public function store(NewsletterRequest $request): RedirectResponse
    {
        $subscriber = Newsletter::firstOrNew(['email' => Str::lower($request->validated('email'))]);

        $subscriber->fill([
            'token' => $subscriber->token ?: Str::random(48),
            'subscribed_at' => $subscriber->subscribed_at ?: now(),
            'unsubscribed_at' => null,
        ])->save();

        // Same answer whether or not the e-mail was already subscribed (no enumeration).
        return redirect()->to(url()->previous().'#newsletter')
            ->with('newsletter_success', 'Thank you for subscribing to the skincare journal.');
    }

    public function unsubscribe(string $token): RedirectResponse
    {
        Newsletter::where('token', $token)->update(['unsubscribed_at' => now()]);

        return redirect()->route('home')->with('success', 'You have been unsubscribed from our newsletter.');
    }
}
