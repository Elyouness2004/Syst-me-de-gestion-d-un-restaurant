<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Inventory;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(): View
    {
        return view('inventories.index', ['inventories' => Inventory::with('lines.ingredient', 'creator')->latest('inventory_date')->paginate(8), 'ingredients' => Ingredient::where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['inventory_date' => ['required', 'date', 'before_or_equal:today'], 'notes' => ['nullable', 'string', 'max:2000'], 'ingredient_ids' => ['required', 'array', 'min:1'], 'ingredient_ids.*' => ['distinct', 'exists:ingredients,id'], 'physical_quantities' => ['required', 'array'], 'physical_quantities.*' => ['required', 'numeric', 'min:0']]);
        if (count($data['ingredient_ids']) !== count($data['physical_quantities'])) throw ValidationException::withMessages(['physical_quantities' => 'Chaque ingrédient doit avoir une quantité physique.']);
        DB::transaction(function () use ($data, $request) {
            $inventory = Inventory::create(['inventory_date' => $data['inventory_date'], 'notes' => $data['notes'] ?? null, 'status' => 'draft', 'created_by' => $request->user()->id]);
            foreach ($data['ingredient_ids'] as $i => $id) {
                $ingredient = Ingredient::findOrFail($id);
                $physical = (float) $data['physical_quantities'][$i];
                $inventory->lines()->create(['ingredient_id' => $id, 'theoretical_quantity' => $ingredient->quantity, 'physical_quantity' => $physical, 'difference' => $physical - (float) $ingredient->quantity]);
            }
        });
        return back()->with('success', 'Inventaire enregistré en brouillon. Vérifiez les écarts avant validation.');
    }

    public function validateInventory(Request $request, Inventory $inventory, StockService $stock): RedirectResponse
    {
        abort_if($inventory->status === 'validated', 422, 'Cet inventaire est déjà validé.');
        DB::transaction(function () use ($inventory, $request, $stock) {
            foreach ($inventory->lines()->with('ingredient')->get() as $line) $stock->adjust($line->ingredient, (float) $line->physical_quantity, $inventory, $request->user()->id);
            $inventory->update(['status' => 'validated', 'validated_by' => $request->user()->id, 'validated_at' => now()]);
        });
        return back()->with('success', 'Inventaire validé et stocks ajustés.');
    }
}
