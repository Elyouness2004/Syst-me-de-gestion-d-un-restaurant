
<x-layouts.app title="Tableau de bord" subtitle="Un résumé clair de l'activité du restaurant">

    {{-- Indicateurs principaux --}}
    <div class="grid stats">

        <article class="stat">
            <div class="stat-label">Ventes aujourd'hui</div>
            <div class="stat-value">
                {{ number_format($salesToday, 2, ',', ' ') }} DH
            </div>
            <div class="stat-note">
                {{ number_format($salesMonth, 2, ',', ' ') }} DH ce mois
            </div>
        </article>

        <article class="stat">
            <div class="stat-label">Valeur du stock</div>
            <div class="stat-value">
                {{ number_format($stockValue, 2, ',', ' ') }} DH
            </div>
            <div class="stat-note">Estimation au coût moyen</div>
        </article>

        <article class="stat">
            <div class="stat-label">Stocks critiques</div>
            <div class="stat-value">{{ $lowStockCount }}</div>
            <div class="stat-note">À réapprovisionner</div>
        </article>

        <article class="stat">
            <div class="stat-label">Pertes ce mois</div>
            <div class="stat-value">
                {{ number_format($lossMonth, 3, ',', ' ') }}
            </div>
            <div class="stat-note">Toutes unités confondues</div>
        </article>

    </div>


    {{-- Évolution des ventes et alertes --}}
    <div class="grid content-2">

        <div class="grid">

            {{-- Graphique des ventes --}}
            <section class="card">
                <div class="card-head">
                    <h2>Chiffre d'affaires · 7 derniers jours</h2>
                </div>

                <div class="card-body">
                    @php
                        $max = max(1, (float) $trend->max('total'));
                    @endphp

                    <div class="chart">
                        @forelse($trend as $point)
                            <div class="bar-col">
                                <div
                                    class="bar"
                                    style="height: {{ max(3, ($point->total / $max) * 100) }}%"
                                    data-value="{{ number_format($point->total, 2, ',', ' ') }} DH">
                                </div>

                                <span class="bar-label">
                                    {{ \Carbon\Carbon::parse($point->day)->format('d/m') }}
                                </span>
                            </div>
                        @empty
                            <div class="empty">
                                <b>Aucune vente</b>
                                Les ventes apparaîtront ici.
                            </div>
                        @endforelse
                    </div>
                </div>
            </section>


            {{-- Plats les plus vendus --}}
            <section class="card">
                <div class="card-head">
                    <h2>Plats les plus vendus</h2>
                    <span class="tiny muted">30 derniers jours</span>
                </div>

                <div class="card-body">
                    @forelse($topDishes as $dish)
                        <div class="movement">
                            <span class="movement-sign">
                                {{ $loop->iteration }}
                            </span>

                            <div>
                                <strong>{{ $dish->name }}</strong>

                                <div class="tiny muted">
                                    {{ number_format($dish->revenue, 2, ',', ' ') }} DH de CA
                                </div>
                            </div>

                            <div class="movement-meta strong">
                                {{ $dish->quantity }} portions
                            </div>
                        </div>
                    @empty
                        <div class="empty">
                            <b>Aucune vente enregistrée</b>
                            Les plats vendus apparaîtront ici.
                        </div>
                    @endforelse
                </div>
            </section>


            {{-- Derniers mouvements de stock --}}
            <section class="card">
                <div class="card-head">
                    <h2>Derniers mouvements de stock</h2>

                    <a class="tiny strong" href="{{ route('ingredients.index') }}">
                        Voir le stock →
                    </a>
                </div>

                <div class="card-body" style="padding-top: 7px; padding-bottom: 7px">
                    @forelse($movements as $movement)
                        <div class="movement {{ $movement->direction === 'out' ? 'out' : '' }}">

                            <span class="movement-sign">
                                {{ $movement->direction === 'in' ? '+' : '−' }}
                            </span>

                            <div>
                                <strong>{{ $movement->ingredient->name }}</strong>

                                <div class="tiny muted">
                                    {{ $movement->reason }} · {{ $movement->creator->name }}
                                </div>
                            </div>

                            <div class="movement-meta">
                                <strong>
                                    {{ number_format($movement->quantity, 3, ',', ' ') }}
                                    {{ $movement->ingredient->unit }}
                                </strong>

                                <div class="tiny muted">
                                    {{ $movement->created_at->diffForHumans() }}
                                </div>
                            </div>

                        </div>
                    @empty
                        <div class="empty">
                            <b>Aucun mouvement</b>
                            Enregistrez une livraison pour commencer.
                        </div>
                    @endforelse
                </div>
            </section>

        </div>


        {{-- Alertes prioritaires --}}
        <section class="card">
            <div class="card-head">
                <h2>Alertes prioritaires</h2>

                <a class="tiny strong" href="{{ route('alerts.index') }}">
                    Tout afficher
                </a>
            </div>

            <div class="card-body">
                <div class="alert-list">

                    @forelse($alerts as $alert)
                        <div class="alert-item">
                            <span class="alert-dot"></span>

                            <div>
                                <strong>
                                    {{ $alert->type === 'low_stock' ? 'Stock faible' : 'Péremption proche' }}
                                </strong>

                                <p>{{ $alert->message }}</p>
                            </div>
                        </div>
                    @empty
                        <div class="empty">
                            <b>Tout va bien</b>
                            Aucune alerte active.
                        </div>
                    @endforelse

                </div>
            </div>
        </section>

    </div>

    <br>
    {{-- Analyse de la consommation et suggestions d'achat --}}
    <div class="grid report-grid">

        {{-- Consommation des ingrédients --}}
        <section class="card">
            <div class="card-head">
                <h2>Consommation des ingrédients</h2>
                <span class="tiny muted">30 derniers jours</span>
            </div>

            <div class="card-body">
                @php
                    $maxConsumption = max(1, (float) $consumption->max('quantity'));
                @endphp

                @forelse($consumption as $item)
                    <div style="margin-bottom: 15px">

                        <div style="display: flex; justify-content: space-between">
                            <strong class="tiny">
                                {{ $item->ingredient->name }}
                            </strong>

                            <span class="tiny muted">
                                {{ number_format($item->quantity, 3, ',', ' ') }}
                                {{ $item->ingredient->unit }}
                            </span>
                        </div>

                        <div class="progress">
                            <span style="width: {{ ($item->quantity / $maxConsumption) * 100 }}%"></span>
                        </div>

                    </div>
                @empty
                    <div class="empty">
                        Aucune consommation enregistrée.
                    </div>
                @endforelse
            </div>
        </section>


        {{-- Suggestions d'achat --}}
        <section class="card">
            <div class="card-head">
                <h2>Suggestions d'achat</h2>
                <span class="tiny muted">Besoins estimés · 2 semaines</span>
            </div>

            <div class="card-body">
                @forelse($suggestions as $row)
                    <div class="suggestion">

                        <div>
                            <strong>{{ $row['ingredient']->name }}</strong>

                            <div class="tiny muted">
                                Moyenne :
                                {{ number_format($row['weekly_average'], 3, ',', ' ') }}
                                / semaine
                            </div>
                        </div>

                        <span class="tiny muted">
                            Stock :
                            {{ number_format($row['ingredient']->quantity, 3, ',', ' ') }}
                            {{ $row['ingredient']->unit }}
                        </span>

                        <span class="badge badge-amber">
                            Acheter :
                            {{ number_format($row['need'], 3, ',', ' ') }}
                            {{ $row['ingredient']->unit }}
                        </span>

                    </div>
                @empty
                    <div class="empty">
                        <b>Stock suffisant</b>
                        Aucun achat suggéré selon la consommation récente.
                    </div>
                @endforelse
            </div>
        </section>

    </div>

</x-layouts.app>
