@extends('layouts.app')
@section('title', 'Alertes')
@section('content')
<div class="page-heading compact-heading"><div><span class="eyebrow">QUALITÉ DE L’EAU</span><h1>Alertes</h1><p>Anomalies à examiner et à traiter.</p></div></div>
@if (session('status'))<div class="panel" role="status">{{ session('status') }}</div>@endif
<section class="panel data-panel"><div class="table-wrap"><table><thead><tr><th>Détectée</th><th>Gravité</th><th>Type</th><th>Bassin</th><th>Statut</th><th>Détail</th><th>Traitement</th></tr></thead><tbody>
@forelse ($items as $alert)<tr><td>{{ optional($alert->date_detection)->format('d/m/Y H:i') }}</td><td>{{ $alert->gravite }}</td><td>{{ $alert->type_alerte }} · {{ $alert->parametre }}</td><td>{{ optional($alert->bassin)->nom }}</td><td>{{ $alert->statut }}</td><td>{{ $alert->message }}</td><td>@if (in_array($alert->statut, ['active', 'en_cours'], true) && auth()->user()->can('update', $alert))<form method="POST" action="{{ route('operations.alertes.resolve', $alert) }}">@csrf @method('PATCH')<input type="text" name="commentaire_resolution" maxlength="1000" placeholder="Commentaire (facultatif)"><button class="button button-secondary" type="submit">Résoudre</button></form>@elseif ($alert->traitee_par_id){{ optional($alert->traiteePar)->name ?: 'Traité' }} @if ($alert->commentaire_resolution) — {{ $alert->commentaire_resolution }} @endif @else — @endif</td></tr>@empty<tr><td colspan="7">Aucune alerte.</td></tr>@endforelse
</tbody></table></div><div class="pagination-wrap">{{ $items->links() }}</div></section>
@endsection
