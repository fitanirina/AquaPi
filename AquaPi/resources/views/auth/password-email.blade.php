@extends('layouts.app')
@section('title', 'Mot de passe oublié')
@section('guest-content')
<div class="login-page"><section class="login-story"><a class="brand brand-on-dark" href="{{ route('login') }}"><span class="brand-mark">A</span><span>Aqua<span class="brand-light">Pi</span><small>GESTION PISCICOLE</small></span></a><div class="story-copy"><span class="eyebrow light-eyebrow">RÉCUPÉRATION DU COMPTE</span><h1>Retrouver<br>l’accès à<br><em>votre espace.</em></h1><p>Nous vous enverrons un lien de réinitialisation si un compte correspond à cette adresse.</p></div><div class="water-lines"><span></span><span></span><span></span></div></section>
<section class="login-panel"><div class="login-form-wrap"><span class="eyebrow">SÉCURITÉ DU COMPTE</span><h2>Mot de passe oublié</h2><p class="muted">Saisissez l’adresse e-mail associée à votre compte.</p>
@if (session('status'))<div class="flash-success">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="form-errors">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('password.email') }}" class="login-form">@csrf<label for="email">Adresse e-mail</label><input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus><button class="button button-primary button-full" type="submit">Envoyer le lien</button></form>
<a class="text-link" href="{{ route('login') }}">← Retour à la connexion</a></div></section></div>
@endsection
