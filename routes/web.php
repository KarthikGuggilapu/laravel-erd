<?php

use Illuminate\Support\Facades\Route;
use KarthikGuggilapu\LaravelErd\Http\Controllers\ErdController;
use KarthikGuggilapu\LaravelErd\Http\Middleware\EnsureErdEnabled;

$middleware = array_values(array_unique(array_merge(
    ['web'],
    (array) config('erd.route.middleware', []),
    [EnsureErdEnabled::class]
)));

Route::middleware($middleware)
    ->prefix(config('erd.route.prefix', 'erd'))
    ->group(function () {
        Route::get('/', [ErdController::class, 'index'])
            ->name('erd.index');

        Route::post('/refresh', [ErdController::class, 'refresh'])
            ->name('erd.refresh');

        Route::post('/layout', [ErdController::class, 'saveLayout'])
            ->name('erd.layout');
    });
