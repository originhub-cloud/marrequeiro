<?php

namespace App\Providers;

use App\Models\Complaint;
use App\Models\Setting;
use App\Models\User;
use App\Policies\ComplaintPolicy;
use App\Support\Permissions;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));
        Paginator::defaultView('components.pagination');

        // Autorização: toda permissão é verificada no backend.
        Gate::before(function (User $user, string $ability) {
            if (! $user->is_active) {
                return false;
            }
            if ($user->isAdmin()) {
                return true;
            }

            return null;
        });

        foreach (array_keys(Permissions::all()) as $permission) {
            Gate::define($permission, fn (User $user) => $user->hasPermission($permission));
        }

        Gate::policy(Complaint::class, ComplaintPolicy::class);

        // Limites de requisição (anti-abuso / força bruta)
        RateLimiter::for('complaints', fn (Request $r) => [
            Limit::perMinute(3)->by($r->ip()),
            Limit::perDay(30)->by($r->ip()),
        ]);
        RateLimiter::for('tracking', fn (Request $r) => [
            Limit::perMinute(8)->by($r->ip()),
            Limit::perHour(40)->by($r->ip()),
        ]);
        RateLimiter::for('contact', fn (Request $r) => Limit::perHour(5)->by($r->ip()));
        RateLimiter::for('interactions', fn (Request $r) => Limit::perMinute(30)->by($r->user()?->id ?: $r->ip()));

        View::composer(['layouts.public', 'layouts.admin', 'components.site-footer'], function ($view) {
            $view->with('siteSettings', Setting::allCached());
        });
    }
}
