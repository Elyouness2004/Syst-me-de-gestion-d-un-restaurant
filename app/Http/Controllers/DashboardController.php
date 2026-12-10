<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Ingredient;
use App\Models\Incident;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(StockService $stock): View
    {
        // Actualisation des alertes
        $stock->refreshAlerts();

        // Indicateurs principaux
        $salesToday = Sale::whereDate('sold_at', today())->sum('total');

        $salesMonth = Sale::whereBetween('sold_at', [
            now()->startOfMonth(),
            now()->endOfMonth()
        ])->sum('total');

        $stockValue = Ingredient::selectRaw(
            'SUM(quantity * average_unit_cost) total'
        )->value('total') ?? 0;

        $lowStockCount = Ingredient::whereColumn(
            'quantity',
            '<=',
            'minimum_quantity'
        )->where('is_active', true)->count();

        $lossMonth = Incident::whereBetween('occurred_at', [
            now()->startOfMonth(),
            now()->endOfMonth()
        ])->sum('quantity');

        // Évolution des ventes sur les 7 derniers jours
        $trend = Sale::selectRaw(
            'DATE(sold_at) day, SUM(total) total'
        )
            ->where('sold_at', '>=', now()->subDays(6)->startOfDay())
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        // Plats les plus vendus sur les 30 derniers jours
        $topDishes = DB::table('sale_lines')
            ->join('sales', 'sales.id', '=', 'sale_lines.sale_id')
            ->join('dishes', 'dishes.id', '=', 'sale_lines.dish_id')
            ->where('sales.sold_at', '>=', now()->subDays(30)->startOfDay())
            ->selectRaw(
                'dishes.name,
                SUM(sale_lines.quantity) quantity,
                SUM(sale_lines.subtotal) revenue'
            )
            ->groupBy('dishes.id', 'dishes.name')
            ->orderByDesc('quantity')
            ->limit(5)
            ->get();

        // Consommation des ingrédients sur les 30 derniers jours
        $consumption = StockMovement::with('ingredient')
            ->where('created_at', '>=', now()->subDays(30)->startOfDay())
            ->where('direction', 'out')
            ->selectRaw('ingredient_id, SUM(quantity) quantity')
            ->groupBy('ingredient_id')
            ->orderByDesc('quantity')
            ->limit(8)
            ->get();

        // Suggestions d'achat selon la consommation des 28 derniers jours
        $suggestions = Ingredient::where('is_active', true)
            ->get()
            ->map(function ($ingredient) {
                $used = StockMovement::where('ingredient_id', $ingredient->id)
                    ->where('direction', 'out')
                    ->where('created_at', '>=', now()->subDays(28))
                    ->sum('quantity');

                $weeklyAverage = (float) $used / 4;

                $need = max(
                    0,
                    round(
                        $weeklyAverage * 2
                        + (float) $ingredient->minimum_quantity
                        - (float) $ingredient->quantity,
                        3
                    )
                );

                return [
                    'ingredient' => $ingredient,
                    'weekly_average' => $weeklyAverage,
                    'need' => $need
                ];
            })
            ->filter(fn ($row) => $row['need'] > 0)
            ->sortByDesc('need')
            ->take(5)
            ->values();

        // Alertes prioritaires
        $alerts = Alert::with('ingredient', 'lot')
            ->whereIn('status', ['active', 'read'])
            ->latest()
            ->take(6)
            ->get();

        // Derniers mouvements de stock
        $movements = StockMovement::with('ingredient', 'creator')
            ->latest()
            ->take(7)
            ->get();

        return view('dashboard', compact(
            'salesToday',
            'salesMonth',
            'stockValue',
            'alerts',
            'lowStockCount',
            'lossMonth',
            'movements',
            'trend',
            'topDishes',
            'consumption',
            'suggestions'
        ));
    }
}
