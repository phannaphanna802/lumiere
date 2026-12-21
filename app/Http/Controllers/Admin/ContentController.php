<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ContactInfoRequest;
use App\Http\Requests\Admin\PageRequest;
use App\Models\Page;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * CMS pages (policies) and the public contact information.
 */
class ContentController extends Controller
{
    public function pages(): View
    {
        return view('admin.content.pages.index', ['pages' => Page::orderBy('title')->get()]);
    }

    public function editPage(Page $page): View
    {
        return view('admin.content.pages.form', compact('page'));
    }

    public function updatePage(PageRequest $request, Page $page): RedirectResponse
    {
        $page->update($request->validated());

        return redirect()->route('admin.pages.index')->with('success', 'Page updated.');
    }

    public function contact(): View
    {
        return view('admin.content.contact');
    }

    public function updateContact(ContactInfoRequest $request, SettingsService $settings): RedirectResponse
    {
        $settings->setMany($request->validated(), 'contact');

        return back()->with('success', 'Contact information updated.');
    }
}
