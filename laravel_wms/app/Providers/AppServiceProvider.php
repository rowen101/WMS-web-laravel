<?php

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Laravel\Sanctum\Sanctum;
use App\Models\Core\PersonalAccessToken;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);
        Vite::prefetch(concurrency: 3);

         Inertia::share([
        'auth' => function () {
            return [
                'user' => auth() ? [
                    'id' => auth()->id,
                    'name' => auth()->name,
                    'email' => auth()->email,
                    // add other user fields you need
                ] : null
            ];
        }
    ]);
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
    }
}
