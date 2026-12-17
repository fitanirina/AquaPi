@extends('layouts.app')

@section('title', 'Nouvelle récolte')

@section('content')
<div class="page-heading compact-heading"><div><span class="eyebrow">PRODUCTION PISCICOLE</span><h1>Enregistrer une récolte</h1><p>La quantité restante du lot est vérifiée et mise à jour de manière atomique.</p></div></div>
@if ($errors->any())<div class="form-errors"><strong>Récolte non enregistrée</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if ($lots->isEmpty())
    <div class="panel empty-state"><span>◉</span><strong>Aucun lot disponible pour une récolte</strong><p>Il faut un lot associé à une campagne en cours.</p></div>
@else
<form class="panel form-panel" method="POST" action="{{ route('operations.recoltes.store') }}">
    @csrf
    <div class="form-grid">
        <div class="form-field full"><label for="lot_poisson_id">Lot *</label><select id="lot_poisson_id" name="lot_poisson_id" required><option value="">Sélectionner un lot</option>@foreach ($lots as $lot)<option value="{{ $lot->id }}" {{ (string) old('lot_poisson_id', $selectedLotId) === (string) $lot->id ? 'selected' : '' }}>{{ $lot->campagne->nom }} · {{ $lot->campagne->bassin->nom }} · {{ number_format($lot->quantite_actuelle, 0, ',', ' ') }} poissons disponibles</option>@endforeach</select></div>
        <div class="form-field"><label for="date_recolte">Date et heure *</label><input id="date_recolte" name="date_recolte" type="datetime-local" required value="{{ old('date_recolte', now()->format('Y-m-d\TH:i')) }}"></div>
        <div class="form-field"><label for="nombre_poissons">Nombre récolté *</label><input id="nombre_poissons" name="nombre_poissons" type="number" min="1" step="1" required value="{{ old('nombre_poissons') }}"></div>
        <div class="form-field"><label for="poids_total_kg">Poids total (kg) *</label><input id="poids_total_kg" name="poids_total_kg" type="number" min="0.001" step="0.001" required value="{{ old('poids_total_kg') }}"></div>
        <div class="form-field"><label for="prix_total">Prix total éventuel (MGA)</label><input id="prix_total" name="prix_total" type="number" min="0" step="0.01" value="{{ old('prix_total') }}"><span class="field-hint">Un revenu financier est créé automatiquement si un prix positif est saisi.</span></div>
        <div class="form-field full"><label for="observations">Observations</label><textarea id="observations" name="observations" maxlength="5000">{{ old('observations') }}</textarea></div>
    </div>
    <div class="form-actions"><a class="button button-cancel" href="{{ route('operations.recoltes') }}">Annuler</a><button class="button button-primary" type="submit">Enregistrer la récolte</button></div>
</form>
@endif
@endsection
