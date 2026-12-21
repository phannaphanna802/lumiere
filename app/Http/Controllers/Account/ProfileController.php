<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\PasswordRequest;
use App\Http\Requests\Account\ProfileRequest;
use App\Models\SkinType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.profile', [
            'user' => $request->user(),
            'profile' => $request->user()->profile()->firstOrCreate(),
            'skinTypes' => SkinType::orderBy('name')->get(),
        ]);
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $user->fill(['name' => $data['name'], 'email' => $data['email']]);

        // A changed e-mail address must be verified again.
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $emailChanged = $user->isDirty('email');
        $user->save();

        $user->profile()->updateOrCreate([], [
            'phone' => $data['phone'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'gender' => $data['gender'] ?? null,
            'skin_type_id' => $data['skin_type_id'] ?? null,
            'marketing_opt_in' => $request->boolean('marketing_opt_in'),
        ]);

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return back()->with('success', 'Your profile has been updated.');
    }

    public function updatePassword(PasswordRequest $request): RedirectResponse
    {
        $request->user()->update(['password' => $request->validated('password')]);

        // Other devices are signed out; this session continues.
        Auth::logoutOtherDevices($request->validated('password'));

        return back()->with('success', 'Your password has been changed.');
    }
}
