@extends('layouts.app')
@section('title', 'Comptes utilisateurs')
@section('content')
<div class="page-heading compact-heading"><div><span class="eyebrow">{{ $platform ? 'ADMINISTRATION SAAS' : 'GESTION DE L’EXPLOITATION' }}</span><h1>Comptes utilisateurs</h1><p>{{ $exploitation->nom }} · accès limités à cette exploitation.</p></div>@if ($platform)<a class="button button-secondary" href="{{ route('platform.exploitations') }}">← Exploitations</a>@endif</div>
@if (session('status'))<div class="flash-success" role="status">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="form-errors" role="alert">{{ $errors->first() }}</div>@endif
<section class="panel data-panel admin-create-panel"><div class="panel-heading"><div><span class="eyebrow">NOUVEAU COMPTE</span><h2>Créer un compte</h2></div></div><form method="POST" action="{{ $platform ? route('platform.exploitation.users.store', $exploitation) : route('operations.users.store') }}" class="form-grid">@csrf
<label>Prénom<input name="first_name" maxlength="100" value="{{ old('first_name') }}"></label>
<label>Nom<input name="name" maxlength="100" value="{{ old('name') }}" required></label>
<label>Courriel de connexion<input type="email" name="email" maxlength="255" value="{{ old('email') }}" required></label>
<label>Rôle<select name="role" required>@if ($platform)<option value="technicien" {{ old('role') === 'technicien' ? 'selected' : '' }}>Technicien</option><option value="responsable" {{ old('role') === 'responsable' ? 'selected' : '' }}>Responsable</option>@else<option value="technicien">Technicien</option>@endif</select></label>
<label>Mot de passe provisoire<input type="password" name="password" minlength="12" required autocomplete="new-password"></label>
<label>Confirmer le mot de passe<input type="password" name="password_confirmation" minlength="12" required autocomplete="new-password"></label>
<button class="button button-primary" type="submit">Créer le compte</button></form><p class="disclaimer">Communiquez le mot de passe provisoire de façon sécurisée à son titulaire; il pourra se connecter immédiatement.</p></section>
<section class="panel data-panel"><div class="panel-heading table-section-heading"><div><span class="eyebrow">ACCÈS CLIENTS</span><h2>Comptes rattachés</h2></div></div><div class="table-meta"><span>{{ $items->total() }} compte(s)</span><span>Page {{ $items->currentPage() }} / {{ max(1, $items->lastPage()) }}</span></div><div class="table-wrap"><table><thead><tr><th>Utilisateur</th><th>Courriel</th><th>Rôle</th><th>État</th><th>Action</th></tr></thead><tbody>
@forelse ($items as $account)<tr><td>{{ trim(($account->first_name ?: '').' '.$account->name) }}</td><td>{{ $account->email }}</td><td>{{ $account->role }}</td><td>{{ $account->status }}</td><td>@if ($platform || ($account->role === 'technicien' && $account->id !== auth()->id()))<form method="POST" action="{{ $platform ? route('platform.exploitation.users.status', [$exploitation, $account]) : route('operations.users.status', $account) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $account->status === 'active' ? 'inactive' : 'active' }}"><button class="button button-secondary" type="submit">{{ $account->status === 'active' ? 'Désactiver' : 'Réactiver' }}</button></form>@else — @endif</td></tr>@empty<tr><td colspan="5">Aucun compte pour cette exploitation.</td></tr>@endforelse
</tbody></table></div><div class="pagination-wrap">{{ $items->links() }}</div></section>
@endsection
