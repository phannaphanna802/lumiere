<?php

namespace App\Http\Controllers\Storefront;

use App\Events\ContactMessageReceived;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\ContactRequest;
use App\Models\Banner;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\Ingredient;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        return view('storefront.pages.about', [
            'story' => Banner::query()->active()->placement('story')->first(),
            'ingredients' => Ingredient::query()->where('is_featured', true)->orderBy('name')->get(),
        ]);
    }

    public function faq(): View
    {
        return view('storefront.pages.faq', [
            'faqs' => Faq::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()->groupBy('category'),
        ]);
    }

    public function contact(): View
    {
        return view('storefront.pages.contact');
    }

    public function sendContact(ContactRequest $request): RedirectResponse
    {
        $message = new ContactMessage($request->safe()->except('website'));
        $message->user_id = $request->user()?->id;
        $message->ip_address = $request->ip();
        $message->save();

        ContactMessageReceived::dispatch($message);

        return redirect()->route('contact')->with('success', 'Thank you for your message. Our team will reply within one business day.');
    }

    /** CMS pages: privacy policy, terms, shipping policy, return policy. */
    public function show(string $slug): View
    {
        return view('storefront.pages.show', [
            'page' => Page::where('slug', $slug)->firstOrFail(),
        ]);
    }
}
