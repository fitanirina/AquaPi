@extends('layouts.app')

@section('title', $title)

@section('content')
@php($canManage = in_array(auth()->user()->role, ['admin', 'responsable'], true))
<div class="page-heading compact-heading">
    <div><span class="eyebrow">GESTION DE L’EXPLOITATION</span><h1>{{ $title }}</h1><p>{{ $subtitle }}</p></div>
    @if (auth()->user()->can('create', \App\Models\Bassin::class) && request()->routeIs('operations.bassins')) <a class="button button-primary" href="{{ route('operations.bassins.create') }}">+ Nouveau bassin</a> @endif
    @if (auth()->user()->can('create', \App\Models\Campagne::class) && request()->routeIs('operations.campagnes')) <div class="heading-actions"><a class="button button-primary" href="{{ route('operations.campagnes.create') }}">+ Nouvelle campagne</a><a class="button button-secondary" href="{{ route('operations.lots.create') }}">+ Créer un lot</a><a class="button button-secondary" href="{{ route('operations.campagnes.export') }}">CSV</a><a class="button button-secondary" href="{{ route('operations.campagnes.print') }}" target="_blank" rel="noopener">Imprimer / PDF</a></div> @endif
    @if (request()->routeIs('operations.activites')) <a class="button button-primary" href="{{ route('operations.activites.create') }}">+ Nouvelle activité</a> @endif
    @if (request()->routeIs('operations.stocks')) <a class="button button-primary" href="{{ route('operations.stocks.mouvements.create') }}">+ Mouvement de stock</a> @endif
    @if (request()->routeIs('operations.recoltes') && auth()->user()->can('create', \App\Models\LotPoisson::class)) <a class="button button-primary" href="{{ route('operations.recoltes.create') }}">+ Nouvelle récolte</a> @endif
    @if (request()->routeIs('operations.finances') && auth()->user()->role !== 'technicien') <a class="button button-primary" href="{{ route('operations.finances.create') }}">+ Nouvelle opération</a> @endif
</div>
<section class="panel data-panel">
    <form method="GET" class="filter-bar">
        <label class="search-field"><span>⌕</span><input type="search" name="q" value="{{ request('q') }}" placeholder="Rechercher dans {{ strtolower($title) }}…"></label>
        <select name="statut" aria-label="Filtrer par statut"><option value="">Tous les statuts</option>@foreach (['en_cours', 'prevue', 'terminee', 'annulee', 'active', 'en_cours', 'resolue', 'critique'] as $status)<option value="{{ $status }}" {{ request('statut') === $status ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select>
        <select name="type" aria-label="Filtrer par type"><option value="">Tous les types</option>@foreach (['depense', 'recette', 'alimentation', 'pesee', 'mortalite', 'entretien', 'nettoyage', 'traitement'] as $type)<option value="{{ $type }}" {{ request('type') === $type ? 'selected' : '' }}>{{ ucfirst($type) }}</option>@endforeach</select>
        @if (request()->routeIs('operations.activites'))
            <select name="bassin_id" aria-label="Filtrer par bassin"><option value="">Tous les bassins</option>@foreach ($filterOptions['bassins'] as $bassin)<option value="{{ $bassin->id }}" {{ (string) request('bassin_id') === (string) $bassin->id ? 'selected' : '' }}>{{ $bassin->nom }}</option>@endforeach</select>
            <select name="campagne_id" aria-label="Filtrer par campagne"><option value="">Toutes les campagnes</option>@foreach ($filterOptions['campagnes'] as $campagne)<option value="{{ $campagne->id }}" {{ (string) request('campagne_id') === (string) $campagne->id ? 'selected' : '' }}>{{ $campagne->nom }}</option>@endforeach</select>
            <select name="utilisateur_id" aria-label="Filtrer par utilisateur"><option value="">Tous les utilisateurs</option>@foreach ($filterOptions['users'] as $user)<option value="{{ $user->id }}" {{ (string) request('utilisateur_id') === (string) $user->id ? 'selected' : '' }}>{{ trim(($user->first_name ?: '').' '.$user->name) }}</option>@endforeach</select>
        @endif
        <select name="sort" aria-label="Trier par date"><option value="newest" {{ request('sort', 'newest') === 'newest' ? 'selected' : '' }}>Plus récents</option><option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>Plus anciens</option></select>
        <label class="date-filter"><span>Du</span><input type="date" name="du" value="{{ request('du') }}"></label>
        <label class="date-filter"><span>Au</span><input type="date" name="au" value="{{ request('au') }}"></label>
        <label class="check-filter"><input type="checkbox" name="critique" value="1" {{ request()->boolean('critique') ? 'checked' : '' }}> Stock critique</label>
        <button class="button button-dark" type="submit">Filtrer</button>
        @if (request()->query()) <a class="clear-filter" href="{{ request()->url() }}">Effacer</a> @endif
    </form>
    <div class="table-meta"><span>{{ $items->total() }} résultat(s)</span><span>Page {{ $items->currentPage() }} sur {{ max(1, $items->lastPage()) }}</span></div>
    <div class="table-wrap">
        <table>
            <thead><tr>@foreach ($columns as $column)<th>{{ $column }}</th>@endforeach @if ($viewRoute || $customAction || ($editRoute && $canManage))<th>Action</th>@endif</tr></thead>
            <tbody>
            @forelse ($items as $row)
                <tr>@foreach ($row['cells'] as $cell)<td>{{ $cell }}</td>@endforeach @if ($viewRoute || $customAction || ($editRoute && $canManage))<td>@if ($row['view_url'])<a class="table-action" href="{{ $row['view_url'] }}">Détails <span>→</span></a>@endif @if ($row['custom_action_url'])<a class="table-action" href="{{ $row['custom_action_url'] }}">{{ $row['custom_action_label'] }} <span>→</span></a>@endif @if ($editRoute && $canManage)<a class="table-action" href="{{ $row['edit_url'] }}">Modifier <span>→</span></a>@endif</td>@endif</tr>
            @empty
                <tr><td colspan="{{ count($columns) + (($viewRoute || $customAction || ($editRoute && $canManage)) ? 1 : 0) }}"><div class="empty-state table-empty"><span>⌕</span><strong>Aucun résultat</strong><p>Essayez de modifier ou d’effacer vos filtres.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $items->links() }}</div>
</section>
@endsection
