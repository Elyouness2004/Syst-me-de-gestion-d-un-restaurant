<?php

namespace App\Http\Controllers;

use App\Models\Dish;
use App\Models\Sale;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(): View
    {
        return view('sales.index', ['sales' => Sale::with('lines.dish', 'creator')->latest('sold_at')->paginate(10), 'dishes' => Dish::with('recipe.ingredients')->where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:80', 'unique:sales,reference'], 'sold_at' => ['required', 'date', 'before_or_equal:now'],
            'dish_ids' => ['required', 'array', 'min:1'], 'dish_ids.*' => ['required', 'distinct', 'exists:dishes,id'],
            'quantities' => ['required', 'array'], 'quantities.*' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);
        if (count($data['dish_ids']) !== count($data['quantities'])) throw ValidationException::withMessages(['quantities' => 'Chaque plat doit avoir une quantité.']);
        $lines = collect($data['dish_ids'])->map(fn ($id, $i) => ['dish_id' => (int) $id, 'quantity' => (int) $data['quantities'][$i]])->all();
        $this->createSale($data['reference'], $data['sold_at'], $lines, 'manual', $request->user()->id, $stock);
        return back()->with('success', 'Vente enregistrée. Les ingrédients ont été déduits automatiquement.');
    }

    public function import(Request $request, StockService $stock): RedirectResponse
    {
        $request->validate(['csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);
        $handle = fopen($request->file('csv')->getRealPath(), 'r');
        $header = array_map(fn ($v) => strtolower(trim($v)), fgetcsv($handle, 0, ';') ?: []);
        if ($header !== ['reference', 'date', 'plat', 'quantite']) throw ValidationException::withMessages(['csv' => 'En-tête attendu : reference;date;plat;quantite']);
        $groups = [];
        $lineNo = 1;
        while (($row = fgetcsv($handle, 0, ';')) !== false) {
            $lineNo++;
            if (count($row) !== 4) throw ValidationException::withMessages(['csv' => "Ligne {$lineNo} invalide."]);
            [$reference, $date, $dishName, $quantity] = array_map('trim', $row);
            $dish = Dish::where('name', $dishName)->where('is_active', true)->first();
            if (!$dish || !ctype_digit($quantity) || (int) $quantity < 1) throw ValidationException::withMessages(['csv' => "Ligne {$lineNo} : plat ou quantité invalide."]);
            $groups[$reference]['date'] = $date;
            $groups[$reference]['lines'][] = ['dish_id' => $dish->id, 'quantity' => (int) $quantity];
        }
        fclose($handle);

        DB::transaction(function () use ($groups, $request, $stock) {
            foreach ($groups as $reference => $group) {
                if (Sale::where('reference', $reference)->exists()) throw ValidationException::withMessages(['csv' => "La vente {$reference} existe déjà. Import annulé pour éviter un doublon."]);
                $this->createSale($reference, $group['date'], $group['lines'], 'csv', $request->user()->id, $stock, false);
            }
        });
        return back()->with('success', count($groups).' vente(s) importée(s) avec succès.');
    }

    private function createSale(string $reference, string $date, array $lines, string $source, int $userId, StockService $stock, bool $transaction = true): void
    {
        $callback = function () use ($reference, $date, $lines, $source, $userId, $stock) {
            $dishes = Dish::with('recipe.ingredients')->whereIn('id', collect($lines)->pluck('dish_id'))->get()->keyBy('id');
            $needs = [];
            $total = 0;
            foreach ($lines as $line) {
                $dish = $dishes[$line['dish_id']] ?? null;
                if (!$dish?->recipe) throw ValidationException::withMessages(['dish_ids' => 'Chaque plat vendu doit avoir une recette.']);
                $total += (float) $dish->price * $line['quantity'];
                foreach ($dish->recipe->ingredients as $ingredient) $needs[$ingredient->id] = ($needs[$ingredient->id] ?? 0) + ((float) $ingredient->pivot->quantity * $line['quantity']);
            }
            foreach ($needs as $ingredientId => $needed) {
                $ingredient = \App\Models\Ingredient::lockForUpdate()->findOrFail($ingredientId);
                if ((float) $ingredient->quantity < $needed) throw ValidationException::withMessages(['quantities' => "Stock insuffisant pour {$ingredient->name} : {$needed} {$ingredient->unit} requis."]);
            }
            $sale = Sale::create(['reference' => $reference, 'sold_at' => $date, 'total' => $total, 'source' => $source, 'created_by' => $userId]);
            foreach ($lines as $line) {
                $dish = $dishes[$line['dish_id']];
                $sale->lines()->create(['dish_id' => $dish->id, 'quantity' => $line['quantity'], 'unit_price' => $dish->price, 'subtotal' => (float) $dish->price * $line['quantity']]);
            }
            foreach ($needs as $ingredientId => $needed) $stock->remove(\App\Models\Ingredient::findOrFail($ingredientId), $needed, 'sale', "Consommation vente {$reference}", $sale, $userId);
        };
        $transaction ? DB::transaction($callback) : $callback();
    }
}
