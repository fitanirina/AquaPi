<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AquaPi') · AquaPi</title>
    <link rel="stylesheet" href="{{ asset('css/aquapi.css') }}">
</head>
<body>
@auth
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="{{ auth()->user()->role === 'admin' && auth()->user()->exploitation_id === null ? route('platform.dashboard') : route('dashboard') }}"><span class="brand-mark">A</span><span>Aqua<span class="brand-light">Pi</span><small>GESTION PISCICOLE</small></span></a>
        @if (auth()->user()->role === 'admin' && !auth()->user()->exploitation_id)
        <div class="nav-caption">ADMINISTRATION SAAS</div>
        <nav class="main-nav">
            <a href="{{ route('platform.dashboard') }}" class="nav-link {{ request()->routeIs('platform.dashboard') ? 'active' : '' }}"><span class="nav-icon">▦</span>Vue d’ensemble</a>
            <a href="{{ route('platform.exploitations') }}" class="nav-link {{ request()->routeIs('platform.exploitations*') || request()->routeIs('platform.exploitation.*') ? 'active' : '' }}"><span class="nav-icon">◉</span>Exploitations</a>
            <a href="{{ route('platform.users') }}" class="nav-link {{ request()->routeIs('platform.users') ? 'active' : '' }}"><span class="nav-icon">♙</span>Utilisateurs</a>
            <a href="{{ route('platform.settings') }}" class="nav-link {{ request()->routeIs('platform.settings*') ? 'active' : '' }}"><span class="nav-icon">⚙</span>Configuration</a>
            <a href="{{ route('platform.system') }}" class="nav-link {{ request()->routeIs('platform.system') ? 'active' : '' }}"><span class="nav-icon">▤</span>Files & système</a>
        </nav>
        @else
        <div class="nav-caption">ESPACE EXPLOITATION</div>
        <nav class="main-nav">
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"><span class="nav-icon">▦</span>Tableau de bord</a>
            <a href="{{ route('operations.bassins') }}" class="nav-link {{ request()->routeIs('operations.bassins') ? 'active' : '' }}"><span class="nav-icon">◉</span>Bassins</a>
            <a href="{{ route('operations.campagnes') }}" class="nav-link {{ request()->routeIs('operations.campagnes') ? 'active' : '' }}"><span class="nav-icon">◷</span>Campagnes</a>
            <a href="{{ route('operations.activites') }}" class="nav-link {{ request()->routeIs('operations.activites') ? 'active' : '' }}"><span class="nav-icon">☷</span>Activités</a>
            <a href="{{ route('operations.stocks') }}" class="nav-link {{ request()->routeIs('operations.stocks') ? 'active' : '' }}"><span class="nav-icon">▤</span>Stocks & intrants</a>
            @if (in_array(auth()->user()->role, ['admin', 'responsable'], true))<a href="{{ route('operations.fournisseurs') }}" class="nav-link {{ request()->routeIs('operations.fournisseurs*') ? 'active' : '' }}"><span class="nav-icon">◫</span>Fournisseurs</a>@endif
            <a href="{{ route('operations.recoltes') }}" class="nav-link {{ request()->routeIs('operations.recoltes') ? 'active' : '' }}"><span class="nav-icon">◉</span>Récoltes</a>
            <a href="{{ route('operations.alertes') }}" class="nav-link {{ request()->routeIs('operations.alertes*') ? 'active' : '' }}"><span class="nav-icon">♧</span>Alertes</a>
            <a href="{{ route('operations.water.measurements') }}" class="nav-link {{ request()->routeIs('operations.water.measurements*') ? 'active' : '' }}"><span class="nav-icon">≈</span>Mesures d’eau</a>
            <a href="{{ route('operations.water.thresholds') }}" class="nav-link {{ request()->routeIs('operations.water.thresholds*') ? 'active' : '' }}"><span class="nav-icon">≈</span>Seuils d’eau</a>
            <a href="{{ route('operations.water.sensors') }}" class="nav-link {{ request()->routeIs('operations.water.sensors*') ? 'active' : '' }}"><span class="nav-icon">⌁</span>Capteurs</a>
            <a href="{{ route('operations.finances') }}" class="nav-link {{ request()->routeIs('operations.finances') ? 'active' : '' }}"><span class="nav-icon">◈</span>Finances</a>
            @if (in_array(auth()->user()->role, ['admin', 'responsable'], true))<a href="{{ route('operations.users') }}" class="nav-link {{ request()->routeIs('operations.users*') ? 'active' : '' }}"><span class="nav-icon">♙</span>Utilisateurs</a>@endif
        </nav>
        @endif
        <div class="sidebar-bottom">
            <div class="sidebar-help"><span class="help-dot"></span><div><strong>Suivi connecté</strong><small>Vos données sont isolées</small></div></div>
        </div>
    </aside>
    <main class="main-area">
        <header class="topbar">
            <div class="breadcrumb"><span>AquaPi</span><b>/</b><strong>@yield('title', 'Tableau de bord')</strong></div>
            <div class="topbar-actions"><div class="user-chip"><span class="avatar">{{ strtoupper(substr(auth()->user()->first_name ?: auth()->user()->name, 0, 1)) }}</span><span><strong>{{ auth()->user()->first_name }} {{ auth()->user()->name }}</strong><small>{{ ucfirst(auth()->user()->role) }}</small></span></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="topbar-logout" type="submit"><span aria-hidden="true">↪</span><span>Se déconnecter</span></button></form></div>
        </header>
        <section class="page-content">
            @if (session('status')) <div class="flash-success">{{ session('status') }}</div> @endif
            @yield('content')
        </section>
    </main>
</div>
@else
    @yield('guest-content')
@endauth
</body>
</html>
