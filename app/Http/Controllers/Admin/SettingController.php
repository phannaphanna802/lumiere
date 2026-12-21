<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\PasswordRequest;
use App\Http\Requests\Admin\SettingsRequest;
use App\Services\ActivityLogger;
use App\Services\MediaService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit');
    }

    public function update(SettingsRequest $request, SettingsService $settings, MediaService $media, ActivityLogger $activity): RedirectResponse
    {
        $data = $request->safe()->except(['logo', 'remove_logo']);

        $data['payment_cod_enabled'] = $request->boolean('payment_cod_enabled');
        $data['payment_bank_transfer_enabled'] = $request->boolean('payment_bank_transfer_enabled');
        $data['currency_code'] = strtoupper($data['currency_code']);

        if ($request->boolean('remove_logo')) {
            $media->deletePublic($settings->get('store_logo'));
            $data['store_logo'] = null;
        }

        if ($request->hasFile('logo')) {
            $data['store_logo'] = $media->replaceImage($request->file('logo'), $settings->get('store_logo'), 'branding');
        }

        $settings->setMany($data, 'store');
        $activity->log('settings.updated', 'Store settings updated');

        return back()->with('success', 'Settings saved.');
    }

    /** Password settings: every admin user can change their own password. */
    public function updatePassword(PasswordRequest $request): RedirectResponse
    {
        $request->user()->update(['password' => $request->validated('password')]);
        Auth::logoutOtherDevices($request->validated('password'));

        return back()->with('success', 'Your password has been changed.');
    }
}
