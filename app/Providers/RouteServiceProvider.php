<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/particuliers/dashboard/videos';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Routes publiques du marketing : suivi des e-mails (Gmail charge les images depuis peu d'IP) plus large
        RateLimiter::for('marketing-public', function (Request $request) {
            return $request->is('t/*')
                ? Limit::perMinute(600)->by('mkt-suivi|' . $request->ip())
                : Limit::perMinute(120)->by('mkt-public|' . $request->ip());
        });

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            // Dashboard marketing, séparé du site et de /admin
            Route::middleware('web')
                ->prefix('marketing')
                ->name('marketing.')
                ->group(base_path('routes/marketing.php'));

            // Marketing : pages publiques (désinscription, suivi, tunnels), limitées en débit par IP
            Route::middleware(['web', 'throttle:marketing-public'])
                ->name('marketing.public.')
                ->group(base_path('routes/marketing-public.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}
