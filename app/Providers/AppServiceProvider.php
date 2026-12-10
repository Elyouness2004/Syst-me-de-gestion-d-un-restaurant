<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Blade::if('manager', fn () => auth()->check() && auth()->user()->role === 'manager');
        Blade::if('stock', fn () => auth()->check() && auth()->user()->role === 'stock');
    }
}
