<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Restaurant365°' }} · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/theme.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/menu.css') }}">
    <script>try{document.documentElement.dataset.theme=localStorage.getItem('stockpilot-theme')||'light'}catch(e){document.documentElement.dataset.theme='light'}</script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="{{ auth()->user()->isManager() ? route('dashboard') : route('deliveries.index') }}"><span class="brand-mark restaurant-mark" aria-hidden="true"><svg viewBox="0 0 48 48" fill="none"><circle cx="26" cy="24" r="13" stroke="currentColor" stroke-width="2.5"/><circle cx="26" cy="24" r="8" stroke="currentColor" stroke-width="1.5" opacity=".65"/><path d="M8 10v10m4-10v10m4-10v10M8 20h8m-4 0v18" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M35 10c3 0 5 2 5 5-3 0-5-2-5-5Z" fill="currentColor"/></svg></span><span><strong>Restaurant365°</strong><small>Gestion du restaurant</small></span></a>
        <div class="nav-label">Pilotage</div>
        <nav>
            @manager<a class="nav-link {{ request()->routeIs('dashboard')?'active':'' }}" href="{{ route('dashboard') }}"><span class="nav-icon"><i data-lucide="layout-dashboard"></i></span>Tableau de bord</a>@endmanager
            <a class="nav-link {{ request()->routeIs('ingredients.*')?'active':'' }}" href="{{ route('ingredients.index') }}"><span class="nav-icon"><i data-lucide="carrot"></i></span>Ingrédients</a>
            <a class="nav-link {{ request()->routeIs('deliveries.*')?'active':'' }}" href="{{ route('deliveries.index') }}"><span class="nav-icon"><i data-lucide="truck"></i></span>Livraisons & lots</a>
            <a class="nav-link {{ request()->routeIs('recipes.*')?'active':'' }}" href="{{ route('recipes.index') }}"><span class="nav-icon"><i data-lucide="chef-hat"></i></span>Recettes</a>
            <a class="nav-link {{ request()->routeIs('sales.*')?'active':'' }}" href="{{ route('sales.index') }}"><span class="nav-icon"><i data-lucide="shopping-cart"></i></span>Ventes</a>
            <a class="nav-link {{ request()->routeIs('incidents.*')?'active':'' }}" href="{{ route('incidents.index') }}"><span class="nav-icon"><i data-lucide="alert-triangle"></i></span>Incidents & pertes</a>
            <a class="nav-link {{ request()->routeIs('inventories.*')?'active':'' }}" href="{{ route('inventories.index') }}"><span class="nav-icon"><i data-lucide="clipboard-check"></i></span>Inventaires</a>
            <a class="nav-link {{ request()->routeIs('alerts.*')?'active':'' }}" href="{{ route('alerts.index') }}"><span class="nav-icon"><i data-lucide="bell"></i></span>Alertes</a>
            @manager<a class="nav-link {{ request()->routeIs('reports.*')?'active':'' }}" href="{{ route('reports.index') }}"><span class="nav-icon"><i data-lucide="chart-no-axes-combined"></i></span>Rapports</a>@endmanager
        </nav>
        <div class="sidebar-foot">
            <a class="user-chip profile-link {{ request()->routeIs('profile.*')?'active':'' }}" href="{{ route('profile.edit') }}" title="Ouvrir mon profil"><span class="avatar">{{ strtoupper(substr(auth()->user()->name,0,1)) }}</span><span><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->role==='manager'?'Gérant':'Responsable de stock' }}</small></span><span class="profile-arrow" aria-hidden="true">→</span></a>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="logout" type="submit">Se déconnecter →</button></form>
        </div>
    </aside>
    <main class="main">
        <header class="topbar">
            <div style="display:flex;align-items:center;gap:12px"><button class="icon-btn mobile-menu" data-menu aria-label="Ouvrir le menu" aria-expanded="false">☰</button><button class="icon-btn sidebar-toggle" type="button" data-sidebar-toggle aria-label="Rétracter le menu" title="Rétracter le menu">☷</button><div><h1>{{ $heading ?? $title ?? 'Restaurant365°' }}</h1><p>{{ $subtitle ?? now()->translatedFormat('l d F Y') }}</p></div></div>
            <div class="top-actions"><button class="icon-btn theme-toggle" type="button" data-theme-toggle aria-label="Activer le mode sombre" title="Changer le thème"><span data-theme-icon aria-hidden="true">☾</span></button><a class="icon-btn" href="{{ route('alerts.index') }}" title="Alertes"> <i data-lucide="bell"></i> </a>{{ $actions ?? '' }}</div>
        </header>
        <div class="page">
            @if(session('success'))<div class="flash flash-success">{{ session('success') }}</div>@endif
            @if($errors->any())<div class="flash flash-error"><strong>Veuillez corriger les éléments suivants :</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            {{ $slot }}
        </div>
    </main>
</div>
<script src="{{ asset('assets/app.js') }}"></script>
{{ $scripts ?? '' }}

<script>
    lucide.createIcons();
</script>

</body></html>
