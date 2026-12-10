<x-layouts.app
    title="Centre d'alertes"
    subtitle="Ruptures imminentes et dates de péremption">
    <section class="card">

        {{-- En-tête de la section --}}
        <div class="card-head">
            <h2>Toutes les alertes</h2>

            <span class="badge badge-amber">
                Actualisées automatiquement
            </span>
        </div>

        {{-- Tableau des alertes --}}
        <div class="table-wrap">
            <table class="data-table">

                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Ingrédient</th>
                        <th>Message</th>
                        <th>Créée</th>
                        <th>État</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($alerts as $alert)

                        <tr>
                            {{-- Type d'alerte --}}
                            <td>
                                <span class="badge {{ $alert->type === 'low_stock' ? 'badge-red' : 'badge-amber' }}">
                                    {{ $alert->type === 'low_stock' ? 'Stock faible' : 'Péremption' }}
                                </span>
                            </td>

                            {{-- Ingrédient concerné --}}
                            <td>
                                <strong>{{ $alert->ingredient->name }}</strong>

                                @if ($alert->lot)
                                    <div class="tiny muted">
                                        Lot {{ $alert->lot->reference }}
                                    </div>
                                @endif
                            </td>

                            {{-- Description de l'alerte --}}
                            <td>
                                {{ $alert->message }}
                            </td>

                            {{-- Date de création --}}
                            <td>
                                {{ $alert->created_at->diffForHumans() }}
                            </td>

                            {{-- État de l'alerte --}}
                            <td>
                                <span class="badge {{ $alert->status === 'resolved' ? 'badge-green' : 'badge-blue' }}">
                                    {{ [
                                        'active' => 'Active',
                                        'read' => 'Lue',
                                        'resolved' => 'Résolue'
                                    ][$alert->status] }}
                                </span>
                            </td>

                            {{-- Action --}}
                            <td>
                                @if ($alert->status === 'active')
                                    <form
                                        method="POST"
                                        action="{{ route('alerts.read', $alert) }}"
                                    >
                                        @csrf

                                        <button
                                            type="submit"
                                            class="btn btn-ghost btn-sm"
                                        >
                                            Marquer lue
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>

                    @empty

                        {{-- Aucune alerte --}}
                        <tr>
                            <td colspan="6">
                                <div class="empty">
                                    <b>Aucune alerte</b>
                                    Les niveaux de stock et les DLC sont conformes.
                                </div>
                            </td>
                        </tr>

                    @endforelse
                </tbody>

            </table>
        </div>

        {{-- Pagination --}}
        <div class="pagination">
            {{ $alerts->links() }}
        </div>

    </section>
</x-layouts.app>

