@extends('layouts.app')

@section('title', 'Connexion')

@section('guest-content')
<div class="login-page">
    <section class="login-story">
        <a class="brand brand-on-dark" href="{{ route('login') }}"><span class="brand-mark">A</span><span>Aqua<span class="brand-light">Pi</span><small>GESTION PISCICOLE</small></span></a>
        <div class="story-copy">
            <span class="eyebrow light-eyebrow">PISCICULTURE · MADAGASCAR</span>
            <h1>Une exploitation<br>plus sereine,<br><em>chaque jour.</em></h1>
            <p>Suivez vos bassins, vos stocks et la qualité de l’eau depuis un espace unique, conçu pour les réalités du terrain.</p>
        </div>
        <div class="water-lines"><span></span><span></span><span></span></div>
        <small class="story-foot">AQUAPI · SUIVI & TRAÇABILITÉ</small>
    </section>
    <section class="login-panel">
        <div class="login-form-wrap">
            <span class="eyebrow">BON RETOUR</span>
            <h2>Connexion</h2>
            <p class="muted">Accédez à votre espace d’exploitation.</p>
            @if (session('database_setup_required'))<div class="form-errors" role="alert"><strong>Connexion à la base de données à vérifier</strong><p>Une ancienne session ne peut pas être relue. Vérifiez MySQL et les paramètres DB_* du fichier .env, puis lancez les migrations depuis le dossier AquaPi avec <code>php artisan migrate --force</code>. Ne lancez pas migrate:fresh sur une base contenant des données.</p></div>@endif
            @if (session('status'))<div class="flash-success">{{ session('status') }}</div>@endif
            @if ($errors->any())
                <div class="form-errors"><strong>Connexion impossible</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            <form method="POST" action="{{ route('login.submit') }}" class="login-form">
                @csrf
                <label for="email">Adresse e-mail</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus placeholder="nom@exploitation.mg">
                <label for="password">Mot de passe</label>
                <input id="password" type="password" name="password" autocomplete="current-password" required placeholder="••••••••••">
                <label class="remember-row"><input type="checkbox" name="remember" value="1"> <span>Se souvenir de moi</span></label>
                <a class="text-link" href="{{ route('password.request') }}">Mot de passe oublié ?</a>
                <button class="button button-primary button-full" type="submit">Se connecter <span>→</span></button>
            </form>
            <div class="login-note"><span>●</span> Accès sécurisé à votre exploitation</div>
        </div>
        <footer class="login-footer">AquaPi · Gestion responsable des ressources aquacoles</footer>
    </section>
</div>
@endsection
