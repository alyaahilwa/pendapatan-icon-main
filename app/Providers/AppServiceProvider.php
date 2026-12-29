<?php

namespace App\Providers;

use App\Models\ImportBatch;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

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
        View::composer(['layouts.app', 'dashboard.segment'], function (ViewInstance $view): void {
            $view->with('latestImport', ImportBatch::query()
                ->where('status', 'completed')
                ->latest('id')
                ->first(['source_filename', 'created_at', 'completed_at']));
        });
    }
}
