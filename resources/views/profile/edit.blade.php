<x-layouts.app title="Mon profil" subtitle="Gérez vos informations et la sécurité de votre compte">
    <div class="grid report-grid">
        <section class="card">
            <div class="card-head"><h2>Informations personnelles</h2><span class="badge badge-green">{{ auth()->user()->role === 'manager' ? 'Gérant' : 'Responsable de stock' }}</span></div>
            <form method="post" action="{{ route('profile.update') }}">@csrf @method('patch')
                <div class="card-body form-grid">
                    <div class="field full"><label for="profile-name">Nom complet</label><input id="profile-name" class="input" name="name" value="{{ old('name', auth()->user()->name) }}" maxlength="120" required autocomplete="name"></div>
                    <div class="field full"><label for="profile-email">Adresse e-mail</label><input id="profile-email" class="input" type="email" name="email" value="{{ old('email', auth()->user()->email) }}" maxlength="255" required autocomplete="email"></div>
                    <p class="tiny muted full" style="margin:0">Votre rôle est défini par le restaurant et ne peut pas être modifié depuis ce profil.</p>
                </div>
                <div class="dialog-foot"><button class="btn btn-primary" type="submit">Enregistrer les informations</button></div>
            </form>
        </section>
        <section class="card">
            <div class="card-head"><h2>Changer le mot de passe</h2></div>
            <form method="post" action="{{ route('profile.password') }}">@csrf @method('patch')
                <div class="card-body form-grid">
                    <div class="field full"><label for="current-password">Mot de passe actuel</label><input id="current-password" class="input" type="password" name="current_password" required autocomplete="current-password"></div>
                    <div class="field full"><label for="new-password">Nouveau mot de passe</label><input id="new-password" class="input" type="password" name="password" minlength="8" required autocomplete="new-password"></div>
                    <div class="field full"><label for="confirm-password">Confirmer le nouveau mot de passe</label><input id="confirm-password" class="input" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password"></div>
                </div>
                <div class="dialog-foot"><button class="btn btn-primary" type="submit">Modifier le mot de passe</button></div>
            </form>
        </section>
        <section class="card">
            <div class="card-head"><h2>Session</h2></div>
            <div class="card-body"><p class="muted" style="margin-top:0">Terminez votre session sur cet appareil lorsque vous avez fini.</p><form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost" type="submit">Se déconnecter →</button></form></div>
        </section>
    </div>
</x-layouts.app>
