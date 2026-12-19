@extends('layouts.app')
@section('title', 'Recherche')
@section('content')
<div class="page-heading compact-heading"><div><span class="eyebrow">RECHERCHE TRANSVERSALE</span><h1>Résultats</h1><p>Recherche pour « {{ $term }} » dans les données de cette exploitation.</p></div><a class="button button-secondary" href="{{ route('operations.search', ['q' => $term]) }}">Actualiser</a></div>
<section class="panel search-results-panel">@if ($results->isEmpty())<div class="empty-state table-empty"><span>⌕</span><strong>Aucun résultat correspondant</strong><p>Essayez un autre nom, statut, identifiant, référence ou mot-clé.</p></div>@else
@foreach ($results->groupBy('category') as $category => $group)<section class="search-category"><div class="search-category-heading"><h2>{{ $category }}</h2><span>{{ $group->count() }}</span></div>@foreach ($group as $result)<a class="search-result-row" href="{{ $result['url'] }}"><span class="search-result-type">{{ strtoupper(substr($category, 0, 2)) }}</span><span class="search-result-copy"><strong>{{ $result['label'] }}</strong><small>{{ $result['detail'] }}</small></span><span class="search-result-arrow" aria-hidden="true">→</span></a>@endforeach</section>@endforeach
@endif</section>
@endsection
