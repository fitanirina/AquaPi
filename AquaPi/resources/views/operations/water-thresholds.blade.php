@extends('layouts.app')
@section('title', 'Seuils de qualité de l’eau')
@section('content')
<div class="page-heading compact-heading"><div><span class="eyebrow">QUALITÉ DE L’EAU</span><h1>Seuils personnalisés</h1><p>Les valeurs vides conservent les références globales de l’espèce.</p></div></div>
@if (session('status'))<div class="flash-success" role="status">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="form-errors" role="alert">{{ $errors->first() }}</div>@endif
<section class="panel data-panel admin-create-panel"><div class="panel-heading"><div><span class="eyebrow">RÉGLAGES PAR ESPÈCE</span><h2>Définir les plages de qualité</h2></div></div>
<form method="POST" action="{{ route('operations.water.thresholds.store') }}" class="form-grid">@csrf
<label>Espèce<select name="espece_id" id="threshold-species" required>@foreach ($especes as $espece)<option value="{{ $espece->id }}" {{ (string) old('espece_id') === (string) $espece->id ? 'selected' : '' }}>{{ $espece->nom }}</option>@endforeach</select></label>
@foreach ([ 'temperature_min' => 'Température min (°C)', 'temperature_max' => 'Température max (°C)', 'ph_min' => 'pH min', 'ph_max' => 'pH max', 'oxygene_min' => 'Oxygène dissous min (mg/L)', 'transparence_min_cm' => 'Transparence min (cm)', 'transparence_max_cm' => 'Transparence max (cm)' ] as $field => $label)<label>{{ $label }}<input class="threshold-value" type="number" step="0.01" name="{{ $field }}" value="{{ old($field) }}"></label>@endforeach
<button class="button button-primary" type="submit">Enregistrer les seuils</button></form></section>
<section class="panel data-panel"><div class="panel-heading table-section-heading"><div><span class="eyebrow">CONFIGURATION ACTUELLE</span><h2>Seuils personnalisés enregistrés</h2></div></div><div class="table-wrap"><table><thead><tr><th>Espèce</th><th>Température °C</th><th>pH</th><th>Oxygène min</th><th>Transparence cm</th></tr></thead><tbody>
@forelse ($thresholds as $row)<tr><td>{{ optional($row->espece)->nom }}</td><td>{{ $row->temperature_min ?? '—' }} / {{ $row->temperature_max ?? '—' }}</td><td>{{ $row->ph_min ?? '—' }} / {{ $row->ph_max ?? '—' }}</td><td>{{ $row->oxygene_min ?? '—' }}</td><td>{{ $row->transparence_min_cm ?? '—' }} / {{ $row->transparence_max_cm ?? '—' }}</td></tr>@empty<tr><td colspan="5">Aucun seuil personnalisé défini.</td></tr>@endforelse
</tbody></table></div></section>
<script>
(function () {
    var values = @json($thresholdValues);
    var species = document.getElementById('threshold-species');
    var fields = document.querySelectorAll('.threshold-value');
    function loadThresholds() {
        var selected = values[species.value] || {};
        fields.forEach(function (field) { field.value = selected[field.name] === null || selected[field.name] === undefined ? '' : selected[field.name]; });
    }
    species.addEventListener('change', loadThresholds);
    if (!{{ $errors->any() ? 'true' : 'false' }}) { loadThresholds(); }
})();
</script>
@endsection
