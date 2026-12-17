@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="page-heading compact-heading">
    <div><span class="eyebrow">GESTION DE L’EXPLOITATION</span><h1>{{ $title }}</h1><p>{{ $subtitle }}</p></div>
</div>
<section class="panel data-panel">
    <form method="GET" class="filter-bar">
        <label class="search-field"><span>⌕</span><input type="search" name="q" value="{{ request('q') }}" placeholder="Rechercher dans {{ strtolower($title) }}…"></label>
        <select name="statut" aria-label="Filtrer par statut"><option value="">Tous les statuts</option>@foreach (['en_cours', 'prevue', 'terminee', 'annulee', 'active', 'en_cours', 'resolue', 'critique'] as $status)<option value="{{ $status }}" {{ request('statut') === $status ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select>
        <select name="type" aria-label="Filtrer par type"><option value="">Tous les types</option>@foreach (['depense', 'recette', 'alimentation', 'pesee', 'mortalite', 'entretien', 'nettoyage', 'traitement'] as $type)<option value="{{ $type }}" {{ request('type') === $type ? 'selected' : '' }}>{{ ucfirst($type) }}</option>@endforeach</select>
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
            <thead><tr>@foreach ($columns as $column)<th>{{ $column }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse ($items as $row)
                <tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($columns) }}"><div class="empty-state table-empty"><span>⌕</span><strong>Aucun résultat</strong><p>Essayez de modifier ou d’effacer vos filtres.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $items->links() }}</div>
</section>
@endsection
