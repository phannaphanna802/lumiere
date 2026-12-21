<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Newsletter;
use App\Support\Csv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Contact messages + newsletter subscribers.
 */
class MessageController extends Controller
{
    public function index(): View
    {
        return view('admin.content.messages.index', [
            'messages' => ContactMessage::query()->latest('id')->paginate(15),
        ]);
    }

    public function show(ContactMessage $message): View
    {
        if ($message->status === 'new') {
            $message->forceFill(['status' => 'read'])->save();
        }

        return view('admin.content.messages.show', compact('message'));
    }

    public function update(Request $request, ContactMessage $message): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:new,read,replied']]);
        $message->forceFill($data)->save();

        return back()->with('success', 'Message updated.');
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();

        return redirect()->route('admin.messages.index')->with('success', 'Message deleted.');
    }

    public function subscribers(): View
    {
        return view('admin.content.subscribers', [
            'subscribers' => Newsletter::query()->latest('id')->paginate(25),
            'activeCount' => Newsletter::whereNull('unsubscribed_at')->count(),
        ]);
    }

    public function exportSubscribers(): StreamedResponse
    {
        return Csv::download('newsletter-subscribers-'.now()->format('Y-m-d').'.csv', ['Email', 'Subscribed at', 'Status'],
            Newsletter::query()->orderBy('id')->cursor()->map(fn (Newsletter $n) => [
                $n->email, $n->subscribed_at?->toDateTimeString(), $n->is_subscribed ? 'subscribed' : 'unsubscribed',
            ])
        );
    }

    public function destroySubscriber(Newsletter $subscriber): RedirectResponse
    {
        $subscriber->delete();

        return back()->with('success', 'Subscriber removed.');
    }
}
