@extends('layouts.app')
@section('title', 'Administration de la plateforme')
@section('content')
<div class="page-heading compact-heading"><div><span class="eyebrow">ADMINISTRATION SAAS</span><h1>Vue d’ensemble</h1><p>État des exploitations clientes et de leurs accès AquaPi.</p></div><div class="heading-actions"><a class="button button-secondary" href="{{ route('platform.users') }}">Annuaire utilisateurs</a><a class="button button-primary" href="{{ route('platform.exploitations') }}">Gérer les exploitations</a></div></div>
<div class="metric-grid">
    <article class="metric-card"><div class="metric-top"><span class="metric-label">Exploitations actives</span><span class="metric-symbol green">✓</span></div><strong>{{ number_format($stats['farms_active'], 0, ',', ' ') }}</strong><small>sur {{ number_format($stats['farms_total'], 0, ',', ' ') }} au total</small></article>
    <article class="metric-card"><div class="metric-top"><span class="metric-label">Exploitations suspendues</span><span class="metric-symbol orange">!</span></div><strong>{{ number_format($stats['farms_inactive'], 0, ',', ' ') }}</strong><small>Accès opérationnel désactivé</small></article>
    <article class="metric-card"><div class="metric-top"><span class="metric-label">Comptes clients actifs</span><span class="metric-symbol aqua">♙</span></div><strong>{{ number_format($stats['users_active'], 0, ',', ' ') }}</strong><small>{{ number_format($stats['users_total'], 0, ',', ' ') }} comptes clients au total</small></article>
    <article class="metric-card"><div class="metric-top"><span class="metric-label">Nouveaux comptes ce mois</span><span class="metric-symbol blue">+</span></div><strong>{{ number_format($stats['users_new_month'], 0, ',', ' ') }}</strong><small>Depuis le début du mois</small></article>
</div>
<section class="panel activity-panel"><div class="panel-heading"><div><span class="eyebrow">ACTIVITÉ RÉCENTE</span><h2>Dernières exploitations créées</h2></div><a class="text-link" href="{{ route('platform.exploitations') }}">Voir toutes <span>→</span></a></div>
<div class="table-wrap"><table><thead><tr><th>Exploitation</th><th>Responsable</th><th>Créée le</th><th>Comptes</th><th>État</th><th></th></tr></thead><tbody>
@forelse ($recentFarms as $farm)<tr><td><strong>{{ $farm->nom }}</strong></td><td>{{ $farm->responsable ?: '—' }}</td><td>{{ optional($farm->created_at)->format('d/m/Y') ?: '—' }}</td><td>{{ $farm->users_count }}</td><td><span class="status-pill"><i></i>{{ $farm->statut === 'active' ? 'Active' : 'Suspendue' }}</span></td><td><a class="table-action" href="{{ route('platform.exploitation.users', $farm) }}">Comptes →</a></td></tr>@empty<tr><td colspan="6"><div class="empty-state"><strong>Aucune exploitation</strong><p>Créez la première exploitation cliente.</p></div></td></tr>@endforelse
</tbody></table></div></section>
@endsection
