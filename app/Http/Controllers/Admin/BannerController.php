<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BannerRequest;
use App\Models\Banner;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Homepage banners: hero content, promotional section, store story, announcement bar.
 */
class BannerController extends Controller
{
    public function __construct(protected MediaService $media)
    {
    }

    public function index(): View
    {
        return view('admin.content.banners.index', [
            'banners' => Banner::query()->orderBy('placement')->orderBy('sort_order')->get()->groupBy('placement'),
            'placements' => Banner::PLACEMENTS,
        ]);
    }

    public function create(): View
    {
        return view('admin.content.banners.form', [
            'banner' => new Banner(['placement' => request('placement', 'hero'), 'is_active' => true, 'sort_order' => 0]),
            'placements' => Banner::PLACEMENTS,
        ]);
    }

    public function store(BannerRequest $request): RedirectResponse
    {
        Banner::create($this->payload($request, new Banner));

        return redirect()->route('admin.banners.index')->with('success', 'Banner created.');
    }

    public function edit(Banner $banner): View
    {
        return view('admin.content.banners.form', ['banner' => $banner, 'placements' => Banner::PLACEMENTS]);
    }

    public function update(BannerRequest $request, Banner $banner): RedirectResponse
    {
        $banner->update($this->payload($request, $banner));

        return redirect()->route('admin.banners.index')->with('success', 'Banner updated.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $this->media->deletePublic($banner->image);
        $banner->delete();

        return back()->with('success', 'Banner deleted.');
    }

    /** @return array<string, mixed> */
    protected function payload(BannerRequest $request, Banner $banner): array
    {
        $data = $request->safe()->except('image');
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['image'] = $this->media->replaceImage($request->file('image'), $banner->image, 'banners');

        return $data;
    }
}
