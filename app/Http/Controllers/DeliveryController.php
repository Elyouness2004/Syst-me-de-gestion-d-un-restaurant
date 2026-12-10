<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Lot;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DeliveryController extends Controller
{
    public function index(): View
    {
        return view('deliveries.index', ['lots' => Lot::with('ingredient', 'creator')->latest('received_at')->paginate(12), 'ingredients' => Ingredient::where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'ingredient_id' => ['required', 'exists:ingredients,id'], 'reference' => ['required', 'string', 'max:80'],
            'quantity' => ['required', 'numeric', 'gt:0'], 'unit_cost' => ['required', 'numeric', 'min:0'],
            'received_at' => ['required', 'date', 'before_or_equal:today'], 'expires_at' => ['nullable', 'date', 'after:received_at'],
        ]);
        DB::transaction(function () use ($data, $stock, $request) {
            $ingredient = Ingredient::findOrFail($data['ingredient_id']);
            $lot = Lot::create(['ingredient_id' => $ingredient->id, 'reference' => $data['reference'], 'initial_quantity' => $data['quantity'], 'remaining_quantity' => $data['quantity'], 'unit_cost' => $data['unit_cost'], 'received_at' => $data['received_at'], 'expires_at' => $data['expires_at'] ?? null, 'created_by' => $request->user()->id]);
            $stock->add($ingredient, (float) $data['quantity'], 'delivery', "Livraison du lot {$lot->reference}", $lot, $request->user()->id);
            $totalQty = (float) $ingredient->lots()->sum('initial_quantity');
            $weightedCost = $totalQty > 0 ? (float) $ingredient->lots()->selectRaw('SUM(initial_quantity * unit_cost) total')->value('total') / $totalQty : 0;
            $ingredient->update(['average_unit_cost' => $weightedCost]);
        });
        return back()->with('success', 'Livraison enregistrée et stock actualisé.');
    }
}
