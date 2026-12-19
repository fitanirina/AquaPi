@extends('layouts.app')

@section('title', 'AquaPredict')

@section('content')
<div class="page-heading compact-heading predictor-heading">
    <div>
        <span class="eyebrow">PROJECTIONS PRUDENTES · DONNÉES RÉELLES</span>
        <h1>AquaPredict</h1>
        <p>Projections glissantes à 30 jours calculées depuis les pesées et distributions enregistrées de chaque campagne.</p>
    </div>
    <span class="forecast-horizon">HORIZON · 30 JOURS</span>
</div>

<div class="forecast-notice" role="note">
    <strong>À interpréter comme une tendance, pas une promesse de production.</strong>
    <span>Le modèle extrapole la vitesse moyenne entre pesées disponibles. L’effectif reste constant dans la biomasse projetée; les mortalités futures, la météo, les prix et les dates de récolte ne sont pas prédits. La confiance décrit la quantité d’historique, pas une garantie statistique.</span>
</div>

<section class="panel data-panel predictor-panel">
    <div class="table-meta">
        <span>{{ $forecasts->count() }} campagne(s) en cours</span>
        <span>Alimentation prévisionnelle : moyenne quotidienne des 14 derniers jours × 30</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Campagne · bassin</th><th>Effectif suivi</th><th>Poids moyen observé</th>
                    <th>Croissance mesurée</th><th>Poids dans 30 j</th><th>Biomasse dans 30 j</th>
                    <th>Aliment · 30 j</th><th>Confiance</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($forecasts->isNotEmpty()): ?>
                    <?php foreach ($forecasts as $forecast): ?>
                        <tr>
                            <td>
                                <a class="table-action" href="{{ route('operations.campagnes.show', $forecast['campaign_id']) }}">{{ $forecast['campaign'] }} →</a>
                                <small>{{ $forecast['basin'] }} · {{ $forecast['species'] ?: 'Espèce non renseignée' }}</small>
                            </td>
                            <td>{{ $forecast['current_fish'] === null ? '—' : number_format($forecast['current_fish'], 0, ',', ' ') }}</td>
                            <td>
                                {{ $forecast['current_weight'] === null ? '—' : number_format($forecast['current_weight'], 1, ',', ' ').' g' }}
                                <small>{{ $forecast['weighing_count'] }} pesée(s) · dernier relevé {{ $forecast['last_sample'] ?: '—' }}</small>
                            </td>
                            <td>
                                <?php if ($forecast['growth_g_day'] === null): ?>
                                    <span class="forecast-unavailable">Insuffisant · 2 pesées espacées nécessaires</span>
                                <?php else: ?>
                                    {{ ($forecast['growth_g_day'] >= 0 ? '+' : '').number_format($forecast['growth_g_day'], 2, ',', ' ') }} g/j
                                <?php endif; ?>
                            </td>
                            <td>{{ $forecast['projected_weight_30d'] === null ? '—' : number_format($forecast['projected_weight_30d'], 1, ',', ' ').' g' }}</td>
                            <td>{{ $forecast['projected_biomass_30d'] === null ? '—' : number_format($forecast['projected_biomass_30d'], 1, ',', ' ').' kg' }}</td>
                            <td>
                                {{ $forecast['feed_30d_kg'] === null ? '—' : number_format($forecast['feed_30d_kg'], 1, ',', ' ').' kg' }}
                                <small>
                                    <?php if ($forecast['feed_14d_kg'] === null): ?>
                                        Pas de distribution sur 14 j
                                    <?php else: ?>
                                        {{ number_format($forecast['feed_14d_kg'], 1, ',', ' ') }} kg observés sur 14 j
                                    <?php endif; ?>
                                    <?php if ($forecast['feed_14d_kg'] !== null && $forecast['feed_30d_kg'] === null): ?>
                                        · prévision indisponible : 3 jours de distribution sur au moins 7 jours requis
                                    <?php endif; ?>
                                </small>
                            </td>
                            <td>
                                <span class="confidence-badge confidence-{{ $forecast['confidence'] }}">{{ $forecast['confidence'] === 'forte' ? 'Élevée' : ucfirst($forecast['confidence']) }}</span>
                                <?php if ($forecast['confidence'] !== 'insuffisante'): ?>
                                    <small>{{ $forecast['span_days'] }} j d’historique</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state table-empty">
                                <strong>Aucune campagne active à projeter</strong>
                                <p>Créez une campagne et enregistrez des pesées périodiques pour obtenir des tendances.</p>
                                <a class="button button-secondary" href="{{ route('operations.campagnes') }}">Consulter les campagnes</a>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap predictor-foot">
        <span>Confiance faible : 2 pesées · modérée : 3+ pesées sur 7+ jours · élevée : 5+ pesées sur 21+ jours. Une tendance négative n’est pas masquée.</span>
    </div>
</section>
@endsection
