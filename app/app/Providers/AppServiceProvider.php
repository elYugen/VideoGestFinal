<?php

namespace App\Providers;

use App\Models\SocialAccount;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        // URLs en français : /bibliotheque/nouvelle, /bibliotheque/{video}/modifier.
        Route::resourceVerbs(['create' => 'nouvelle', 'edit' => 'modifier']);

        View::composer('components.layouts.app', function ($view): void {
            $view->with('demoMode', SocialAccount::query()->demo()->exists());
        });
    }
}
