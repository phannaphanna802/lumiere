<?php

namespace App\Http\Controllers\Storefront;

use App\Exceptions\SupportServiceUnavailable;
use App\Http\Controllers\Controller;
use App\Services\CustomerSupportService;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportChatController extends Controller
{
    public function __invoke(Request $request, CustomerSupportService $support, SettingsService $settings): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:1000'],
        ]);

        if (! $settings->bool('ai_enabled')) {
            return response()->json(['message' => 'Customer support chat is currently unavailable.'], 503);
        }

        try {
            return response()->json($support->answer($validated['message']));
        } catch (SupportServiceUnavailable $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        }
    }
}
