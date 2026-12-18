@extends('layouts.app')
@section('title', 'Page introuvable')
@section('content')
<section class="error-page"><span class="error-code">404</span><p class="eyebrow">RESSOURCE NON DISPONIBLE</p><h1>Cette page n’existe pas ou n’est plus accessible.</h1><p>Vérifiez l’adresse ou revenez à l’espace de votre compte.</p><a class="button button-primary" href="{{ auth()->check() && auth()->user()->role === 'admin' && !auth()->user()->exploitation_id ? route('platform.dashboard') : (auth()->check() ? route('dashboard') : route('login')) }}">Continuer</a></section>
@endsection
