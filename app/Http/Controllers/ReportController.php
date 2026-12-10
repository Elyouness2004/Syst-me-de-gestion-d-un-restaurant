<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Lot;
use App\Models\Sale;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
        
    public function index(Request $request): View
    {
        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);

        $from = $request->date('from')?->startOfDay()
            ?? now()->subDays(30)->startOfDay();

        $to = $request->date('to')?->endOfDay()
            ?? now()->endOfDay();

        // Rapport des ventes
        $sales = Sale::whereBetween('sold_at', [$from, $to])
            ->latest('sold_at')
            ->paginate(10, ['*'], 'sales_page')
            ->withQueryString();

        // Récupération des plats et quantités de chaque vente
        $saleLines = DB::table('sale_lines')
            ->join('dishes', 'dishes.id', '=', 'sale_lines.dish_id')
            ->whereIn('sale_lines.sale_id', $sales->getCollection()->pluck('id'))
            ->select(
                'sale_lines.sale_id',
                'dishes.name as dish_name',
                'sale_lines.quantity'
            )
            ->get()
            ->groupBy('sale_id');

        $sales->getCollection()->transform(function ($sale) use ($saleLines) {
            $sale->dish_details = $saleLines->get($sale->id, collect());
            return $sale;
        });

        // Rapport des livraisons
        $deliveries = Lot::with(['ingredient', 'creator'])
            ->whereBetween('received_at', [
                $from->toDateString(),
                $to->toDateString()
            ])
            ->latest('received_at')
            ->paginate(10, ['*'], 'deliveries_page')
            ->withQueryString();

        // Rapport des mouvements de stock
        $movements = StockMovement::with(['ingredient', 'creator'])
            ->whereBetween('created_at', [$from, $to])
            ->latest()
            ->paginate(10, ['*'], 'movements_page')
            ->withQueryString();

        // Rapport des alertes
        $alerts = Alert::with(['ingredient', 'lot'])
            ->whereBetween('created_at', [$from, $to])
            ->latest()
            ->paginate(10, ['*'], 'alerts_page')
            ->withQueryString();

        return view('reports.index', compact(
            'from',
            'to',
            'sales',
            'deliveries',
            'movements',
            'alerts'
        ));
    }

    /**
     * Exporter un rapport au format CSV (compatible Excel).
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $request->validate([
            'type' => 'required|in:sales,deliveries,movements,alerts',
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);

        $from = $request->date('from')?->startOfDay()
            ?? now()->subDays(30)->startOfDay();

        $to = $request->date('to')?->endOfDay()
            ?? now()->endOfDay();

        $type = $request->input('type');

        $filename = 'rapport-' . $type . '-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($type, $from, $to) {

            $handle = fopen('php://output', 'w');

            // BOM UTF-8 pour une meilleure compatibilité avec Excel
            fwrite($handle, "\xEF\xBB\xBF");

            // Séparateur point-virgule
            $write = function ($row) use ($handle) {
                fputcsv($handle, $row, ';');
            };

            if ($type === 'sales') {

            $write(['Numéro', 'Date', 'Plats vendus', 'Montant total (DH)']);

            Sale::whereBetween('sold_at', [$from, $to])
                ->orderBy('sold_at')
                ->each(function ($sale) use ($write) {

                    $dishes = DB::table('sale_lines')
                        ->join('dishes', 'dishes.id', '=', 'sale_lines.dish_id')
                        ->where('sale_lines.sale_id', $sale->id)
                        ->select('dishes.name', 'sale_lines.quantity')
                        ->get()
                        ->map(fn ($dish) => $dish->name . ' × ' . $dish->quantity)
                        ->implode(', ');

                    $write([
                        'V-' . $sale->id,
                        $sale->sold_at
                            ? \Carbon\Carbon::parse($sale->sold_at)->format('d/m/Y H:i')
                            : '',
                        $dishes,
                        $sale->total
                    ]);
                });


            } elseif ($type === 'deliveries') {

                $write([
                    'Référence',
                    'Date de réception',
                    'Ingrédient',
                    'Quantité reçue',
                    'Quantité restante',
                    'Coût unitaire (DH)',
                    'Utilisateur'
                ]);

                Lot::with(['ingredient', 'creator'])
                    ->whereBetween('received_at', [
                        $from->toDateString(),
                        $to->toDateString()
                    ])
                    ->orderBy('received_at')
                    ->each(function ($lot) use ($write) {
                        $write([
                            $lot->reference,
                            $lot->received_at,
                            $lot->ingredient?->name,
                            $lot->initial_quantity,
                            $lot->remaining_quantity,
                            $lot->unit_cost,
                            $lot->creator?->name
                        ]);
                    });

            } elseif ($type === 'movements') {

                $write([
                    'Date',
                    'Ingrédient',
                    'Direction',
                    'Type',
                    'Quantité',
                    'Motif',
                    'Utilisateur'
                ]);

                StockMovement::with(['ingredient', 'creator'])
                    ->whereBetween('created_at', [$from, $to])
                    ->orderBy('created_at')
                    ->each(function ($movement) use ($write) {
                        $write([
                            $movement->created_at,
                            $movement->ingredient?->name,
                            $movement->direction,
                            $movement->type,
                            $movement->quantity,
                            $movement->reason,
                            $movement->creator?->name
                        ]);
                    });

            } elseif ($type === 'alerts') {

                $write([
                    'Date',
                    'Ingrédient',
                    'Type',
                    'Message',
                    'Statut'
                ]);

                Alert::with(['ingredient', 'lot'])
                    ->whereBetween('created_at', [$from, $to])
                    ->orderBy('created_at')
                    ->each(function ($alert) use ($write) {
                        $write([
                            $alert->created_at,
                            $alert->ingredient?->name,
                            $alert->type,
                            $alert->message,
                            $alert->status
                        ]);
                    });
            }

            fclose($handle);

        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
