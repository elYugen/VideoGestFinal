<?php

use App\Http\Controllers\AlertReadController;
use App\Http\Controllers\Analytics\AnalyticsController;
use App\Http\Controllers\Analytics\PublicationAnalyticsController;
use App\Http\Controllers\Analytics\PublicationLinkController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Ideas\ContentIdeaController;
use App\Http\Controllers\Ideas\IdeaConversionController;
use App\Http\Controllers\Library\FolderController;
use App\Http\Controllers\Library\MediaFileController;
use App\Http\Controllers\Library\TrashController;
use App\Http\Controllers\Library\VideoArchiveController;
use App\Http\Controllers\Library\VideoController;
use App\Http\Controllers\Library\VideoPlatformController;
use App\Http\Controllers\Shooting\PrompterController;
use App\Http\Controllers\Shooting\ShootingController;
use App\Http\Controllers\Shooting\VideoShotController;
use App\Http\Controllers\SocialAccountController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\SyncLogController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::post('/alertes/lues', AlertReadController::class)->name('alerts.read');

    Route::get('/analytics', AnalyticsController::class)->name('analytics.index');
    Route::get('/analytics/publications/{publication}', PublicationAnalyticsController::class)->name('analytics.publication');
    Route::post('/analytics/publications/{publication}/lien', PublicationLinkController::class)->name('analytics.publication.link');

    Route::prefix('comptes')->name('accounts.')->group(function (): void {
        Route::get('/', [SocialAccountController::class, 'index'])->name('index');
        Route::get('/historique', [SyncLogController::class, 'index'])->name('sync-logs');
        Route::post('/{account}/deconnexion', [SocialAccountController::class, 'disconnect'])->name('disconnect');
        Route::post('/{account}/synchronisation', [SocialAccountController::class, 'sync'])->middleware('throttle:6,1')->name('sync');
        Route::get('/{platform}/connexion', [SocialAuthController::class, 'redirect'])->name('connect');
        Route::get('/{platform}/retour', [SocialAuthController::class, 'callback'])->name('callback');
    });

    Route::prefix('bibliotheque')->name('library.')->group(function (): void {
        Route::get('/corbeille', [TrashController::class, 'index'])->name('trash');
        Route::post('/corbeille/{video}/restauration', [TrashController::class, 'restore'])->withTrashed()->name('restore');
        Route::delete('/corbeille/{video}', [TrashController::class, 'destroy'])->withTrashed()->name('force-delete');

        Route::post('/dossiers', [FolderController::class, 'store'])->name('folders.store');
        Route::put('/dossiers/{folder}', [FolderController::class, 'update'])->name('folders.update');
        Route::delete('/dossiers/{folder}', [FolderController::class, 'destroy'])->name('folders.destroy');

        Route::get('/fichiers/{mediaFile}', [MediaFileController::class, 'show'])->name('media.show');
        Route::delete('/fichiers/{mediaFile}', [MediaFileController::class, 'destroy'])->name('media.destroy');

        Route::post('/{video}/archive', [VideoArchiveController::class, 'store'])->name('archive');
        Route::delete('/{video}/archive', [VideoArchiveController::class, 'destroy'])->name('unarchive');

        Route::post('/{video}/plateformes', [VideoPlatformController::class, 'store'])->name('variants.store');
        Route::put('/plateformes/{variant}', [VideoPlatformController::class, 'update'])->name('variants.update');
        Route::delete('/plateformes/{variant}', [VideoPlatformController::class, 'destroy'])->name('variants.destroy');
    });

    Route::prefix('calendrier')->name('calendar.')->group(function (): void {
        Route::get('/', [CalendarController::class, 'index'])->name('index');
        Route::get('/evenements', [CalendarController::class, 'events'])->name('events');
        Route::post('/evenements', [CalendarController::class, 'store'])->name('store');
        Route::patch('/evenements/{variant}', [CalendarController::class, 'reschedule'])->name('reschedule');
    });

    Route::prefix('tournage')->name('shooting.')->group(function (): void {
        Route::get('/', ShootingController::class)->name('index');
        Route::get('/video/{video}', [PrompterController::class, 'video'])->name('video');
        Route::get('/idee/{idea}', [PrompterController::class, 'idea'])->name('idea');
        Route::post('/video/{video}/tournee', VideoShotController::class)->name('shot');
    });

    Route::post('/idees/{idea}/video', IdeaConversionController::class)->name('ideas.convert');
    Route::resource('idees', ContentIdeaController::class)
        ->parameters(['idees' => 'idea'])
        ->names('ideas');

    Route::resource('bibliotheque', VideoController::class)
        ->parameters(['bibliotheque' => 'video'])
        ->names('library');
});
