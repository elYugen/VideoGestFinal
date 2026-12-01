<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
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
    }
}
