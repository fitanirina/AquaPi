@extends('layouts.app')

@section('title', 'Nouveau lot de poissons')

@section('content')
<div class="page-heading compact-heading"><div><span class="eyebrow">MISE EN CHARGE</span><h1>Créer un lot de poissons</h1><p>Un lot unique est associé à chaque campagne; l’effectif restant commence à l’effectif initial.</p></div></div>
@if ($errors->any())<div class="form-errors"><strong>Vérifiez les champs suivants</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if ($campaigns->isEmpty())
    <div class="panel empty-state"><span>◷</span><strong>Aucune campagne active sans lot</strong><p>Créez d’abord une campagne en cours, puis revenez ici.</p><a class="inline-lot-link" href="{{ route('operations.campagnes.create') }}">Créer une campagne →</a></div>
@else
<form class="panel form-panel" method="POST" action="{{ route('operations.lots.store') }}">
    @csrf
    <div class="form-grid">
        <div class="form-field full"><label for="campagne_id">Campagne active *</label><select id="campagne_id" name="campagne_id" required><option value="">Sélectionner une campagne</option>@foreach ($campaigns as $campagne)<option value="{{ $campagne->id }}" {{ (string) old('campagne_id', $selectedCampaignId) === (string) $campagne->id ? 'selected' : '' }}>{{ $campagne->nom }} · {{ $campagne->bassin->nom }} · {{ $campagne->espece->nom }}</option>@endforeach</select></div>
        <div class="form-field"><label for="date_empoissonnement">Date d’empoissonnement *</label><input id="date_empoissonnement" name="date_empoissonnement" type="date" required value="{{ old('date_empoissonnement', now()->toDateString()) }}"></div>
        <div class="form-field"><label for="quantite_initiale">Nombre initial de poissons *</label><input id="quantite_initiale" name="quantite_initiale" type="number" min="1" step="1" required value="{{ old('quantite_initiale') }}" placeholder="1200"></div>
        <div class="form-field"><label for="poids_moyen_initial_g">Poids moyen initial (g)</label><input id="poids_moyen_initial_g" name="poids_moyen_initial_g" type="number" min="0.01" step="0.01" value="{{ old('poids_moyen_initial_g') }}"></div>
        <div class="form-field full"><label for="observations">Observations</label><textarea id="observations" name="observations" maxlength="5000">{{ old('observations') }}</textarea></div>
    </div>
    <div class="form-actions"><a class="button button-cancel" href="{{ route('operations.campagnes') }}">Annuler</a><button class="button button-primary" type="submit">Créer le lot</button></div>
</form>
@endif
@endsection
