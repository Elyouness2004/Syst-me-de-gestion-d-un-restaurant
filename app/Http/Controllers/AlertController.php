<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AlertController extends Controller
{
    public function index(StockService $stock): View { $stock->refreshAlerts(); return view('alerts.index', ['alerts' => Alert::with('ingredient', 'lot')->latest()->paginate(15)]); }
    public function read(Alert $alert): RedirectResponse { if ($alert->status === 'active') $alert->update(['status' => 'read']); return back()->with('success', 'Alerte marquée comme lue.'); }
}
