<x-layouts.app title="Ingrédients" subtitle="Stock disponible, seuils et prochaines expirations">
    <x-slot:actions>@manager<button class="btn btn-primary" data-dialog-open="new-ingredient">+ Nouvel ingrédient</button>@endmanager</x-slot:actions>
    <section class="card">
        <div class="card-head"><h2>{{ $ingredients->total() }} ingrédient(s)</h2><span class="badge badge-green">Stock en direct</span></div>
        <div class="card-body" style="padding-bottom:0"><form class="toolbar"><input class="input search" name="q" value="{{ request('q') }}" placeholder="Rechercher par nom ou référence…" aria-label="Rechercher un ingrédient"><label class="expiry-filter">Expire avant le <input class="input" type="date" name="expires_before" value="{{ request('expires_before') }}"></label><button class="btn btn-ghost">Rechercher</button></form><p class="expiry-note">La date saisie pour l'ingrédient est affichée jusqu'à l'enregistrement d'un lot. Ensuite, la DLC du premier lot encore en stock prévaut.</p></div>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Ingrédient</th><th>Disponible</th><th>Seuil minimum</th><th>Coût moyen</th><th>Prochaine expiration</th><th>État</th>@manager<th></th>@endmanager</tr></thead><tbody>
        @forelse($ingredients as $ingredient)
        @php($expiration = $ingredient->next_expiration ? \Illuminate\Support\Carbon::parse($ingredient->next_expiration) : $ingredient->expiration_date)
        @php($hasTransactions = $ingredient->hasDeletionDependencies())
        <tr><td><div class="strong">{{ $ingredient->name }}</div><div class="tiny muted">{{ $ingredient->sku }}</div></td><td><strong>{{ number_format($ingredient->quantity,3,',',' ') }} {{ $ingredient->unit }}</strong><div class="stock-meter"><span style="width:{{ min(100,max(4,$ingredient->minimum_quantity>0?($ingredient->quantity/$ingredient->minimum_quantity)*50:100)) }}%"></span></div></td><td>{{ number_format($ingredient->minimum_quantity,3,',',' ') }} {{ $ingredient->unit }}</td><td>{{ number_format($ingredient->average_unit_cost,2,',',' ') }} DH</td><td>@if($expiration)<span class="badge {{ $expiration->lt(today()) ? 'badge-red' : ($expiration->lte(today()->addDays(7)) ? 'badge-amber' : 'badge-green') }}">{{ $expiration->format('d/m/Y') }}</span>@else<span class="muted">Aucune DLC renseignée</span>@endif</td><td><span class="badge {{ !$ingredient->is_active?'badge-blue':($ingredient->is_low?'badge-red':'badge-green') }}">{{ !$ingredient->is_active?'Archivé':($ingredient->is_low?'Critique':'Disponible') }}</span></td>
        @manager<td>
            <div class="row-actions">
                <button class="btn btn-ghost btn-sm" data-dialog-open="edit-ingredient" data-payload='{{ json_encode(["name"=>$ingredient->name,"sku"=>$ingredient->sku,"unit"=>$ingredient->unit,"minimum_quantity"=>$ingredient->minimum_quantity,"average_unit_cost"=>$ingredient->average_unit_cost,"expiration_date"=>$ingredient->expiration_date?->format("Y-m-d"),"is_active"=>$ingredient->is_active,"action"=>route("ingredients.update",$ingredient)]) }}'>Modifier</button>
                <button class="btn btn-danger btn-sm" type="button" data-dialog-open="remove-ingredient-{{ $ingredient->id }}">Supprimer</button>
            </div>
            <dialog class="dialog" id="remove-ingredient-{{ $ingredient->id }}" aria-labelledby="remove-title-{{ $ingredient->id }}">
                <div class="dialog-head"><h2 id="remove-title-{{ $ingredient->id }}">{{ $hasTransactions ? 'Archiver' : 'Supprimer' }} {{ $ingredient->name }} ?</h2><button type="button" class="close-btn" data-dialog-close aria-label="Fermer">×</button></div>
                <div class="dialog-body">
                    @if($hasTransactions)
                        <p>Cet ingrédient possède du stock ou des transactions. Pour conserver l'historique du restaurant, vous pouvez l'archiver.</p>
                    @else
                        <p>Cet ingrédient n'a ni stock ni transaction. Confirmez sa suppression définitive. Cette action est irréversible.</p>
                    @endif
                </div>
                <div class="dialog-foot"><button type="button" class="btn btn-ghost" data-dialog-close>Annuler</button><form method="post" action="{{ $hasTransactions ? route('ingredients.destroy', $ingredient) : route('ingredients.delete', $ingredient) }}">@csrf @method('delete')<button class="btn {{ $hasTransactions ? 'btn-primary' : 'btn-danger' }}" type="submit">{{ $hasTransactions ? 'Archiver l’ingrédient' : 'Supprimer définitivement' }}</button></form></div>
            </dialog>
        </td>@endmanager</tr>
        @empty<tr><td colspan="7"><div class="empty"><b>Aucun ingrédient</b>Ajoutez les matières premières du restaurant.</div></td></tr>@endforelse
        </tbody></table></div><div class="pagination">{{ $ingredients->links() }}</div>
    </section>
    @manager
    <dialog class="dialog" id="new-ingredient"><form method="post" action="{{ route('ingredients.store') }}">@csrf<div class="dialog-head"><h2>Nouvel ingrédient</h2><button type="button" class="close-btn" data-dialog-close>×</button></div><div class="dialog-body"><div class="form-grid">
        <div class="field"><label>Nom</label><input class="input" name="name" required></div><div class="field"><label>Référence SKU</label><input class="input" name="sku" required placeholder="ING-001"></div>
        <div class="field"><label>Unité</label><select class="select" name="unit"><option value="kg">Kilogramme</option><option value="g">Gramme</option><option value="l">Litre</option><option value="cl">Centilitre</option><option value="unite">Unité</option></select></div>
        <div class="field"><label>Seuil minimum</label><input class="input" type="number" step="0.001" min="0" name="minimum_quantity" required></div><div class="field"><label>Coût unitaire moyen (DH)</label><input class="input" type="number" step="0.01" min="0" name="average_unit_cost" required></div><div class="field"><label for="new-expiration-date">Date d'expiration</label><input class="input" id="new-expiration-date" type="date" name="expiration_date" value="{{ old('expiration_date') }}" required></div><input type="hidden" name="is_active" value="1">
    </div></div><div class="dialog-foot"><button type="button" class="btn btn-ghost" data-dialog-close>Annuler</button><button class="btn btn-primary">Ajouter</button></div></form></dialog>
    <dialog class="dialog" id="edit-ingredient"><form method="post">@csrf @method('put')<div class="dialog-head"><h2>Modifier l'ingrédient</h2><button type="button" class="close-btn" data-dialog-close>×</button></div><div class="dialog-body"><div class="form-grid">
        <div class="field"><label>Nom</label><input class="input" name="name" required></div><div class="field"><label>Référence SKU</label><input class="input" name="sku" required></div><div class="field"><label>Unité</label><select class="select" name="unit"><option value="kg">Kilogramme</option><option value="g">Gramme</option><option value="l">Litre</option><option value="cl">Centilitre</option><option value="unite">Unité</option></select></div><div class="field"><label>Seuil minimum</label><input class="input" type="number" step="0.001" min="0" name="minimum_quantity" required></div><div class="field"><label>Coût unitaire moyen</label><input class="input" type="number" step="0.01" min="0" name="average_unit_cost" required></div><div class="field"><label for="edit-expiration-date">Date d'expiration</label><input class="input" id="edit-expiration-date" type="date" name="expiration_date"></div><label class="field"><span>Actif</span><input type="checkbox" name="is_active" value="1"></label>
    </div></div><div class="dialog-foot"><button type="button" class="btn btn-ghost" data-dialog-close>Annuler</button><button class="btn btn-primary">Enregistrer</button></div></form></dialog>
    @endmanager
</x-layouts.app>
