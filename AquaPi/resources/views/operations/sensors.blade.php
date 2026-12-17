@extends('layouts.app')
@section('title', 'Capteurs')
@section('content')
<div class="page-heading compact-heading"><div><span class="eyebrow">QUALITÉ DE L’EAU</span><h1>Capteurs</h1><p>État et dernier contact des équipements de votre exploitation.</p></div></div>
@if (session('status'))<div class="panel" role="status">{{ session('status') }}</div>@endif
@if (auth()->user()->can('create', \App\Models\Bassin::class))
<section class="panel data-panel"><h2>Enregistrer un capteur</h2>@if ($errors->any())<div role="alert">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('operations.water.sensors.store') }}" class="form-grid">@csrf
<label>Bassin<select name="bassin_id" required><option value="">Choisir un bassin</option>@foreach ($basins as $basin)<option value="{{ $basin->id }}" {{ (string) old('bassin_id') === (string) $basin->id ? 'selected' : '' }}>{{ $basin->nom }}</option>@endforeach</select></label>
<label>Identifiant<input name="identifiant" maxlength="120" value="{{ old('identifiant') }}" required placeholder="Ex. CAP-ETANG-01"></label>
<label>Type<select name="type_capteur" required>@foreach (['multi_parametres' => 'Multi-paramètres', 'temperature' => 'Température', 'ph' => 'pH', 'oxygene' => 'Oxygène', 'transparence' => 'Transparence'] as $value => $label)<option value="{{ $value }}" {{ old('type_capteur', 'multi_parametres') === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></label>
<label>Mode<select name="mode" required><option value="manuel">Manuel</option><option value="simulation">Simulation</option><option value="connecte">Connecté / API</option></select></label>
<button class="button button-primary" type="submit">Ajouter le capteur</button></form></section>
@endif
<section class="panel data-panel"><div class="table-wrap"><table><thead><tr><th>Identifiant</th><th>Bassin</th><th>Mode</th><th>Dernière communication</th><th>État</th><th>Action</th></tr></thead><tbody>
@forelse ($items as $sensor)<tr><td>{{ $sensor->identifiant }}</td><td>{{ optional($sensor->bassin)->nom }}</td><td>{{ $sensor->mode }}</td><td>{{ optional($sensor->date_derniere_communication)->format('d/m/Y H:i') ?: 'Jamais' }}</td><td>{{ $sensor->statut }}</td><td><form method="POST" action="{{ route('operations.water.sensors.update', $sensor) }}">@csrf @method('PATCH')<select name="statut"><option value="actif" {{ $sensor->statut === 'actif' ? 'selected' : '' }}>Actif</option><option value="inactif" {{ $sensor->statut === 'inactif' ? 'selected' : '' }}>Inactif</option><option value="maintenance" {{ $sensor->statut === 'maintenance' ? 'selected' : '' }}>Maintenance</option></select><button class="button button-secondary" type="submit">Mettre à jour</button></form></td></tr>@empty<tr><td colspan="6">Aucun capteur enregistré.</td></tr>@endforelse
</tbody></table></div><div class="pagination-wrap">{{ $items->links() }}</div></section>
@endsection
