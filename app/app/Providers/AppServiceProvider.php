<?php

namespace App\Providers;

use App\Models\SocialAccount;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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

        // En production, Nginx demande (en-tête X-Sendfile-Type) à servir lui-même les vidéos via
        // X-Accel-Redirect : streaming et requêtes Range sans occuper un worker PHP. Sans Nginx, PHP diffuse.
        BinaryFileResponse::trustXSendfileTypeHeader();

        View::composer('components.layouts.app', function ($view): void {
            $view->with('demoMode', SocialAccount::query()->demo()->exists());
        });
    }
}
