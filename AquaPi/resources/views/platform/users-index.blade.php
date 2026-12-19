@extends('layouts.app')
@section('title', 'Annuaire des utilisateurs')
@section('content')
<div class="page-heading compact-heading"><div><span class="eyebrow">ADMINISTRATION SAAS</span><h1>Annuaire des utilisateurs</h1><p>Recherchez les comptes clients et consultez leur exploitation.</p></div><a class="button button-primary" href="{{ route('platform.exploitations') }}">+ Créer un compte client</a></div>
<section class="panel data-panel">
<form method="GET" class="filter-bar"><label class="search-field"><span>⌕</span><input type="search" name="q" value="{{ request('q') }}" placeholder="Nom, courriel ou exploitation"></label>
<select name="exploitation_id" aria-label="Filtrer par exploitation"><option value="">Toutes les exploitations</option>@foreach ($exploitations as $farm)<option value="{{ $farm->id }}" {{ (string) request('exploitation_id') === (string) $farm->id ? 'selected' : '' }}>{{ $farm->nom }}</option>@endforeach</select>
<select name="role" aria-label="Filtrer par rôle"><option value="">Tous les rôles</option><option value="responsable" {{ request('role') === 'responsable' ? 'selected' : '' }}>Responsable</option><option value="technicien" {{ request('role') === 'technicien' ? 'selected' : '' }}>Technicien</option></select>
<select name="status" aria-label="Filtrer par état"><option value="">Tous les états</option><option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Actif</option><option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Désactivé</option></select>
<button class="button button-dark" type="submit">Filtrer</button>@if (request()->query())<a class="clear-filter" href="{{ route('platform.users') }}">Effacer</a>@endif</form>
<div class="table-meta"><span>{{ $items->total() }} compte(s) client(s)</span><span>Page {{ $items->currentPage() }} / {{ max(1, $items->lastPage()) }}</span></div>
<div class="table-wrap"><table><thead><tr><th>Utilisateur</th><th>Courriel</th><th>Exploitation</th><th>Rôle</th><th>État du compte</th><th>État de l’exploitation</th><th></th></tr></thead><tbody>
@forelse ($items as $account)<tr><td>{{ trim(($account->first_name ?: '').' '.$account->name) }}</td><td>{{ $account->email }}</td><td>{{ optional($account->exploitation)->nom ?: '—' }}</td><td>{{ $account->role === 'responsable' ? 'Responsable' : 'Technicien' }}</td><td>{{ $account->status === 'active' ? 'Actif' : 'Désactivé' }}</td><td>{{ optional($account->exploitation)->statut === 'active' ? 'Active' : 'Suspendue' }}</td><td>@if ($account->exploitation)<a class="table-action" href="{{ route('platform.exploitation.users', $account->exploitation) }}">Gérer →</a>@endif</td></tr>@empty<tr><td colspan="7"><div class="empty-state table-empty"><strong>Aucun compte trouvé</strong><p>Modifiez vos filtres ou créez un compte depuis la page de son exploitation.</p></div></td></tr>@endforelse
</tbody></table></div><div class="pagination-wrap">{{ $items->links() }}</div></section>
@endsection
