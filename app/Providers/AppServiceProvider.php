<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register application bindings here when needed.
    }

    public function boot(): void
    {
        // Application-wide bootstrapping hooks belong here.
    }
}
