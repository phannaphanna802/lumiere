<?php

namespace App\Providers;

use App\Models\User;
use App\Services\SettingsService;
use App\Services\WishlistService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One instance per request: settings and wishlist ids are loaded once.
        $this->app->scoped(SettingsService::class);
        $this->app->scoped(WishlistService::class);
    }

    public function boot(): void
    {
        // Compiled front-end assets live in public/compiled (committed, so XAMPP users do not need Node.js).
        Vite::useBuildDirectory('compiled');

        if (config('shop.security.force_https')) {
            URL::forceScheme('https');
        }

        $this->configureAuthorization();
        $this->configureRateLimiting();
        $this->configureMail();

        Password::defaults(fn () => Password::min(8)->letters()->numbers());
    }

    /**
     * Every permission slug becomes a Gate => "can:orders.manage" middleware,
     * @can('orders.manage') in Blade, $user->can('orders.manage') in PHP.
     */
    protected function configureAuthorization(): void
    {
        $permissions = array_keys(config('permissions.permissions', []));

        // Super admins pass every *permission* gate (model policies still apply).
        Gate::before(function (User $user, string $ability) use ($permissions) {
            return in_array($ability, $permissions, true) && $user->isSuperAdmin() ? true : null;
        });

        foreach ($permissions as $permission) {
            Gate::define($permission, fn (User $user) => $user->is_active && $user->hasPermission($permission));
        }
    }

    protected function configureRateLimiting(): void
    {
        // Sensitive public forms: per IP.
        RateLimiter::for('forms', fn (Request $request) => Limit::perMinute(6)->by($request->ip()));

        // Cart & coupon attempts: per user or IP.
        RateLimiter::for('cart', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('coupon', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('ai-chat', fn (Request $request) => Limit::perMinute(12)->by($request->session()->getId() ?: $request->ip()));
    }

    /** "From" name / address can be changed in Admin > Settings without touching .env. */
    protected function configureMail(): void
    {
        if ($this->app->runningUnitTests()) {
            return;
        }

        $settings = $this->app->make(SettingsService::class);

        if ($address = $settings->get('mail_from_address')) {
            config(['mail.from.address' => $address]);
        }

        if ($name = $settings->get('mail_from_name')) {
            config(['mail.from.name' => $name]);
        }
    }
}
