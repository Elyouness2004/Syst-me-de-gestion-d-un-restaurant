<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\Ingredient;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class IncidentController extends Controller
{
    public function index(): View
    {
        return view('incidents.index', ['incidents' => Incident::with('ingredient', 'creator')->latest('occurred_at')->paginate(12), 'ingredients' => Ingredient::where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request, StockService $stock): RedirectResponse
    {
        $data = $request->validate(['ingredient_id' => ['required', 'exists:ingredients,id'], 'type' => ['required', 'in:brule,tombe,perime,casse,autre'], 'quantity' => ['required', 'numeric', 'gt:0'], 'reason' => ['required', 'string', 'max:1000'], 'occurred_at' => ['required', 'date', 'before_or_equal:now']]);
        DB::transaction(function () use ($data, $request, $stock) {
            $incident = Incident::create($data + ['created_by' => $request->user()->id]);
            $stock->remove($incident->ingredient, (float) $data['quantity'], 'incident', "Incident {$data['type']} : {$data['reason']}", $incident, $request->user()->id);
        });
        return back()->with('success', 'Incident déclaré et stock corrigé.');
    }
}
