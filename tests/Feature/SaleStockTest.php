<?php

namespace Tests\Feature;

use App\Models\Dish;
use App\Models\Ingredient;
use App\Models\Lot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_sale_deducts_recipe_ingredients_and_creates_trace(): void
    {
        $user = User::create(['name' => 'Stock', 'email' => 'stock@test.ma', 'password' => 'password', 'role' => 'stock']);
        $ingredient = Ingredient::create(['name' => 'Poulet', 'sku' => 'POU', 'unit' => 'kg', 'quantity' => 5, 'minimum_quantity' => 1, 'average_unit_cost' => 40]);
        Lot::create(['ingredient_id' => $ingredient->id, 'reference' => 'L1', 'initial_quantity' => 5, 'remaining_quantity' => 5, 'unit_cost' => 40, 'received_at' => today(), 'created_by' => $user->id]);
        $dish = Dish::create(['name' => 'Tajine', 'price' => 60]);
        $recipe = $dish->recipe()->create(['preparation_minutes' => 30]);
        $recipe->ingredients()->attach($ingredient->id, ['quantity' => .25]);
        $this->actingAs($user)->post('/ventes', ['reference' => 'V-001', 'sold_at' => now()->format('Y-m-d H:i:s'), 'dish_ids' => [$dish->id], 'quantities' => [4]])->assertSessionHasNoErrors();
        $this->assertEquals(4.0, (float) $ingredient->fresh()->quantity);
        $this->assertDatabaseHas('stock_movements', ['ingredient_id' => $ingredient->id, 'type' => 'sale', 'quantity_after' => 4]);
    }

    public function test_sale_cannot_make_stock_negative(): void
    {
        $user = User::create(['name' => 'Stock', 'email' => 's2@test.ma', 'password' => 'password', 'role' => 'stock']);
        $ingredient = Ingredient::create(['name' => 'Poisson', 'sku' => 'POI', 'unit' => 'kg', 'quantity' => .2, 'minimum_quantity' => .1, 'average_unit_cost' => 80]);
        Lot::create(['ingredient_id' => $ingredient->id, 'reference' => 'L2', 'initial_quantity' => .2, 'remaining_quantity' => .2, 'unit_cost' => 80, 'received_at' => today(), 'created_by' => $user->id]);
        $dish = Dish::create(['name' => 'Poisson grillé', 'price' => 90]);
        $recipe = $dish->recipe()->create(['preparation_minutes' => 20]);
        $recipe->ingredients()->attach($ingredient->id, ['quantity' => .3]);
        $this->actingAs($user)->post('/ventes', ['reference' => 'V-002', 'sold_at' => now()->format('Y-m-d H:i:s'), 'dish_ids' => [$dish->id], 'quantities' => [1]])->assertSessionHasErrors();
        $this->assertEquals(.2, (float) $ingredient->fresh()->quantity);
        $this->assertDatabaseMissing('sales', ['reference' => 'V-002']);
    }
}
