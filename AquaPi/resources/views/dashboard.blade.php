@extends('layouts.app')

@section('title', 'Tableau de bord')

@section('content')
<div class="page-heading">
    <div><span class="eyebrow">VUE D’ENSEMBLE</span><h1>Bonjour, {{ auth()->user()->first_name ?: auth()->user()->name }}</h1><p>{{ $exploitation->nom }} <span class="dot-separator">·</span> {{ now()->translatedFormat('l j F Y') }}</p></div>
    <span class="status-pill status-live"><i></i> Exploitation active</span>
</div>

<div class="metric-grid">
    <article class="metric-card"><div class="metric-top"><span class="metric-label">Bassins</span><span class="metric-symbol aqua">◉</span></div><strong>{{ $stats['basin_count'] }}</strong><small>{{ $stats['occupied_basin_count'] }} occupé(s) · {{ $stats['available_basin_count'] }} disponible(s)</small><div class="mini-track"><span style="width: {{ $stats['basin_count'] ? min(100, round($stats['occupied_basin_count'] / $stats['basin_count'] * 100)) : 0 }}%"></span></div></article>
    <article class="metric-card"><div class="metric-top"><span class="metric-label">Campagnes en cours</span><span class="metric-symbol green">↗</span></div><strong>{{ $stats['active_campaigns'] }}</strong><small>Cycles de production actifs</small><div class="metric-accent green-accent"></div></article>
    <article class="metric-card"><div class="metric-top"><span class="metric-label">Effectif estimé</span><span class="metric-symbol blue">♧</span></div><strong>{{ number_format($stats['fish_count'], 0, ',', ' ') }}</strong><small>Poissons actuellement suivis</small><div class="metric-accent blue-accent"></div></article>
    <article class="metric-card"><div class="metric-top"><span class="metric-label">Biomasse estimée</span><span class="metric-symbol aqua">≈</span></div><strong>{{ number_format($stats['biomass_kg'], 1, ',', ' ') }} <small class="unit">kg</small></strong><small>Estimation basée sur le poids moyen</small><div class="metric-accent aqua-accent"></div></article>
    <article class="metric-card"><div class="metric-top"><span class="metric-label">Survie estimée</span><span class="metric-symbol green">%</span></div><strong>{{ number_format($stats['survival_rate'], 1, ',', ' ') }}<small class="unit">%</small></strong><small>Effectif restant / effectif initial</small><div class="mini-track"><span class="green-track" style="width: {{ min(100, $stats['survival_rate']) }}%"></span></div></article>
    <article class="metric-card {{ $stats['active_alerts'] ? 'metric-warning' : '' }}"><div class="metric-top"><span class="metric-label">Alertes actives</span><span class="metric-symbol orange">!</span></div><strong>{{ $stats['active_alerts'] }}</strong><small>Qualité de l’eau et suivi terrain</small><div class="metric-accent orange-accent"></div></article>
</div>

<div class="dashboard-grid">
    <section class="panel finance-panel">
        <div class="panel-heading"><div><span class="eyebrow">SUIVI FINANCIER</span><h2>Équilibre de l’exploitation</h2></div><a class="text-link" href="{{ route('operations.finances') }}">Voir les opérations <span>→</span></a></div>
        <div class="finance-summary">
            <div><span class="finance-label">Recettes</span><strong class="income-text">{{ number_format($stats['income'], 0, ',', ' ') }} <small>MGA</small></strong></div>
            <div><span class="finance-label">Dépenses</span><strong class="expense-text">{{ number_format($stats['expenses'], 0, ',', ' ') }} <small>MGA</small></strong></div>
            <div class="margin-box"><span class="finance-label">Marge simplifiée</span><strong>{{ number_format($stats['margin'], 0, ',', ' ') }} <small>MGA</small></strong></div>
        </div>
        <div class="finance-bar"><span style="width: {{ ($stats['income'] + $stats['expenses']) > 0 ? min(100, round($stats['income'] / ($stats['income'] + $stats['expenses']) * 100)) : 0 }}%"></span></div>
        <div class="bar-legend"><span><i class="legend-income"></i> Recettes</span><span><i class="legend-expense"></i> Dépenses</span></div>
    </section>
    <section class="panel recommendation-panel">
        <div class="panel-heading"><div><span class="eyebrow">AIDE À LA DÉCISION</span><h2>À surveiller</h2></div><span class="spark-icon">✦</span></div>
        @foreach ($stats['recommendations'] as $recommendation)
            <div class="recommendation"><span class="recommendation-icon">!</span><p>{{ $recommendation }}</p></div>
        @endforeach
        <p class="disclaimer">Indications calculées à partir des données saisies; elles ne remplacent pas l’avis d’un technicien.</p>
    </section>
</div>

<section class="panel activity-panel">
    <div class="panel-heading"><div><span class="eyebrow">TRAÇABILITÉ</span><h2>Activités récentes</h2></div><a class="text-link" href="{{ route('operations.activites') }}">Tout l’historique <span>→</span></a></div>
    @if ($stats['recent_activities']->isEmpty())
        <div class="empty-state"><span>☷</span><strong>Aucune activité enregistrée</strong><p>Les prochaines opérations apparaîtront ici.</p></div>
    @else
        <div class="activity-list">
            @foreach ($stats['recent_activities'] as $activity)
                <div class="activity-row"><span class="activity-marker">{{ $activity->type_activite === 'alimentation' ? '↗' : ($activity->type_activite === 'mortalite' ? '!' : '◷') }}</span><div class="activity-description"><strong>{{ ucfirst(str_replace('_', ' ', $activity->type_activite)) }}</strong><small>{{ optional($activity->bassin)->nom }} · {{ optional($activity->utilisateur)->first_name }} {{ optional($activity->utilisateur)->name }}</small></div><span class="activity-detail">{{ $activity->description ?: ($activity->nombre_morts ? $activity->nombre_morts.' mortalité(s)' : '') }}</span><time>{{ optional($activity->date_activite)->format('d/m H:i') }}</time></div>
            @endforeach
        </div>
    @endif
</section>
<div class="dashboard-footnote"><span>ⓘ</span> Les indicateurs de biomasse et de survie sont des estimations calculées à partir des dernières données de lot disponibles.</div>
@endsection
