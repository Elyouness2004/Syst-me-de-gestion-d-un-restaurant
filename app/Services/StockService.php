<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Ingredient;
use App\Models\Lot;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function add(Ingredient $ingredient, float $quantity, string $type, string $reason, ?Model $source, int $userId): void
    {
        $ingredient = Ingredient::query()->lockForUpdate()->findOrFail($ingredient->id);
        $before = (float) $ingredient->quantity;
        $after = $before + $quantity;
        $ingredient->update(['quantity' => $after]);
        $this->movement($ingredient, $type, 'in', $quantity, $before, $after, $reason, $source, $userId);
    }

    public function remove(Ingredient $ingredient, float $quantity, string $type, string $reason, ?Model $source, int $userId): void
    {
        $ingredient = Ingredient::query()->lockForUpdate()->findOrFail($ingredient->id);
        $before = (float) $ingredient->quantity;
        if ($quantity <= 0 || $before < $quantity) {
            throw ValidationException::withMessages(['quantity' => "Stock insuffisant pour {$ingredient->name} ({$before} {$ingredient->unit} disponible)."]);
        }

        $remaining = $quantity;
        $lots = $ingredient->lots()->where('remaining_quantity', '>', 0)->orderByRaw('expires_at IS NULL, expires_at ASC')->orderBy('received_at')->lockForUpdate()->get();
        foreach ($lots as $lot) {
            $taken = min($remaining, (float) $lot->remaining_quantity);
            $lot->decrement('remaining_quantity', $taken);
            $remaining -= $taken;
            if ($remaining <= 0.0001) break;
        }

        $after = $before - $quantity;
        $ingredient->update(['quantity' => $after]);
        $this->movement($ingredient, $type, 'out', $quantity, $before, $after, $reason, $source, $userId);
    }

    public function adjust(Ingredient $ingredient, float $physical, Model $source, int $userId): void
    {
        $ingredient = Ingredient::query()->lockForUpdate()->findOrFail($ingredient->id);
        $before = (float) $ingredient->quantity;
        $difference = $physical - $before;
        $ingredient->update(['quantity' => $physical]);

        if ($difference > 0) {
            Lot::create([
                'ingredient_id' => $ingredient->id, 'reference' => 'INV-'.$source->getKey().'-'.$ingredient->id,
                'initial_quantity' => $difference, 'remaining_quantity' => $difference, 'unit_cost' => $ingredient->average_unit_cost,
                'received_at' => now()->toDateString(), 'expires_at' => null, 'created_by' => $userId,
            ]);
        } elseif ($difference < 0) {
            $toRemove = abs($difference);
            foreach ($ingredient->lots()->where('remaining_quantity', '>', 0)->orderByRaw('expires_at IS NULL, expires_at ASC')->lockForUpdate()->get() as $lot) {
                $taken = min($toRemove, (float) $lot->remaining_quantity);
                $lot->decrement('remaining_quantity', $taken);
                $toRemove -= $taken;
                if ($toRemove <= 0.0001) break;
            }
        }

        $this->movement($ingredient, 'inventory', 'adjustment', abs($difference), $before, $physical, 'Ajustement après inventaire physique', $source, $userId);
    }

    private function movement(Ingredient $ingredient, string $type, string $direction, float $quantity, float $before, float $after, string $reason, ?Model $source, int $userId): void
    {
        StockMovement::create([
            'ingredient_id' => $ingredient->id, 'type' => $type, 'direction' => $direction,
            'quantity' => $quantity, 'quantity_before' => $before, 'quantity_after' => $after,
            'reason' => $reason, 'source_type' => $source?->getMorphClass(), 'source_id' => $source?->getKey(), 'created_by' => $userId,
        ]);
        $this->refreshIngredientAlerts($ingredient->fresh());
    }

    public function refreshAlerts(): void
    {
        Ingredient::query()->where('is_active', true)->each(fn (Ingredient $ingredient) => $this->refreshIngredientAlerts($ingredient));

        $qualifyingLots = Lot::query()->where('remaining_quantity', '>', 0)->whereNotNull('expires_at')->whereDate('expires_at', '<=', now()->addDays(7))->get();
        foreach ($qualifyingLots as $lot) {
            $alert = Alert::query()->where('ingredient_id', $lot->ingredient_id)->where('lot_id', $lot->id)->where('type', 'expiry')->whereIn('status', ['active', 'read'])->first();
            if (!$alert) Alert::create(['ingredient_id' => $lot->ingredient_id, 'lot_id' => $lot->id, 'type' => 'expiry', 'message' => "Le lot {$lot->reference} de {$lot->ingredient->name} expire le {$lot->expires_at->format('d/m/Y')}", 'status' => 'active']);
        }
        Alert::query()->where('type', 'expiry')->whereIn('status', ['active', 'read'])->whereNotIn('lot_id', $qualifyingLots->pluck('id'))->update(['status' => 'resolved', 'resolved_at' => now()]);
    }

    private function refreshIngredientAlerts(Ingredient $ingredient): void
    {
        $open = Alert::query()->where('ingredient_id', $ingredient->id)->where('type', 'low_stock')->whereIn('status', ['active', 'read']);
        if ((float) $ingredient->quantity <= (float) $ingredient->minimum_quantity) {
            if (!(clone $open)->exists()) Alert::create(['ingredient_id' => $ingredient->id, 'type' => 'low_stock', 'message' => "Stock faible : {$ingredient->name} ({$ingredient->quantity} {$ingredient->unit}, seuil {$ingredient->minimum_quantity})", 'status' => 'active']);
        } else {
            $open->update(['status' => 'resolved', 'resolved_at' => now()]);
        }
    }
}
