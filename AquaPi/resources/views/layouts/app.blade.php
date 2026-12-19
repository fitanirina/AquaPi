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
@php($platformAdmin = auth()->user()->role === 'admin' && auth()->user()->exploitation_id === null)
<div class="app-shell">
    <a class="skip-to-content" href="#page-content">Aller au contenu principal</a>
    <aside class="sidebar">
        <a class="brand" href="{{ $platformAdmin ? route('platform.dashboard') : route('dashboard') }}"><span class="brand-mark">A</span><span>Aqua<span class="brand-light">Pi</span><small>GESTION PISCICOLE</small></span></a>
        @if ($platformAdmin)
            <div class="nav-caption">ESPACE PLATEFORME</div>
            <nav class="main-nav" aria-label="Navigation plateforme">
                <div class="nav-group"><div class="nav-group-title">Supervision</div><a href="{{ route('platform.dashboard') }}" class="nav-link {{ request()->routeIs('platform.dashboard') ? 'active' : '' }}"><span class="nav-icon">01</span>Vue d’ensemble</a><a href="{{ route('platform.exploitations') }}" class="nav-link {{ request()->routeIs('platform.exploitations*') || request()->routeIs('platform.exploitation.*') ? 'active' : '' }}"><span class="nav-icon">02</span>Exploitations</a><a href="{{ route('platform.users') }}" class="nav-link {{ request()->routeIs('platform.users') ? 'active' : '' }}"><span class="nav-icon">03</span>Utilisateurs</a><a href="{{ route('audit.index') }}" class="nav-link {{ request()->routeIs('audit.*') ? 'active' : '' }}"><span class="nav-icon">04</span>Journal d’activité</a></div>
                <div class="nav-group"><div class="nav-group-title">Système</div><a href="{{ route('platform.settings') }}" class="nav-link {{ request()->routeIs('platform.settings*') ? 'active' : '' }}"><span class="nav-icon">05</span>Configuration</a><a href="{{ route('platform.system') }}" class="nav-link {{ request()->routeIs('platform.system') ? 'active' : '' }}"><span class="nav-icon">06</span>Files & système</a></div>
            </nav>
        @else
            <div class="nav-caption">ESPACE EXPLOITATION</div>
            <nav class="main-nav" aria-label="Navigation exploitation">
                <div class="nav-group"><div class="nav-group-title">Piloter</div><a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"><span class="nav-icon">01</span>Vue d’ensemble</a><a href="{{ route('notifications.index') }}" class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}"><span class="nav-icon">02</span>Notifications</a></div>
                <div class="nav-group"><div class="nav-group-title">Production</div><a href="{{ route('operations.bassins') }}" class="nav-link {{ request()->routeIs('operations.bassins*') ? 'active' : '' }}"><span class="nav-icon">03</span>Bassins</a><a href="{{ route('operations.aquamap') }}" class="nav-link {{ request()->routeIs('operations.aquamap*') ? 'active' : '' }}"><span class="nav-icon">◈</span>AquaMap</a><a href="{{ route('operations.campagnes') }}" class="nav-link {{ request()->routeIs('operations.campagnes*') ? 'active' : '' }}"><span class="nav-icon">04</span>Campagnes</a><a href="{{ route('operations.recoltes') }}" class="nav-link {{ request()->routeIs('operations.recoltes*') ? 'active' : '' }}"><span class="nav-icon">05</span>Récoltes</a></div>
                <div class="nav-group"><div class="nav-group-title">Suivi technique</div><a href="{{ route('operations.activites') }}" class="nav-link {{ request()->routeIs('operations.activites*') ? 'active' : '' }}"><span class="nav-icon">06</span>Activités</a><a href="{{ route('operations.alertes') }}" class="nav-link {{ request()->routeIs('operations.alertes*') ? 'active' : '' }}"><span class="nav-icon">07</span>Alertes</a><a href="{{ route('operations.water.measurements') }}" class="nav-link {{ request()->routeIs('operations.water.measurements*') ? 'active' : '' }}"><span class="nav-icon">08</span>Qualité de l’eau</a><a href="{{ route('operations.water.thresholds') }}" class="nav-link {{ request()->routeIs('operations.water.thresholds*') ? 'active' : '' }}"><span class="nav-icon">09</span>Seuils & capteurs</a><a href="{{ route('operations.water.sensors') }}" class="nav-link nav-sub-link {{ request()->routeIs('operations.water.sensors*') ? 'active' : '' }}"><span class="nav-icon">↳</span>Parc de capteurs</a></div>
                <div class="nav-group"><div class="nav-group-title">Ressources</div><a href="{{ route('operations.stocks') }}" class="nav-link {{ request()->routeIs('operations.stocks') ? 'active' : '' }}"><span class="nav-icon">10</span>Stocks & intrants</a>@if (in_array(auth()->user()->role, ['admin', 'responsable'], true))<a href="{{ route('operations.fournisseurs') }}" class="nav-link {{ request()->routeIs('operations.fournisseurs*') ? 'active' : '' }}"><span class="nav-icon">11</span>Fournisseurs</a>@endif</div>
                <div class="nav-group"><div class="nav-group-title">Gestion</div><a href="{{ route('operations.commercial') }}" class="nav-link {{ request()->routeIs('operations.commercial*') ? 'active' : '' }}"><span class="nav-icon">↗</span>Ventes & factures</a><a href="{{ route('operations.finances') }}" class="nav-link {{ request()->routeIs('operations.finances*') ? 'active' : '' }}"><span class="nav-icon">12</span>Finances</a>@if (in_array(auth()->user()->role, ['admin', 'responsable'], true))<a href="{{ route('operations.users') }}" class="nav-link {{ request()->routeIs('operations.users*') ? 'active' : '' }}"><span class="nav-icon">13</span>Utilisateurs</a><a href="{{ route('audit.index') }}" class="nav-link {{ request()->routeIs('audit.*') ? 'active' : '' }}"><span class="nav-icon">14</span>Journal d’activité</a>@endif</div>
                <div class="nav-group"><div class="nav-group-title">Analyses</div><a href="{{ route('operations.predict') }}" class="nav-link {{ request()->routeIs('operations.predict') ? 'active' : '' }}"><span class="nav-icon">↗</span>AquaPredict</a></div>
            </nav>
        @endif
        <div class="sidebar-bottom"><div class="sidebar-help"><span class="help-dot"></span><div><strong>{{ $platformAdmin ? 'Plateforme AquaPi' : (optional(auth()->user()->exploitation)->nom ?: 'Compte sans exploitation') }}</strong><small>{{ $platformAdmin ? 'Administration générale' : 'Données isolées · MGA' }}</small></div></div></div>
    </aside>
    <main class="main-area">
        <header class="topbar">
            <div class="breadcrumb"><span>AquaPi</span><b>/</b><strong>@yield('title', 'Tableau de bord')</strong></div>
            <div class="topbar-actions">
                @unless ($platformAdmin)<form class="global-search" method="GET" action="{{ route('operations.search') }}"><label class="sr-only" for="global-q">Recherche globale</label><span aria-hidden="true">⌕</span><input id="global-q" name="q" type="search" minlength="2" value="{{ request('q') }}" placeholder="Rechercher dans l’exploitation…" aria-keyshortcuts="/ Control+K Meta+K"><kbd title="Raccourci : /">/</kbd></form>@endunless
                <a class="notification-shortcut" href="{{ route('notifications.index') }}" aria-label="Notifications">♧@php($unreadCount = auth()->user()->unreadNotifications()->count())@if ($unreadCount)<span>{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>@endif</a>
                <a class="user-chip user-chip-link" href="{{ route('profile.edit') }}"><span class="avatar">{{ strtoupper(substr(auth()->user()->first_name ?: auth()->user()->name, 0, 1)) }}</span><span><strong>{{ trim((auth()->user()->first_name ?: '').' '.auth()->user()->name) }}</strong><small>{{ ucfirst(auth()->user()->role) }} · Profil</small></span></a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="topbar-logout" type="submit"><span aria-hidden="true">↪</span><span>Quitter</span></button></form>
            </div>
        </header>
        <section class="page-content" id="page-content" tabindex="-1">
            @if (session('status')) <div class="flash-success" role="status">{{ session('status') }}</div> @endif
            @yield('content')
        </section>
    </main>
</div>
@else
    @yield('guest-content')
    @yield('content')
@endauth
<script>
(function () {
    var search = document.getElementById('global-q');
    var validationErrors = @json($errors->messages());
    var validationFields = Object.keys(validationErrors).reduce(function (fields, name) {
        var candidates = Array.prototype.slice.call(document.querySelectorAll('input[name], select[name], textarea[name]'));
        var fieldNames = [name, name.replace(/\.(\d+)/g, '[$1]').replace(/\.([^.]+)/g, '[$1]')];
        var field = candidates.find(function (candidate) { return fieldNames.indexOf(candidate.name) !== -1; });
        if (!field) return fields;
        field.setAttribute('aria-invalid', 'true');
        var errorId = 'validation-error-' + fields.length;
        var describedBy = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
        describedBy.push(errorId);
        field.setAttribute('aria-describedby', describedBy.join(' '));
        var message = document.createElement('span');
        message.className = 'field-error';
        message.id = errorId;
        message.textContent = validationErrors[name][0];
        var wrapper = field.closest('.form-field') || field.parentElement;
        wrapper.appendChild(message);
        fields.push(field);
        return fields;
    }, []);
    if (validationFields.length) {
        window.requestAnimationFrame(function () {
            validationFields[0].focus({preventScroll: true});
            validationFields[0].scrollIntoView({block: 'center', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'});
        });
    }
    document.querySelectorAll('.nav-link.active').forEach(function (link) { link.setAttribute('aria-current', 'page'); });
    document.addEventListener('keydown', function (event) {
        var target = event.target;
        var typing = target && (target.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName));
        if ((event.key === 'k' && (event.ctrlKey || event.metaKey)) || (event.key === '/' && !typing && !event.altKey && !event.ctrlKey && !event.metaKey)) {
            if (!search) return;
            event.preventDefault();
            search.focus();
            search.select();
        } else if (event.key === 'Escape' && search && document.activeElement === search) {
            search.blur();
        }
    });
})();
</script>
</body>
</html>
