<?php

namespace App\Http\Controllers;

use App\Models\Dish;
use App\Models\Ingredient;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RecipeController extends Controller
{
    public function index(): View
    {
        return view('recipes.index', ['recipes' => Recipe::with('dish', 'ingredients')->latest()->paginate(9), 'ingredients' => Ingredient::where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data) {
            $dish = Dish::create(['name' => $data['name'], 'price' => $data['price'], 'description' => $data['description'] ?? null]);
            $recipe = $dish->recipe()->create(['instructions' => $data['instructions'] ?? null, 'preparation_minutes' => $data['preparation_minutes']]);
            $recipe->ingredients()->sync($this->ingredientsPayload($data));
        });
        return back()->with('success', 'Recette et plat créés.');
    }

    public function update(Request $request, Recipe $recipe): RedirectResponse
    {
        $data = $this->validated($request, $recipe);
        DB::transaction(function () use ($data, $recipe) {
            $recipe->dish->update(['name' => $data['name'], 'price' => $data['price'], 'description' => $data['description'] ?? null, 'is_active' => true]);
            $recipe->update(['instructions' => $data['instructions'] ?? null, 'preparation_minutes' => $data['preparation_minutes']]);
            $recipe->ingredients()->sync($this->ingredientsPayload($data));
        });
        return back()->with('success', 'Recette mise à jour.');
    }

    public function destroy(Recipe $recipe): RedirectResponse
    {
        $recipe->dish->update(['is_active' => false]);
        return back()->with('success', 'Recette archivée.');
    }

    private function validated(Request $request, ?Recipe $recipe = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:dishes,name,'.($recipe?->dish_id ?? 'NULL')],
            'price' => ['required', 'numeric', 'min:0'], 'description' => ['nullable', 'string', 'max:1000'],
            'instructions' => ['nullable', 'string', 'max:3000'], 'preparation_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'ingredient_ids' => ['required', 'array', 'min:1'], 'ingredient_ids.*' => ['required', 'distinct', 'exists:ingredients,id'],
            'ingredient_quantities' => ['required', 'array'], 'ingredient_quantities.*' => ['required', 'numeric', 'gt:0'],
        ]);
        if (count($data['ingredient_ids']) !== count($data['ingredient_quantities'])) throw ValidationException::withMessages(['ingredient_quantities' => 'Chaque ingrédient doit avoir une quantité.']);
        return $data;
    }

    private function ingredientsPayload(array $data): array
    {
        $payload = [];
        foreach ($data['ingredient_ids'] as $index => $id) $payload[$id] = ['quantity' => $data['ingredient_quantities'][$index]];
        return $payload;
    }
}
