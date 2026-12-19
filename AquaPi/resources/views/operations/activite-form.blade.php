@extends('layouts.app')

@section('title', 'Nouvelle activité')

@section('content')
<div class="page-heading compact-heading"><div><span class="eyebrow">SUIVI QUOTIDIEN</span><h1>Enregistrer une activité</h1><p>Les pesées et mortalités mettent à jour le lot avec contrôle transactionnel.</p></div></div>
@if ($errors->any())<div class="form-errors"><strong>Activité non enregistrée</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if ($bassins->isEmpty())
    <div class="panel empty-state"><span>☷</span><strong>Aucun bassin disponible</strong><p>Créez d’abord un bassin pour enregistrer une activité.</p></div>
@else
<form class="panel form-panel" method="POST" action="{{ route('operations.activites.store') }}" id="activity-form">
    @csrf
    <div class="form-grid">
        <div class="form-field"><label for="type_activite">Type d’activité *</label><select id="type_activite" name="type_activite" required>@foreach (['pesee' => 'Pesée / croissance', 'mortalite' => 'Mortalité', 'nettoyage' => 'Nettoyage', 'traitement' => 'Traitement', 'entretien' => 'Entretien', 'changement_eau' => 'Changement d’eau', 'autre' => 'Autre'] as $value => $label)<option value="{{ $value }}" {{ old('type_activite') === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
        <div class="form-field"><label for="date_activite">Date et heure *</label><input id="date_activite" name="date_activite" type="datetime-local" required value="{{ old('date_activite', now()->format('Y-m-d\TH:i')) }}"></div>
        <div class="form-field full"><label for="bassin_id">Bassin *</label><select id="bassin_id" name="bassin_id" required><option value="">Sélectionner un bassin</option>@foreach ($bassins as $bassin)<option value="{{ $bassin->id }}" {{ (string) old('bassin_id', $selectedBasinId) === (string) $bassin->id ? 'selected' : '' }}>{{ $bassin->nom }}</option>@endforeach</select></div>
        <div class="form-field full" data-production-field><label for="campagne_id">Campagne en cours <span data-required-mark>*</span></label><select id="campagne_id" name="campagne_id"><option value="">Sélectionner une campagne</option>@foreach ($campaigns as $campaign)<option data-basin="{{ $campaign->bassin_id }}" value="{{ $campaign->id }}" {{ (string) old('campagne_id', $selectedCampaignId) === (string) $campaign->id ? 'selected' : '' }}>{{ $campaign->nom }} · {{ $campaign->bassin->nom }}</option>@endforeach</select></div>
        <div class="form-field full" data-production-field><label for="lot_poisson_id">Lot concerné <span data-required-mark>*</span></label><select id="lot_poisson_id" name="lot_poisson_id"><option value="">Sélectionner un lot</option>@foreach ($lots as $lot)<option data-campaign="{{ $lot->campagne_id }}" value="{{ $lot->id }}" {{ (string) old('lot_poisson_id', $selectedLotId) === (string) $lot->id ? 'selected' : '' }}>{{ $lot->campagne->nom }} · {{ number_format($lot->quantite_actuelle, 0, ',', ' ') }} poissons restants</option>@endforeach</select></div>
        <div class="form-field" data-mortality-field><label for="nombre_morts">Nombre de poissons morts *</label><input id="nombre_morts" name="nombre_morts" type="number" min="1" step="1" value="{{ old('nombre_morts') }}"></div>
        <div class="form-field" data-weighing-field><label for="nombre_poissons_mesures">Poissons mesurés *</label><input id="nombre_poissons_mesures" name="nombre_poissons_mesures" type="number" min="1" step="1" value="{{ old('nombre_poissons_mesures') }}"></div>
        <div class="form-field" data-weighing-field><label for="poids_moyen_g">Poids moyen (g) *</label><input id="poids_moyen_g" name="poids_moyen_g" type="number" min="0.01" step="0.01" value="{{ old('poids_moyen_g') }}"></div>
        <div class="form-field" data-weighing-field><label for="taille_moyenne_cm">Taille moyenne (cm)</label><input id="taille_moyenne_cm" name="taille_moyenne_cm" type="number" min="0.01" step="0.01" value="{{ old('taille_moyenne_cm') }}"></div>
        <div class="form-field full"><label for="description">Observations</label><textarea id="description" name="description" maxlength="5000" placeholder="Décrivez l’intervention et les constats…">{{ old('description') }}</textarea></div>
    </div>
    <div class="campaign-state-note">L’alimentation avec diminution effective du stock se saisit depuis <a class="text-link" href="{{ route('operations.stocks.mouvements.create') }}">un mouvement de stock</a>.</div>
    <div class="form-actions"><a class="button button-cancel" href="{{ route('operations.activites') }}">Annuler</a><button class="button button-primary" type="submit">Enregistrer l’activité</button></div>
</form>
<script>
(function () {
    var type = document.getElementById('type_activite');
    var basin = document.getElementById('bassin_id');
    var campaign = document.getElementById('campagne_id');
    var lot = document.getElementById('lot_poisson_id');
    function refresh() {
        var production = type.value === 'pesee' || type.value === 'mortalite';
        document.querySelectorAll('[data-production-field]').forEach(function (el) { el.hidden = !production; });
        document.querySelectorAll('[data-mortality-field]').forEach(function (el) { el.hidden = type.value !== 'mortalite'; });
        document.querySelectorAll('[data-weighing-field]').forEach(function (el) { el.hidden = type.value !== 'pesee'; });
        campaign.required = production;
        lot.required = production;
        document.querySelectorAll('#campagne_id option[data-basin]').forEach(function (option) {
            option.hidden = basin.value !== '' && option.dataset.basin !== basin.value;
        });
        document.querySelectorAll('#lot_poisson_id option[data-campaign]').forEach(function (option) {
            option.hidden = campaign.value !== '' && option.dataset.campaign !== campaign.value;
        });
    }
    type.addEventListener('change', refresh);
    basin.addEventListener('change', function () { campaign.value = ''; lot.value = ''; refresh(); });
    campaign.addEventListener('change', function () { lot.value = ''; refresh(); });
    refresh();
})();
</script>
@endif
@endsection
