@extends('layouts.app')

@section('title', 'Tableau de bord')

@section('content')
<div class="page-heading">
    <div><span class="eyebrow">VUE D’ENSEMBLE</span><h1>Bonjour, {{ auth()->user()->first_name ?: auth()->user()->name }}</h1><p>{{ $exploitation->nom }} <span class="dot-separator">·</span> {{ now()->translatedFormat('l j F Y') }}</p></div>
    <span class="status-pill status-live"><i></i> Exploitation active</span>
</div>

<section class="field-brief" aria-label="Carnet de bord du jour">
    <div class="field-brief-copy"><span class="eyebrow">CARNET DE BORD · {{ now()->format('d.m') }}</span><h2>{{ $stats['active_alerts'] > 0 ? 'Un point d’attention sur le terrain' : 'Le site est prêt pour sa tournée' }}</h2><p>{{ $stats['recommendations'][0] }}</p></div>
    <a class="field-brief-link" href="{{ route('operations.aquamap') }}">Ouvrir la carte complète <span>↗</span></a>
</section>

<section class="pond-atlas panel" aria-labelledby="pond-atlas-title">
    <div class="panel-heading"><div><span class="eyebrow">ATLAS DU SITE</span><h2 id="pond-atlas-title">Vos bassins, d’un regard</h2></div><div class="pond-atlas-legend"><span><i class="occupied"></i>En production</span><span><i class="available"></i>Disponible</span><span><i class="maintenance"></i>Maintenance</span></div></div>
    @if($stats['basin_overview']->isEmpty())<div class="pond-atlas-empty">Aucun bassin n’est encore cartographié. <a href="{{ route('operations.bassins.create') }}">Créer le premier bassin →</a></div>@else
    <div class="pond-atlas-grid">
        @foreach($stats['basin_overview'] as $pond)
            @php($pondState = $pond->statut === 'maintenance' ? 'maintenance' : ($pond->statut === 'occupe' ? 'occupied' : 'available'))
            <a class="pond-atlas-tile {{ $pondState }}" href="{{ route('operations.aquamap') }}"><span class="pond-atlas-water" aria-hidden="true"></span><span class="pond-atlas-name">{{ $pond->nom }}</span><span class="pond-atlas-state">{{ ['occupe' => 'En production', 'disponible' => 'Disponible', 'maintenance' => 'Maintenance'][$pond->statut] ?? ucfirst($pond->statut) }}</span></a>
        @endforeach
    </div>@endif
</section>

<div class="metric-grid">
    <article class="metric-card"><div class="metric-top"><span class="metric-label">Bassins</span><span class="metric-symbol aqua">◉</span></div><strong>{{ $stats['basin_count'] }}</strong><small>{{ $stats['occupied_basin_count'] }} occupé(s) · {{ $stats['available_basin_count'] }} disponible(s) · {{ $stats['maintenance_basin_count'] }} en maintenance</small><div class="mini-track"><span style="width: {{ $stats['basin_count'] ? min(100, round($stats['occupied_basin_count'] / $stats['basin_count'] * 100)) : 0 }}%"></span></div></article>
    <article class="metric-card"><div class="metric-top"><span class="metric-label">Campagnes en cours</span><span class="metric-symbol green">↗</span></div><strong>{{ $stats['active_campaigns'] }}</strong><small>Cycles de production actifs</small><div class="metric-accent green-accent"></div></article>
    <article class="metric-card"><div class="metric-top"><span class="metric-label">Effectif estimé</span><span class="metric-symbol blue">♧</span></div><strong>{{ number_format($stats['fish_count'], 0, ',', ' ') }}</strong><small>Poissons actuellement suivis</small><div class="metric-accent blue-accent"></div></article>
    <article class="metric-card"><div class="metric-top"><span class="metric-label">Biomasse estimée</span><span class="metric-symbol aqua">≈</span></div><strong>{{ number_format($stats['biomass_kg'], 1, ',', ' ') }} <small class="unit">kg</small></strong><small>Estimation basée sur le poids moyen</small><div class="metric-accent aqua-accent"></div></article>
    <article class="metric-card"><div class="metric-top"><span class="metric-label">Survie estimée</span><span class="metric-symbol green">%</span></div><strong>{{ $stats['survival_rate'] === null ? '—' : number_format($stats['survival_rate'], 1, ',', ' ') }}@if ($stats['survival_rate'] !== null)<small class="unit">%</small>@endif</strong><small>Mortalités enregistrées déduites; récoltes exclues</small><div class="mini-track"><span class="green-track" style="width: {{ min(100, $stats['survival_rate'] ?? 0) }}%"></span></div></article>
    <article class="metric-card {{ $stats['active_alerts'] ? 'metric-warning' : '' }}"><div class="metric-top"><span class="metric-label">Alertes actives</span><span class="metric-symbol orange">!</span></div><strong>{{ $stats['active_alerts'] }}</strong><small>{{ $stats['critical_alerts'] }} critique(s) non résolue(s)</small><div class="metric-accent orange-accent"></div></article>
