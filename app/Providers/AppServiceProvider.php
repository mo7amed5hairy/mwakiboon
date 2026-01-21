<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use App\Http\Controllers\Admin\CategoryController;
use Illuminate\Pagination\Paginator;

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
         Paginator::useBootstrapFive(); 
               // Apply Sanctum middleware on API routes
            //    Route::middleware('auth:sanctum')->group(function () {
            //     Route::post('/categories', [CategoryController::class, 'store']);
            // });
            Route::aliasMiddleware('admin', \App\Http\Middleware\AdminMiddleware::class);
            Route::aliasMiddleware('user', \App\Http\Middleware\UserMiddleware::class);

    }
}
