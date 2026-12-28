<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Hors production, échoue sur les requêtes N+1 et les attributs inconnus.
        Model::shouldBeStrict(! $this->app->isProduction());

        JsonResource::withoutWrapping();

        $this->configureRateLimiting();
    }

    /** Déclaré ici et non dans routes/api.php, qui n'est pas exécuté quand les routes sont en cache. */
    private function configureRateLimiting(): void
    {
        $byUser = fn (Request $request) => $request->user()?->id ?: $request->ip();

        // Par IP, et par compte visé pour freiner les attaques distribuées.
        RateLimiter::for('auth', fn (Request $request) => [
            Limit::perMinute(10)->by($request->ip()),
            Limit::perMinute(10)->by('email:'.$request->string('email')->lower()),
        ]);
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($byUser($request)));
        RateLimiter::for('write', fn (Request $request) => Limit::perMinute(20)->by($byUser($request)));
        RateLimiter::for('votes', fn (Request $request) => Limit::perMinute(30)->by($byUser($request)));
    }
}
