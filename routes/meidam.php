<?php

use App\Http\Controllers\Exchange\CasesController;
use App\Http\Controllers\Exchange\ChangesController;
use App\Http\Controllers\Exchange\DiscoveryController;
use App\Http\Controllers\Exchange\InboundCasesController;
use App\Http\Controllers\Exchange\MatchesController;
use App\Http\Controllers\Exchange\SearchController;
use Illuminate\Support\Facades\Route;

/*
| MEIDAM-AR Intercambio 0.3.0: the protocol partner platforms call. Outside the
| web and api groups on purpose: no session, no cookies, problem+json errors.
*/

Route::middleware('meidam.enabled')->group(function () {
    Route::get('/.well-known/meidam.json', DiscoveryController::class)->name('meidam.discovery');

    Route::prefix('meidam/v1')->name('meidam.')->group(function () {
        Route::middleware('meidam.partner:cases:write')->group(function () {
            Route::post('/cases', [InboundCasesController::class, 'store'])->name('inbound.store');
            Route::get('/cases/inbound/{id}', [InboundCasesController::class, 'show'])->where('id', '[^/]+')->name('inbound.show');
            Route::delete('/cases/inbound/{id}', [InboundCasesController::class, 'destroy'])->where('id', '[^/]+')->name('inbound.destroy');
        });

        Route::middleware('meidam.partner:cases:read')->group(function () {
            Route::get('/cases', [CasesController::class, 'index'])->name('cases.index');
            Route::get('/cases/{id}/media', [CasesController::class, 'media'])->where('id', '[^/]+')->name('cases.media');
            Route::get('/cases/{id}', [CasesController::class, 'show'])->where('id', '[^/]+')->name('cases.show');
            Route::get('/changes', ChangesController::class)->name('changes');
        });

        Route::post('/search', SearchController::class)->middleware('meidam.partner:search')->name('search');
        Route::post('/matches', MatchesController::class)->middleware('meidam.partner:matches:write')->name('matches');
    });
});
