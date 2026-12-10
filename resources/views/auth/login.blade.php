<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#173b2c">
    <title>Connexion · Restaurant365°</title>
    <script>try{document.documentElement.dataset.theme=localStorage.getItem('stockpilot-theme')||'light'}catch(e){document.documentElement.dataset.theme='light'}</script>
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/theme.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/menu.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/login.css') }}">
</head>
<body>
<main class="restaurant-login">
    <section class="login-story" aria-label="Restaurant365°">
        <a class="brand login-brand" href="{{ route('login') }}" aria-label="Restaurant365° - accueil">
            <span class="brand-mark restaurant-mark" aria-hidden="true"><svg viewBox="0 0 48 48" fill="none"><circle cx="26" cy="24" r="13" stroke="currentColor" stroke-width="2.5"/><circle cx="26" cy="24" r="8" stroke="currentColor" stroke-width="1.5" opacity=".65"/><path d="M8 10v10m4-10v10m4-10v10M8 20h8m-4 0v18" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M35 10c3 0 5 2 5 5-3 0-5-2-5-5Z" fill="currentColor"/></svg></span>
            <span><strong>Restaurant365°</strong><small>Gestion du restaurant</small></span>
        </a>
        <div class="story-copy">
            <span class="story-eyebrow"><span></span> L'art de bien gérer</span>
            <h1>Chaque ingrédient<br><em>compte.</em></h1>
            <p>De la première livraison au dernier service, gardez une vue juste sur votre restaurant.</p>
        </div>
        <div class="story-art" aria-hidden="true">
            <svg viewBox="0 0 680 560" fill="none" xmlns="http://www.w3.org/2000/svg">
                <ellipse cx="366" cy="468" rx="216" ry="36" fill="currentColor" class="art-shadow"/>
                <circle cx="366" cy="276" r="207" class="art-plate-outer"/>
                <circle cx="366" cy="276" r="181" class="art-plate-rim"/>
                <circle cx="366" cy="276" r="148" class="art-plate-center"/>
                <circle cx="366" cy="276" r="139" class="art-plate-line"/>
                <path d="M240 286c44-70 122-96 193-59 28 15 53 39 64 68-49 35-105 56-159 38-43-14-70-35-98-47Z" class="art-food"/>
                <path d="M256 291c48-61 120-81 176-49M280 308c45-40 108-51 159-25" class="art-food-lines"/>
                <circle cx="428" cy="201" r="22" class="art-tomato"/><circle cx="445" cy="216" r="12" class="art-tomato-light"/>
                <circle cx="291" cy="354" r="16" class="art-tomato"/><circle cx="310" cy="366" r="10" class="art-tomato-light"/>
                <path d="M321 221c-31-32-51-23-55-2 25 20 42 19 55 2ZM329 218c3-40 24-49 42-36-2 28-17 40-42 36ZM393 347c-15 38-36 47-54 35 2-27 20-40 54-35ZM408 339c31 27 49 22 57 3-21-22-40-24-57-3Z" class="art-leaf"/>
                <path d="M310 239c20 13 39 23 60 28M387 336c-15-14-22-28-28-44" class="art-herb"/>
                <path d="M67 133v64m18-64v64m18-64v64M67 197h36M85 197v207" class="art-cutlery"/>
                <path d="M583 133c-34 26-31 78 0 100v171" class="art-cutlery"/>
                <path d="M535 80c20-28 45-22 54-3-23 20-42 20-54 3Z" class="art-leaf"/>
                <path d="M507 92c7-21 16-30 28-34" class="art-herb"/>
            </svg>
        </div>
        <div class="story-foot"><span>Stocks</span><i></i><span>Recettes</span><i></i><span>Décisions éclairées</span></div>
    </section>

    <section class="login-access" aria-labelledby="login-title">
        <div class="access-top"><span>Espace professionnel</span><button class="icon-btn theme-toggle" type="button" data-theme-toggle aria-label="Activer le mode sombre" title="Changer le thème"><span data-theme-icon aria-hidden="true">☾</span></button></div>
        <div class="access-content">
            <div class="access-intro"><span class="access-kicker">BON RETOUR</span><h2 id="login-title">Heureux de vous<br>retrouver.</h2><p>Connectez-vous pour reprendre le fil de votre service.</p></div>
            <form class="access-form" method="post" action="{{ route('login.store') }}">
                @csrf
                @if($errors->any())<div class="flash flash-error" role="alert">{{ $errors->first() }}</div>@endif
                <div class="field"><label for="login-email">Adresse e-mail</label><input class="input" id="login-email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="nom@restaurant.com"></div>
                <div class="field"><label for="login-password">Mot de passe</label><div class="password-field"><input class="input" id="login-password" type="password" name="password" required autocomplete="current-password" placeholder="Votre mot de passe"><button type="button" class="password-visibility" data-password-toggle aria-controls="login-password" aria-label="Afficher le mot de passe">Afficher</button></div></div>
                <label class="remember-choice"><input type="checkbox" name="remember" value="1"> <span>Rester connecté sur cet appareil</span></label>
                <button class="btn btn-primary login-submit" type="submit"><span>Se connecter</span><span aria-hidden="true">→</span></button>
            </form>
            <p class="access-assurance"><span aria-hidden="true">✦</span> Un espace pensé pour mieux servir, chaque jour.</p>
        </div>
        <div class="access-bottom"><span>Restaurant365°</span><span>Votre restaurant, en équilibre.</span></div>
    </section>
</main>
<script src="{{ asset('assets/app.js') }}"></script>
<script src="{{ asset('assets/login.js') }}"></script>
</body>
</html>
