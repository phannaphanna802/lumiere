<?php

namespace App\Services;

use App\Models\AiUsage;

class AiUsageOverview
{
    public function __construct(private readonly AiProviderConfiguration $ai) {}

    /** @return array{enabled: bool, configured: bool, budget: float, spent: float, remaining: float, requests: int, percent: int} */
    public function currentMonth(SettingsService $settings): array
    {
        $usage = AiUsage::query()->where('created_at', '>=', now()->startOfMonth());
        $budget = (float) $settings->get('ai_monthly_budget', 10);
        $spent = (float) (clone $usage)
            ->where(fn ($query) => $query->whereNotNull('provider')->orWhere('source', 'gemini'))
            ->where('succeeded', true)
            ->sum('estimated_cost_usd');
        $provider = $this->ai->provider();

        return [
            'enabled' => $settings->bool('ai_enabled'),
            'provider' => $provider,
            'configured' => $this->ai->configured($provider),
            'budget' => $budget,
            'spent' => $spent,
            'remaining' => max(0, $budget - $spent),
            'requests' => (clone $usage)->count(),
            'percent' => $budget > 0 ? min(100, (int) round($spent / $budget * 100)) : 0,
        ];
    }
}
