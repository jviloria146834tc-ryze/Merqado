<?php

namespace App\Providers;

use App\Services\MerqadoDataService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(MerqadoDataService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.app', function (\Illuminate\View\View $view): void {
            $view->with('sidebarMetrics', app(MerqadoDataService::class)->getSidebarEvaluationMetrics());
        });
    }
}
