@extends('layouts.app')
@section('title', 'Mesures de qualité de l’eau')
@section('content')
<div class="page-heading compact-heading"><div><span class="eyebrow">QUALITÉ DE L’EAU</span><h1>Mesures d’eau</h1><p>Saisissez une mesure terrain ou consultez l’historique reçu des capteurs.</p></div></div>
@if (session('status'))<div class="flash-success" role="status">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="form-errors" role="alert">{{ $errors->first() }}</div>@endif
<section class="panel data-panel admin-create-panel"><div class="panel-heading"><div><span class="eyebrow">SAISIE TERRAIN</span><h2>Nouvelle mesure</h2></div></div><form method="POST" action="{{ route('operations.water.measurements.store') }}" class="form-grid">@csrf
<label>Capteur<select name="capteur_id" required><option value="">Choisir un capteur</option>@foreach ($sensors as $sensor)<option value="{{ $sensor->id }}" {{ (string) old('capteur_id') === (string) $sensor->id ? 'selected' : '' }}>{{ $sensor->identifiant }} · {{ optional($sensor->bassin)->nom }}</option>@endforeach</select></label>
<label>Date et heure<input type="datetime-local" name="date_mesure" value="{{ old('date_mesure', now()->format('Y-m-d\TH:i')) }}" required></label>
<label>Température (°C)<input type="number" name="temperature" step="0.01" min="-5" max="60" value="{{ old('temperature') }}"></label>
<label>pH<input type="number" name="ph" step="0.01" min="0" max="14" value="{{ old('ph') }}"></label>
<label>Oxygène dissous (mg/L)<input type="number" name="oxygene_dissous" step="0.01" min="0" max="40" value="{{ old('oxygene_dissous') }}"></label>
<label>Transparence (cm)<input type="number" name="transparence_cm" step="0.1" min="0" max="1000" value="{{ old('transparence_cm') }}"></label>
<button class="button button-primary" type="submit">Enregistrer la mesure</button></form></section>
<section class="panel data-panel"><div class="panel-heading table-section-heading"><div><span class="eyebrow">HISTORIQUE</span><h2>Mesures enregistrées</h2></div></div><div class="table-meta"><span>{{ $items->total() }} mesure(s)</span><span>Page {{ $items->currentPage() }} / {{ max(1, $items->lastPage()) }}</span></div><div class="table-wrap"><table><thead><tr><th>Date</th><th>Bassin / capteur</th><th>Température</th><th>pH</th><th>Oxygène</th><th>Transparence</th><th>Alertes</th></tr></thead><tbody>
@forelse ($items as $measurement)<tr><td>{{ optional($measurement->date_mesure)->format('d/m/Y H:i') }}</td><td>{{ optional(optional($measurement->capteur)->bassin)->nom }} · {{ optional($measurement->capteur)->identifiant }}</td><td>{{ $measurement->temperature ?? '—' }} °C</td><td>{{ $measurement->ph ?? '—' }}</td><td>{{ $measurement->oxygene_dissous ?? '—' }} mg/L</td><td>{{ $measurement->transparence_cm ?? '—' }} cm</td><td>{{ $measurement->alertes->count() }}</td></tr>@empty<tr><td colspan="7">Aucune mesure enregistrée.</td></tr>@endforelse
</tbody></table></div><div class="pagination-wrap">{{ $items->links() }}</div></section>
@endsection
