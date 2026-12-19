@extends('layouts.app')

@section('title', $campagne->exists ? 'Modifier une campagne' : 'Nouvelle campagne')

@section('content')
<div class="page-heading compact-heading"><div><span class="eyebrow">CYCLE DE PRODUCTION</span><h1>{{ $campagne->exists ? 'Modifier la campagne' : 'Créer une campagne' }}</h1><p>Un bassin ne peut accueillir qu’une seule campagne en cours à la fois.</p></div></div>
@if ($errors->any())<div class="form-errors"><strong>Vérifiez les champs suivants</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form class="panel form-panel" method="POST" action="{{ $campagne->exists ? route('operations.campagnes.update', $campagne) : route('operations.campagnes.store') }}">
    @csrf
    @if ($campagne->exists) @method('PUT') @endif
    <div class="form-grid">
        <div class="form-field full"><label for="nom">Nom de la campagne *</label><input id="nom" name="nom" maxlength="120" required value="{{ old('nom', $campagne->nom) }}" placeholder="Ex. Tilapia - cycle 2026-02"></div>
        <div class="form-field"><label for="bassin_id">Bassin *</label><select id="bassin_id" name="bassin_id" required><option value="">Sélectionner un bassin</option>@foreach ($bassins as $bassin)<option value="{{ $bassin->id }}" {{ (string) old('bassin_id', $campagne->bassin_id) === (string) $bassin->id ? 'selected' : '' }}>{{ $bassin->nom }} · {{ ucfirst($bassin->statut) }}</option>@endforeach</select></div>
        <div class="form-field"><label for="espece_id">Espèce *</label><select id="espece_id" name="espece_id" required><option value="">Sélectionner une espèce</option>@foreach ($especes as $espece)<option value="{{ $espece->id }}" {{ (string) old('espece_id', $campagne->espece_id) === (string) $espece->id ? 'selected' : '' }}>{{ $espece->nom }}</option>@endforeach</select></div>
        <div class="form-field"><label for="date_debut">Date de début *</label><input id="date_debut" name="date_debut" type="date" required value="{{ old('date_debut', optional($campagne->date_debut)->format('Y-m-d')) }}"></div>
        <div class="form-field"><label for="date_fin_prevue">Fin prévisionnelle</label><input id="date_fin_prevue" name="date_fin_prevue" type="date" value="{{ old('date_fin_prevue', optional($campagne->date_fin_prevue)->format('Y-m-d')) }}"></div>
        @if ($campagne->exists)
        <div class="form-field"><label for="date_fin_reelle">Fin réelle</label><input id="date_fin_reelle" name="date_fin_reelle" type="date" value="{{ old('date_fin_reelle', optional($campagne->date_fin_reelle)->format('Y-m-d')) }}"></div>
        @endif
        <div class="form-field"><label for="statut">Statut *</label><select id="statut" name="statut" required>@foreach (['prevue' => 'Prévue', 'en_cours' => 'En cours', 'terminee' => 'Terminée', 'annulee' => 'Annulée'] as $value => $label)<option value="{{ $value }}" {{ old('statut', $campagne->statut ?: 'prevue') === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
        <div class="form-field"><label for="objectif_production_kg">Objectif de production (kg)</label><input id="objectif_production_kg" name="objectif_production_kg" type="number" min="0" step="0.01" value="{{ old('objectif_production_kg', $campagne->objectif_production_kg) }}"></div>
        <div class="form-field full"><label for="observations">Observations</label><textarea id="observations" name="observations" maxlength="5000">{{ old('observations', $campagne->observations) }}</textarea></div>
    </div>
    <div class="form-actions"><a class="button button-cancel" href="{{ route('operations.campagnes') }}">Annuler</a><button class="button button-primary" type="submit">{{ $campagne->exists ? 'Enregistrer' : 'Créer la campagne' }}</button></div>
</form>
@if ($campagne->exists && $campagne->statut === 'en_cours')
    @if ($campagne->lotPoisson)
        <div class="campaign-state-note">Lot associé : <strong>{{ number_format($campagne->lotPoisson->quantite_actuelle, 0, ',', ' ') }} poissons</strong> actuellement estimés.</div>
    @else
        <a class="inline-lot-link" href="{{ route('operations.lots.create', ['campagne_id' => $campagne->id]) }}">Créer le lot de poissons de cette campagne →</a>
    @endif
@endif
@endsection
