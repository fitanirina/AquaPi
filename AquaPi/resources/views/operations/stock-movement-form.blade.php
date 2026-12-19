@extends('layouts.app')

@section('title', 'Mouvement de stock')

@section('content')
<div class="page-heading compact-heading"><div><span class="eyebrow">TRAÇABILITÉ DES INTRANTS</span><h1>Enregistrer un mouvement</h1><p>Une entrée ou une sortie met à jour le stock dans une transaction sécurisée.</p></div></div>
@if ($errors->any())<div class="form-errors"><strong>Mouvement non enregistré</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if ($intrants->isEmpty())
    <div class="panel empty-state"><span>▤</span><strong>Aucun intrant actif</strong><p>Ajoutez d’abord un intrant dans la gestion de stock.</p></div>
@else
<form class="panel form-panel" method="POST" action="{{ route('operations.stocks.mouvements.store') }}">
    @csrf
    <div class="form-grid">
        <div class="form-field full"><label for="intrant_id">Intrant *</label><select id="intrant_id" name="intrant_id" required><option value="">Sélectionner un intrant</option>@foreach ($intrants as $intrant)<option value="{{ $intrant->id }}" {{ (string) old('intrant_id', $selectedIntrantId) === (string) $intrant->id ? 'selected' : '' }}>{{ $intrant->nom }} · {{ $intrant->quantite_stock }} {{ $intrant->unite }} disponibles</option>@endforeach</select></div>
        <div class="form-field"><label for="type_mouvement">Type de mouvement *</label><select id="type_mouvement" name="type_mouvement" required><option value="sortie" {{ old('type_mouvement') === 'sortie' ? 'selected' : '' }}>Sortie / consommation</option>@if (in_array(auth()->user()->role, ['admin', 'responsable'], true))<option value="entree" {{ old('type_mouvement') === 'entree' ? 'selected' : '' }}>Entrée / approvisionnement</option><option value="ajustement" {{ old('type_mouvement') === 'ajustement' ? 'selected' : '' }}>Ajustement après inventaire</option>@endif</select></div>
        <div class="form-field"><label id="quantity-label" for="quantite">Quantité *</label><input id="quantite" name="quantite" type="number" min="0.001" step="0.001" required value="{{ old('quantite') }}" placeholder="5.000"><span id="quantity-hint" class="field-hint"></span></div>
        @if (in_array(auth()->user()->role, ['admin', 'responsable'], true))<div class="form-field full" id="supplier-field"><label for="fournisseur_id">Fournisseur (pour une entrée)</label><select id="fournisseur_id" name="fournisseur_id"><option value="">Non renseigné</option>@foreach ($suppliers as $supplier)<option value="{{ $supplier->id }}" {{ (string) old('fournisseur_id') === (string) $supplier->id ? 'selected' : '' }}>{{ $supplier->nom }}</option>@endforeach</select><span class="field-hint">Associe l’approvisionnement à un fournisseur de votre exploitation.</span></div>@endif
        <div class="form-field full"><label for="campagne_id">Campagne (facultative)</label><select id="campagne_id" name="campagne_id"><option value="">Aucune campagne associée</option>@foreach ($campaigns as $campaign)<option value="{{ $campaign->id }}" {{ (string) old('campagne_id', $selectedCampaignId) === (string) $campaign->id ? 'selected' : '' }}>{{ $campaign->nom }} · {{ $campaign->bassin->nom }}</option>@endforeach</select><span class="field-hint">Pour un aliment en kg, la sortie crée également une activité d’alimentation.</span></div>
        <div class="form-field"><label for="motif">Motif</label><input id="motif" name="motif" maxlength="255" value="{{ old('motif') }}" placeholder="Distribution quotidienne"></div>
        <div class="form-field"><label for="reference">Référence</label><input id="reference" name="reference" maxlength="100" value="{{ old('reference') }}" placeholder="Bon ou justificatif"></div>
    </div>
    <div class="form-actions"><a class="button button-cancel" href="{{ route('operations.stocks') }}">Annuler</a><button class="button button-primary" type="submit">Enregistrer le mouvement</button></div>
</form>
<script>
(function () {
    var type = document.getElementById('type_mouvement');
    var quantity = document.getElementById('quantite');
    var label = document.getElementById('quantity-label');
    var hint = document.getElementById('quantity-hint');
    var supplierField = document.getElementById('supplier-field');
    function updateQuantityHelp() {
        var adjustment = type.value === 'ajustement';
        label.textContent = adjustment ? 'Stock réellement compté *' : 'Quantité du mouvement *';
        quantity.min = adjustment ? '0' : '0.001';
        quantity.placeholder = adjustment ? 'Ex. 42.500' : 'Ex. 5.000';
        hint.textContent = adjustment ? 'Saisissez le stock total constaté; le système enregistre le delta et le sens de correction.' : 'Un stock insuffisant bloque automatiquement toute sortie.';
        if (supplierField) supplierField.hidden = type.value !== 'entree';
    }
    type.addEventListener('change', updateQuantityHelp);
    updateQuantityHelp();
})();
</script>
@endif
@endsection