</div>

<div class="dashboard-grid">
    <section class="panel finance-panel">
        <div class="panel-heading"><div><span class="eyebrow">SUIVI FINANCIER</span><h2>Équilibre de l’exploitation</h2></div><a class="text-link" href="{{ route('operations.finances') }}">Voir les opérations <span>→</span></a></div>
        <div class="finance-summary">
            <div><span class="finance-label">Recettes encaissées</span><strong class="income-text">{{ number_format($stats['income'], 0, ',', ' ') }} <small>MGA</small></strong>@if(($stats['billed_value'] ?? 0) > 0)<small class="finance-note">Valeur facturée non encaissée : {{ number_format($stats['billed_value'], 0, ',', ' ') }} MGA</small>@endif</div>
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

<div class="dashboard-grid">
    <section class="panel data-panel dashboard-table-panel">
        <div class="panel-heading"><div><span class="eyebrow">PRODUCTION</span><h2>Résultats des campagnes</h2></div><a class="text-link" href="{{ route('operations.campagnes') }}">Toutes les campagnes <span>→</span></a></div>
        @if ($stats['campaign_performance']->isEmpty())<div class="empty-state"><strong>Aucune campagne enregistrée</strong><p>Les résultats apparaîtront après les premières récoltes.</p></div>@else
        <div class="table-wrap"><table><thead><tr><th>Campagne</th><th>Récolte</th><th>Objectif</th><th>Marge</th></tr></thead><tbody>
        @foreach ($stats['campaign_performance'] as $campaign)<tr><td><a class="table-action" href="{{ route('operations.campagnes.show', $campaign['id']) }}">{{ $campaign['name'] }} <span>→</span></a><small>{{ $campaign['basin'] }} · {{ $campaign['species'] }}</small></td><td>{{ number_format($campaign['harvested_kg'], 1, ',', ' ') }} kg</td><td>{{ $campaign['goal_rate'] === null ? 'Non défini' : number_format($campaign['goal_rate'], 1, ',', ' ').' %' }}</td><td>{{ number_format($campaign['margin'], 0, ',', ' ') }} MGA</td></tr>@endforeach
        </tbody></table></div><p class="disclaimer">Classement indicatif par production récoltée. Les campagnes sans récolte ne sont pas des échecs; elles peuvent être en cours.</p>@endif
    </section>
    <section class="panel data-panel dashboard-table-panel">
        <div class="panel-heading"><div><span class="eyebrow">GESTION DES STOCKS</span><h2>À réapprovisionner</h2></div><a class="text-link" href="{{ route('operations.stocks', ['critique' => 1]) }}">Voir les stocks <span>→</span></a></div>
        @if ($stats['critical_stock_items']->isEmpty())<div class="empty-state"><strong>Aucun stock critique détecté</strong><p>Les intrants sont au-dessus de leur seuil minimum.</p></div>@else
        <div class="table-wrap"><table><thead><tr><th>Intrant</th><th>Disponible</th><th>Minimum</th><th>État</th></tr></thead><tbody>
        @foreach ($stats['critical_stock_items'] as $intrant)<tr><td>{{ $intrant->nom }}</td><td>{{ $intrant->quantite_stock }} {{ $intrant->unite }}</td><td>{{ $intrant->stock_minimum }} {{ $intrant->unite }}</td><td><span class="status-pill metric-warning">{{ ['epuise' => 'Épuisé', 'faible' => 'Stock faible', 'au_seuil' => 'Au seuil', 'suffisant' => 'Suffisant'][$intrant->stockState()] }}</span></td></tr>@endforeach
        </tbody></table></div>@endif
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
