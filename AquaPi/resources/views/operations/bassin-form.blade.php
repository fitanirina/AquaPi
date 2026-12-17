@extends('layouts.app')

@section('title', $bassin->exists ? 'Modifier un bassin' : 'Nouveau bassin')

@section('content')
<div class="page-heading compact-heading"><div><span class="eyebrow">UNITÉS DE PRODUCTION</span><h1>{{ $bassin->exists ? 'Modifier le bassin' : 'Créer un bassin' }}</h1><p>Les données du bassin restent rattachées à votre exploitation.</p></div></div>
@if ($errors->any())<div class="form-errors"><strong>Vérifiez les champs suivants</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form class="panel form-panel" method="POST" action="{{ $bassin->exists ? route('operations.bassins.update', $bassin) : route('operations.bassins.store') }}">
    @csrf
    @if ($bassin->exists) @method('PUT') @endif
    <div class="form-grid">
        <div class="form-field"><label for="nom">Nom du bassin *</label><input id="nom" name="nom" maxlength="100" required value="{{ old('nom', $bassin->nom) }}" placeholder="Ex. Bassin A2"></div>
        <div class="form-field"><label for="type">Type de bassin *</label><select id="type" name="type" required>@foreach (['etang' => 'Étang', 'beton' => 'Bassin béton', 'bac' => 'Bac', 'cage' => 'Cage', 'autre' => 'Autre'] as $value => $label)<option value="{{ $value }}" {{ old('type', $bassin->type) === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
        <div class="form-field"><label for="volume_m3">Volume (m³)</label><input id="volume_m3" name="volume_m3" type="number" min="0.01" step="0.01" value="{{ old('volume_m3', $bassin->volume_m3) }}" placeholder="120"></div>
        <div class="form-field"><label for="capacite_max">Capacité maximale (poissons)</label><input id="capacite_max" name="capacite_max" type="number" min="1" step="1" value="{{ old('capacite_max', $bassin->capacite_max) }}" placeholder="1500"></div>
        <div class="form-field"><label for="statut">État *</label><select id="statut" name="statut" required>@foreach (['disponible' => 'Disponible', 'occupe' => 'Occupé', 'maintenance' => 'En maintenance'] as $value => $label)<option value="{{ $value }}" {{ old('statut', $bassin->statut ?: 'disponible') === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
        <div class="form-field full"><label for="description">Description / localisation</label><textarea id="description" name="description" maxlength="5000" placeholder="Repères, observations ou localisation…">{{ old('description', $bassin->description) }}</textarea></div>
    </div>
    <div class="form-actions"><a class="button button-cancel" href="{{ route('operations.bassins') }}">Annuler</a><button class="button button-primary" type="submit">{{ $bassin->exists ? 'Enregistrer' : 'Créer le bassin' }}</button></div>
</form>
@endsection
