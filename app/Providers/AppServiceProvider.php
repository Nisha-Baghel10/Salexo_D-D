<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        // One instance per request so subscription look-ups are cached between middleware and views.
        $this->app->singleton(\App\Services\SubscriptionService::class);
        $this->app->singleton(\App\Services\RazorpayService::class);
        $this->app->singleton(\App\Services\SettingsService::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Paginator::useBootstrap();

        // Shared data for the public website views (trial days, company details, demo popup config)
        \Illuminate\Support\Facades\View::composer('website.*', \App\Http\View\Composers\WebsiteComposer::class);
    }
}
