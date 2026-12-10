<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('restaurant:check-alerts', function () {
    app(App\Services\StockService::class)->refreshAlerts();
    $this->info('Alertes actualisées.');
})->purpose('Actualise les alertes de stock et de péremption');
