<?php

namespace App\Providers;

use App\Services\ScriptDisplayService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        require_once app_path('Support/helpers.php');

        $this->app->singleton(ScriptDisplayService::class, fn () => new ScriptDisplayService());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('booking-submissions', function (Request $request) {
            return [
                Limit::perMinute(6)->by($request->ip())
                    ->response(fn () => response()->json([
                        'message' => 'Previse pokusaja rezervacije sa ove IP adrese. Pokusaj ponovo za minut.'
                    ], 429)),
            ];
        });

        RateLimiter::for('locations-autocomplete', function (Request $request) {
            return [
                Limit::perMinute(60)->by($request->ip())
                    ->response(fn () => response()->json([
                        'message' => 'Previse zahteva prema lokacijskom pretrazivacu. Pokusaj ponovo uskoro.'
                    ], 429)),
            ];
        });
    }
}