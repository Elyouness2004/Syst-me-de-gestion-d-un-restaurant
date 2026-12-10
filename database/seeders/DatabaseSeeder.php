<?php

namespace Database\Seeders;

use App\Models\Alert;
use App\Models\Dish;
use App\Models\Ingredient;
use App\Models\Incident;
use App\Models\Lot;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $manager = User::create(['name' => 'Nadia El Mansouri', 'email' => 'manager@stockpilot.test', 'password' => Hash::make('password'), 'role' => 'manager']);
        $stockUser = User::create(['name' => 'Yassine Amrani', 'email' => 'stock@stockpilot.test', 'password' => Hash::make('password'), 'role' => 'stock']);

        $ingredients = collect([
            ['Tomate', 'ING-TOM', 'kg', 3, 5, 8.50], ['Farine', 'ING-FAR', 'kg', 10, 10, 6.20],
            ['Huile d’olive', 'ING-HUI', 'l', 20, 8, 78], ['Oignon', 'ING-OIG', 'kg', 8, 5, 7.50],
            ['Poulet', 'ING-POU', 'kg', 18, 6, 42], ['Semoule', 'ING-SEM', 'kg', 25, 8, 9.20],
            ['Carotte', 'ING-CAR', 'kg', 12, 4, 7], ['Pois chiches', 'ING-POI', 'kg', 9, 3, 18],
        ])->mapWithKeys(function ($row) {
            [$name, $sku, $unit, $quantity, $minimum, $cost] = $row;
            $model = Ingredient::create(['name' => $name, 'sku' => $sku, 'unit' => $unit, 'quantity' => $quantity, 'minimum_quantity' => $minimum, 'average_unit_cost' => $cost]);
            return [$sku => $model];
        });

        foreach ($ingredients as $ingredient) {
            Lot::create(['ingredient_id' => $ingredient->id, 'reference' => 'LOT-'.$ingredient->sku.'-01', 'initial_quantity' => $ingredient->quantity, 'remaining_quantity' => $ingredient->quantity, 'unit_cost' => $ingredient->average_unit_cost, 'received_at' => now()->subDays(4), 'expires_at' => in_array($ingredient->sku, ['ING-TOM', 'ING-POU']) ? now()->addDays(5) : now()->addMonths(3), 'created_by' => $stockUser->id]);
            StockMovement::create(['ingredient_id' => $ingredient->id, 'type' => 'delivery', 'direction' => 'in', 'quantity' => $ingredient->quantity, 'quantity_before' => 0, 'quantity_after' => $ingredient->quantity, 'reason' => 'Stock initial de démonstration', 'created_by' => $stockUser->id]);
        }

        $tajine = Dish::create(['name' => 'Tajine poulet citron', 'price' => 68, 'description' => 'Poulet mijoté, légumes et épices maison.']);
        $tajineRecipe = $tajine->recipe()->create(['instructions' => 'Faire revenir les oignons, ajouter le poulet et les légumes, puis mijoter.', 'preparation_minutes' => 45]);
        $tajineRecipe->ingredients()->attach([$ingredients['ING-POU']->id => ['quantity' => .25], $ingredients['ING-TOM']->id => ['quantity' => .12], $ingredients['ING-OIG']->id => ['quantity' => .08], $ingredients['ING-CAR']->id => ['quantity' => .1], $ingredients['ING-HUI']->id => ['quantity' => .02]]);

        $couscous = Dish::create(['name' => 'Couscous légumes', 'price' => 55, 'description' => 'Semoule fine et légumes de saison.']);
        $couscousRecipe = $couscous->recipe()->create(['instructions' => 'Cuire la semoule à la vapeur et préparer le bouillon de légumes.', 'preparation_minutes' => 55]);
        $couscousRecipe->ingredients()->attach([$ingredients['ING-SEM']->id => ['quantity' => .18], $ingredients['ING-CAR']->id => ['quantity' => .12], $ingredients['ING-OIG']->id => ['quantity' => .06], $ingredients['ING-POI']->id => ['quantity' => .07]]);

        for ($i = 6; $i >= 0; $i--) {
            $sale = Sale::create(['reference' => 'DEMO-'.now()->subDays($i)->format('Ymd'), 'sold_at' => now()->subDays($i)->setTime(13, 15), 'total' => 68 + ($i % 3) * 55, 'source' => 'manual', 'created_by' => $stockUser->id]);
            $sale->lines()->create(['dish_id' => $tajine->id, 'quantity' => 1, 'unit_price' => 68, 'subtotal' => 68]);
            if ($i % 3) $sale->lines()->create(['dish_id' => $couscous->id, 'quantity' => $i % 3, 'unit_price' => 55, 'subtotal' => ($i % 3) * 55]);
        }

        $incident = Incident::create(['ingredient_id' => $ingredients['ING-TOM']->id, 'type' => 'tombe', 'quantity' => .5, 'reason' => 'Cagette renversée pendant la mise en place', 'occurred_at' => now()->subDay(), 'created_by' => $stockUser->id]);
        StockMovement::create(['ingredient_id' => $ingredients['ING-TOM']->id, 'type' => 'incident', 'direction' => 'out', 'quantity' => .5, 'quantity_before' => 3.5, 'quantity_after' => 3, 'reason' => 'Cagette renversée pendant la mise en place', 'source_type' => $incident->getMorphClass(), 'source_id' => $incident->id, 'created_by' => $stockUser->id]);

        Alert::create(['ingredient_id' => $ingredients['ING-TOM']->id, 'type' => 'low_stock', 'message' => 'Stock faible : Tomate (3 kg, seuil 5)', 'status' => 'active']);
        Alert::create(['ingredient_id' => $ingredients['ING-FAR']->id, 'type' => 'low_stock', 'message' => 'Stock faible : Farine (10 kg, seuil 10)', 'status' => 'active']);
    }
}
