@extends('layouts.app')

@section('title', 'Nouvelle opération financière')

@section('content')
<div class="page-heading compact-heading"><div><span class="eyebrow">SUIVI FINANCIER</span><h1>Nouvelle opération</h1><p>Enregistrez une dépense ou une recette en Ariary (MGA).</p></div></div>
@if ($errors->any())<div class="form-errors"><strong>Opération non enregistrée</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form class="panel form-panel" method="POST" action="{{ route('operations.finances.store') }}">
    @csrf
    <div class="form-grid">
        <div class="form-field"><label for="type_operation">Type *</label><select id="type_operation" name="type_operation" required><option value="depense" {{ old('type_operation') === 'depense' ? 'selected' : '' }}>Dépense</option><option value="recette" {{ old('type_operation') === 'recette' ? 'selected' : '' }}>Recette</option></select></div>
        <div class="form-field"><label for="categorie">Catégorie *</label><select id="categorie" name="categorie" required>@foreach (['aliment' => 'Alimentation', 'materiel' => 'Matériel', 'entretien' => 'Entretien', 'transport' => 'Transport', 'main_oeuvre' => 'Main-d’œuvre', 'vente_poissons' => 'Vente de poissons', 'autre' => 'Autre'] as $value => $label)<option value="{{ $value }}" {{ old('categorie') === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
        <div class="form-field full"><label for="libelle">Libellé *</label><input id="libelle" name="libelle" maxlength="180" required value="{{ old('libelle') }}" placeholder="Ex. Achat de granulés pour tilapia"></div>
        <div class="form-field"><label for="montant">Montant (MGA) *</label><input id="montant" name="montant" type="number" min="0.01" step="0.01" required value="{{ old('montant') }}"></div>
        <div class="form-field"><label for="date_operation">Date *</label><input id="date_operation" name="date_operation" type="date" required value="{{ old('date_operation', now()->toDateString()) }}"></div>
        <div class="form-field full"><label for="campagne_id">Campagne associée</label><select id="campagne_id" name="campagne_id"><option value="">Aucune campagne</option>@foreach ($campaigns as $campaign)<option value="{{ $campaign->id }}" {{ (string) old('campagne_id', $selectedCampaignId) === (string) $campaign->id ? 'selected' : '' }}>{{ $campaign->nom }} · {{ $campaign->bassin->nom }}</option>@endforeach</select></div>
        <div class="form-field"><label for="reference">Référence</label><input id="reference" name="reference" maxlength="100" value="{{ old('reference') }}"></div>
        <div class="form-field"><label for="observations">Observations</label><textarea id="observations" name="observations" maxlength="5000">{{ old('observations') }}</textarea></div>
    </div>
    <div class="form-actions"><a class="button button-cancel" href="{{ route('operations.finances') }}">Annuler</a><button class="button button-primary" type="submit">Enregistrer</button></div>
</form>
@endsection
