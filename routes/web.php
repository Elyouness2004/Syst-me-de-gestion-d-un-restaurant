<?php

use App\Http\Controllers\AlertController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\IngredientController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthController::class, 'create'])->name('login');
    Route::post('/connexion', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->middleware('role:manager')->name('dashboard');
    Route::post('/deconnexion', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profil/mot-de-passe', [ProfileController::class, 'password'])->name('profile.password');
    Route::get('/ingredients', [IngredientController::class, 'index'])->name('ingredients.index');
    Route::get('/livraisons', [DeliveryController::class, 'index'])->name('deliveries.index');
    Route::post('/livraisons', [DeliveryController::class, 'store'])->name('deliveries.store')->middleware('role:manager,stock');
    Route::get('/recettes', [RecipeController::class, 'index'])->name('recipes.index');
    Route::get('/ventes', [SaleController::class, 'index'])->name('sales.index');
    Route::post('/ventes', [SaleController::class, 'store'])->name('sales.store')->middleware('role:manager,stock');
    Route::post('/ventes/import', [SaleController::class, 'import'])->name('sales.import')->middleware('role:manager,stock');
    Route::get('/incidents', [IncidentController::class, 'index'])->name('incidents.index');
    Route::post('/incidents', [IncidentController::class, 'store'])->name('incidents.store')->middleware('role:manager,stock');
    Route::get('/inventaires', [InventoryController::class, 'index'])->name('inventories.index');
    Route::post('/inventaires', [InventoryController::class, 'store'])->name('inventories.store')->middleware('role:manager,stock');
    Route::post('/inventaires/{inventory}/valider', [InventoryController::class, 'validateInventory'])->name('inventories.validate')->middleware('role:manager,stock');
    Route::get('/alertes', [AlertController::class, 'index'])->name('alerts.index');
    Route::post('/alertes/{alert}/lire', [AlertController::class, 'read'])->name('alerts.read');

    Route::middleware('role:manager')->group(function () {
        Route::post('/ingredients', [IngredientController::class, 'store'])->name('ingredients.store');
        Route::put('/ingredients/{ingredient}', [IngredientController::class, 'update'])->name('ingredients.update');
        Route::delete('/ingredients/{ingredient}', [IngredientController::class, 'destroy'])->name('ingredients.destroy');
        Route::delete('/ingredients/{ingredient}/definitif', [IngredientController::class, 'deletePermanently'])->name('ingredients.delete');
        Route::post('/recettes', [RecipeController::class, 'store'])->name('recipes.store');
        Route::put('/recettes/{recipe}', [RecipeController::class, 'update'])->name('recipes.update');
        Route::delete('/recettes/{recipe}', [RecipeController::class, 'destroy'])->name('recipes.destroy');

        Route::get('/rapports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/rapports/export/csv', [ReportController::class, 'exportCsv'])
            ->name('reports.export.csv');
    });

}) ;