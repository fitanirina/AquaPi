@extends('layouts.app')
@section('title', 'Configuration de la plateforme')
@section('content')
<div class="page-heading compact-heading"><div><span class="eyebrow">ADMINISTRATION SAAS</span><h1>Configuration</h1><p>Réglez des paramètres opérationnels communs aux exploitations.</p></div></div>
@if ($errors->any())<div class="form-errors" role="alert">{{ $errors->first() }}</div>@endif
@if (! $storageReady)<div class="config-warning" role="status">La configuration sera persistée après la mise à jour de la base : exécutez « php artisan migrate » depuis le dossier AquaPi.</div>@endif
<section class="panel form-panel"><form method="POST" action="{{ route('platform.settings.save') }}">@csrf @method('PUT')<div class="form-grid">
<div class="form-field"><label for="offline_sensor_minutes">Délai capteur hors ligne (minutes)</label><input id="offline_sensor_minutes" name="offline_sensor_minutes" type="number" min="1" max="10080" value="{{ old('offline_sensor_minutes', $settings['offline_sensor_minutes']) }}" required><span class="field-hint">Délai sans communication avant de créer une alerte capteur.</span></div>
<div class="form-field"><label for="dashboard_cache_seconds">Cache du tableau de bord (secondes)</label><input id="dashboard_cache_seconds" name="dashboard_cache_seconds" type="number" min="0" max="3600" value="{{ old('dashboard_cache_seconds', $settings['dashboard_cache_seconds']) }}" required><span class="field-hint">0 désactive la mise en cache; maximum une heure.</span></div>
</div><div class="form-actions"><button class="button button-primary" type="submit">Enregistrer la configuration</button></div></form><p class="disclaimer">La fréquence de lancement du planificateur Laravel reste définie côté serveur; cette page règle uniquement le seuil métier.</p></section>
@endsection
