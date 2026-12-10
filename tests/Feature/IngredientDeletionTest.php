<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Lot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IngredientDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_permanently_delete_an_unused_ingredient(): void
    {
        $manager = User::create(['name' => 'Gérant', 'email' => 'manager@test.ma', 'password' => 'secret123', 'role' => 'manager']);
        $ingredient = Ingredient::create(['name' => 'Essai', 'sku' => 'ESSAI', 'unit' => 'kg', 'minimum_quantity' => 1, 'average_unit_cost' => 5]);

        $this->actingAs($manager)->get('/ingredients')->assertOk()->assertSee('Supprimer définitivement');
        $this->actingAs($manager)->delete(route('ingredients.delete', $ingredient))->assertRedirect();
        $this->assertDatabaseMissing('ingredients', ['id' => $ingredient->id]);
    }

    public function test_ingredient_with_a_lot_cannot_be_permanently_deleted(): void
    {
        $manager = User::create(['name' => 'Gérant', 'email' => 'manager@test.ma', 'password' => 'secret123', 'role' => 'manager']);
        $ingredient = Ingredient::create(['name' => 'Tomate', 'sku' => 'TOM', 'unit' => 'kg', 'minimum_quantity' => 1, 'average_unit_cost' => 5]);
        Lot::create(['ingredient_id' => $ingredient->id, 'reference' => 'LOT-1', 'initial_quantity' => 1, 'remaining_quantity' => 0, 'unit_cost' => 5, 'received_at' => today(), 'created_by' => $manager->id]);

        $this->actingAs($manager)->get('/ingredients')->assertOk()->assertSee('Archiver l’ingrédient')->assertDontSee('Supprimer définitivement');
        $this->actingAs($manager)->delete(route('ingredients.delete', $ingredient))->assertSessionHasErrors('ingredient');
        $this->assertDatabaseHas('ingredients', ['id' => $ingredient->id]);
        $this->actingAs($manager)->delete(route('ingredients.destroy', $ingredient))->assertRedirect();
        $this->assertDatabaseHas('ingredients', ['id' => $ingredient->id, 'is_active' => false]);
    }

    public function test_stock_manager_cannot_permanently_delete_an_ingredient(): void
    {
        $stock = User::create(['name' => 'Stock', 'email' => 'stock@test.ma', 'password' => 'secret123', 'role' => 'stock']);
        $ingredient = Ingredient::create(['name' => 'Essai', 'sku' => 'ESSAI', 'unit' => 'kg', 'minimum_quantity' => 1, 'average_unit_cost' => 5]);

        $this->actingAs($stock)->get('/ingredients')->assertOk()->assertDontSee('data-dialog-open="remove-ingredient-');
        $this->actingAs($stock)->delete(route('ingredients.delete', $ingredient))->assertForbidden();
        $this->assertDatabaseHas('ingredients', ['id' => $ingredient->id]);
    }
}
