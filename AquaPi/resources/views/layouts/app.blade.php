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
        <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">A</span><span>Aqua<span class="brand-light">Pi</span><small>GESTION PISCICOLE</small></span></a>
        <div class="nav-caption">ESPACE EXPLOITATION</div>
        <nav class="main-nav">
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"><span class="nav-icon">▦</span>Tableau de bord</a>
            <a href="{{ route('operations.bassins') }}" class="nav-link {{ request()->routeIs('operations.bassins') ? 'active' : '' }}"><span class="nav-icon">◉</span>Bassins</a>
            <a href="{{ route('operations.campagnes') }}" class="nav-link {{ request()->routeIs('operations.campagnes') ? 'active' : '' }}"><span class="nav-icon">◷</span>Campagnes</a>
            <a href="{{ route('operations.activites') }}" class="nav-link {{ request()->routeIs('operations.activites') ? 'active' : '' }}"><span class="nav-icon">☷</span>Activités</a>
            <a href="{{ route('operations.stocks') }}" class="nav-link {{ request()->routeIs('operations.stocks') ? 'active' : '' }}"><span class="nav-icon">▤</span>Stocks & intrants</a>
            <a href="{{ route('operations.recoltes') }}" class="nav-link {{ request()->routeIs('operations.recoltes') ? 'active' : '' }}"><span class="nav-icon">◉</span>Récoltes</a>
            <a href="{{ route('operations.alertes') }}" class="nav-link {{ request()->routeIs('operations.alertes') ? 'active' : '' }}"><span class="nav-icon">♧</span>Alertes</a>
            <a href="{{ route('operations.finances') }}" class="nav-link {{ request()->routeIs('operations.finances') ? 'active' : '' }}"><span class="nav-icon">◈</span>Finances</a>
        </nav>
        <div class="sidebar-bottom">
            <div class="sidebar-help"><span class="help-dot"></span><div><strong>Suivi connecté</strong><small>Vos données sont isolées</small></div></div>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-link" type="submit">↪ &nbsp;Se déconnecter</button></form>
        </div>
    </aside>
    <main class="main-area">
        <header class="topbar">
            <div class="breadcrumb"><span>AquaPi</span><b>/</b><strong>@yield('title', 'Tableau de bord')</strong></div>
            <div class="user-chip"><span class="avatar">{{ strtoupper(substr(auth()->user()->first_name ?: auth()->user()->name, 0, 1)) }}</span><span><strong>{{ auth()->user()->first_name }} {{ auth()->user()->name }}</strong><small>{{ ucfirst(auth()->user()->role) }}</small></span></div>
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
