<?php

namespace App\Providers;

use App\Models\Alert;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Open-alert counter shown in the sidebar on every page.
        View::composer('layout', function ($view) {
            $view->with('openAlertCount', Schema::hasTable('alerts')
                ? Alert::whereNull('acknowledged_at')->count()
                : 0);
        });
    }
}
