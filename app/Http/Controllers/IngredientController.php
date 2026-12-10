<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IngredientController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:120'], 'expires_before' => ['nullable', 'date']]);
        $ingredients = Ingredient::query()
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($x) => $x->where('name', 'like', "%{$term}%")->orWhere('sku', 'like', "%{$term}%")))
            ->when($filters['expires_before'] ?? null, fn ($q, $date) => $q->where(function ($ingredients) use ($date) {
                $ingredients->whereHas('lots', fn ($lots) => $lots->where('remaining_quantity', '>', 0)->whereNotNull('expires_at')->whereDate('expires_at', '<=', $date))
                    ->orWhere(fn ($fallback) => $fallback->whereDoesntHave('lots', fn ($lots) => $lots->where('remaining_quantity', '>', 0)->whereNotNull('expires_at'))
                        ->whereDate('expiration_date', '<=', $date));
            }))
            ->withMin(['lots as next_expiration' => fn ($lots) => $lots->where('remaining_quantity', '>', 0)->whereNotNull('expires_at')], 'expires_at')
            ->withExists(['lots', 'movements', 'recipes', 'incidents', 'inventoryLines'])
            ->orderBy('name')->paginate(12)->withQueryString();
        return view('ingredients.index', compact('ingredients'));
    }

    public function store(Request $request): RedirectResponse
    {
        Ingredient::create($this->validated($request));
        return back()->with('success', 'Ingrédient ajouté avec succès.');
    }

    public function update(Request $request, Ingredient $ingredient): RedirectResponse
    {
        $ingredient->update($this->validated($request, $ingredient));
        return back()->with('success', 'Ingrédient mis à jour.');
    }

    public function destroy(Ingredient $ingredient): RedirectResponse
    {
        $ingredient->update(['is_active' => false]);
        return back()->with('success', 'Ingrédient archivé sans supprimer son historique.');
    }

    public function deletePermanently(Ingredient $ingredient): RedirectResponse
    {
        if ($ingredient->hasDeletionDependencies()) {
            return back()->withErrors(['ingredient' => "Impossible de supprimer {$ingredient->name} : cet ingrédient possède du stock ou un historique. Utilisez Archiver pour conserver les données du restaurant."]);
        }

        try {
            $ingredient->delete();
        } catch (QueryException) {
            return back()->withErrors(['ingredient' => "Impossible de supprimer {$ingredient->name} : cet ingrédient est encore utilisé. Utilisez Archiver."]);
        }

        return back()->with('success', 'Ingrédient supprimé définitivement.');
    }

    private function validated(Request $request, ?Ingredient $ingredient = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:ingredients,name,'.($ingredient?->id ?? 'NULL')],
            'sku' => ['required', 'string', 'max:40', 'unique:ingredients,sku,'.($ingredient?->id ?? 'NULL')],
            'unit' => ['required', 'in:kg,g,l,cl,unite'],
            'minimum_quantity' => ['required', 'numeric', 'min:0'],
            'average_unit_cost' => ['required', 'numeric', 'min:0'],
            'expiration_date' => [$ingredient ? 'nullable' : 'required', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]) + ['is_active' => $request->boolean('is_active', true)];
    }
}
