
<x-layouts.app title="Rapports" subtitle="Consultation et export des données du restaurant">

    {{-- Filtre de période --}}
    <form class="toolbar card" style="padding: 14px" method="GET"
          action="{{ route('reports.index') }}">

        <div class="field">
            <label>Du</label>
            <input
                class="input"
                type="date"
                name="from"
                value="{{ $from->format('Y-m-d') }}"
            >
        </div>

        <div class="field">
            <label>Au</label>
            <input
                class="input"
                type="date"
                name="to"
                value="{{ $to->format('Y-m-d') }}"
            >
        </div>

        <button class="btn btn-primary" style="margin-top: 20px">
            Filtrer
        </button>

        <a href="{{ route('reports.index') }}"
           class="btn btn-secondary"
           style="margin-top: 20px">
            Réinitialiser
        </a>

    </form>


    {{-- Rapport des ventes --}}
    <section class="card report-section">

        <div class="card-head">
            <h2>Rapport des ventes</h2>

            <a class="btn btn-secondary"
            href="{{ route('reports.export.csv', ['type' => 'sales', 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}">
                <i data-lucide="file-spreadsheet"></i>
                Exporter Excel
            </a>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Numéro</th>
                        <th>Date</th>
                        <th>Plats vendus</th>
                        <th>Montant total</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($sales as $sale)
                        <tr>
                            <td>V-{{ $sale->id }}</td>

                            <td>
                                {{ \Carbon\Carbon::parse($sale->sold_at)->format('d/m/Y H:i') }}
                            </td>

                            <td>
                                @forelse($sale->dish_details as $dish)
                                    <div>
                                        {{ $dish->dish_name }}
                                        <strong>× {{ $dish->quantity }}</strong>
                                    </div>
                                @empty
                                    <span class="muted">Aucun plat</span>
                                @endforelse
                            </td>

                            <td>
                                {{ number_format($sale->total, 2, ',', ' ') }} DH
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="empty">Aucune vente sur cette période.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $sales->links() }}
        </div>

    </section>


    <br>

    {{-- Rapport des livraisons --}}
    <section class="card report-section">

        <div class="card-head">
            <h2>Rapport des livraisons</h2>

            <a class="btn btn-secondary"
               href="{{ route('reports.export.csv', ['type' => 'deliveries', 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}">
                <i data-lucide="file-spreadsheet"></i>
                Exporter Excel
            </a>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Date réception</th>
                        <th>Ingrédient</th>
                        <th>Quantité reçue</th>
                        <th>Quantité restante</th>
                        <th>Coût unitaire</th>
                        <th>Enregistré par</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($deliveries as $lot)
                        <tr>
                            <td>{{ $lot->reference }}</td>
                            <td>{{ $lot->received_at->format('d/m/Y') }}</td>
                            <td>{{ $lot->ingredient->name }}</td>
                            <td>
                                {{ number_format($lot->initial_quantity, 3, ',', ' ') }}
                                {{ $lot->ingredient->unit }}
                            </td>
                            <td>
                                {{ number_format($lot->remaining_quantity, 3, ',', ' ') }}
                                {{ $lot->ingredient->unit }}
                            </td>
                            <td>{{ number_format($lot->unit_cost, 2, ',', ' ') }} DH</td>
                            <td>{{ $lot->creator->name }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty">Aucune livraison sur cette période.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $deliveries->links() }}
        </div>

    </section>

    <br>

    {{-- Rapport des mouvements de stock --}}
    <section class="card report-section">

        <div class="card-head">
            <h2>Rapport des mouvements de stock</h2>

            <a class="btn btn-secondary"
               href="{{ route('reports.export.csv', ['type' => 'movements', 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}">
                <i data-lucide="file-spreadsheet"></i>
                Exporter Excel
            </a>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Ingrédient</th>
                        <th>Direction</th>
                        <th>Type</th>
                        <th>Quantité</th>
                        <th>Motif</th>
                        <th>Utilisateur</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($movements as $movement)
                        <tr>
                            <td>{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $movement->ingredient->name }}</td>

                            <td>
                                @if($movement->direction === 'in')
                                    <span class="badge badge-green">Entrée</span>
                                @else
                                    <span class="badge badge-amber">Sortie</span>
                                @endif
                            </td>

                            <td>{{ $movement->type }}</td>

                            <td>
                                {{ number_format($movement->quantity, 3, ',', ' ') }}
                                {{ $movement->ingredient->unit }}
                            </td>

                            <td>{{ $movement->reason }}</td>
                            <td>{{ $movement->creator->name }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty">Aucun mouvement sur cette période.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $movements->links() }}
        </div>

    </section>

    <br>

    {{-- Rapport des alertes --}}
    <section class="card report-section">

        <div class="card-head">
            <h2>Rapport des alertes</h2>

            <a class="btn btn-secondary"
               href="{{ route('reports.export.csv', ['type' => 'alerts', 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}">
                <i data-lucide="file-spreadsheet"></i>
                Exporter Excel
            </a>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Ingrédient</th>
                        <th>Type</th>
                        <th>Message</th>
                        <th>Statut</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($alerts as $alert)
                        <tr>
                            <td>{{ $alert->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $alert->ingredient->name }}</td>

                            <td>
                                {{ $alert->type === 'low_stock' ? 'Stock faible' : 'Péremption proche' }}
                            </td>

                            <td>{{ $alert->message }}</td>

                            <td>
                                @if($alert->status === 'active')
                                    <span class="badge badge-amber">Active</span>
                                @elseif($alert->status === 'read')
                                    <span class="badge">Lue</span>
                                @else
                                    <span class="badge badge-green">Résolue</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="empty">Aucune alerte sur cette période.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $alerts->links() }}
        </div>

    </section>

    {{-- Styles spécifiques à l'impression --}}
    <style>
        @media print {
            body {
                background: white !important;
            }

            nav, aside, header, .toolbar,
            .pagination, .card-head a {
                display: none !important;
            }

            .report-section {
                break-inside: avoid;
                margin-bottom: 20px;
                box-shadow: none !important;
            }

            .table-wrap {
                overflow: visible !important;
            }

            .data-table {
                width: 100%;
                font-size: 10px;
            }
        }
    </style>

</x-layouts.app>
