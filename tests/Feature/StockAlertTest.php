<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_alert_is_created_when_quantity_equals_threshold(): void
    {
        $ingredient = Ingredient::create(['name' => 'Farine', 'sku' => 'FAR', 'unit' => 'kg', 'quantity' => 10, 'minimum_quantity' => 10, 'average_unit_cost' => 6]);
        app(StockService::class)->refreshAlerts();
        $this->assertDatabaseHas('alerts', ['ingredient_id' => $ingredient->id, 'type' => 'low_stock', 'status' => 'active']);
    }

    public function test_alert_is_resolved_after_restocking(): void
    {
        $user = User::create(['name' => 'Stock', 'email' => 'stock@test.ma', 'password' => 'password', 'role' => 'stock']);
        $ingredient = Ingredient::create(['name' => 'Tomate', 'sku' => 'TOM', 'unit' => 'kg', 'quantity' => 3, 'minimum_quantity' => 5, 'average_unit_cost' => 8]);
        $service = app(StockService::class);
        $service->refreshAlerts();
        $service->add($ingredient, 5, 'delivery', 'Test réapprovisionnement', null, $user->id);
        $this->assertDatabaseHas('alerts', ['ingredient_id' => $ingredient->id, 'type' => 'low_stock', 'status' => 'resolved']);
    }
}
