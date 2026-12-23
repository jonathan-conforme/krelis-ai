<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\AI\Providers\AIManager;
use App\Services\AI\Providers\GeminiProvider;
use App\Services\AI\Providers\GroqProvider;
use App\Services\AI\Providers\OllamaProvider;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AIManager::class, function ($app) {
            return new AIManager(
                $app->make(OllamaProvider::class),
                $app->make(GeminiProvider::class),
                $app->make(GroqProvider::class),

            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
