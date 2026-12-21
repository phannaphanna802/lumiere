<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FaqRequest;
use App\Models\Faq;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function index(): View
    {
        return view('admin.content.faqs.index', [
            'faqs' => Faq::query()->orderBy('sort_order')->orderBy('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.content.faqs.form', ['faq' => new Faq(['category' => 'General', 'is_active' => true, 'sort_order' => 0])]);
    }

    public function store(FaqRequest $request): RedirectResponse
    {
        Faq::create($this->payload($request));

        return redirect()->route('admin.faqs.index')->with('success', 'Question created.');
    }

    public function edit(Faq $faq): View
    {
        return view('admin.content.faqs.form', compact('faq'));
    }

    public function update(FaqRequest $request, Faq $faq): RedirectResponse
    {
        $faq->update($this->payload($request));

        return redirect()->route('admin.faqs.index')->with('success', 'Question updated.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return back()->with('success', 'Question deleted.');
    }

    /** @return array<string, mixed> */
    protected function payload(FaqRequest $request): array
    {
        return array_merge($request->validated(), [
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) $request->input('sort_order', 0),
        ]);
    }
}
