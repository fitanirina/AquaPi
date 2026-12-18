@extends('layouts.app')
@section('title', 'Accès refusé')
@section('content')
<section class="error-page"><span class="error-code">403</span><p class="eyebrow">ACCÈS CONTRÔLÉ</p><h1>Vous ne pouvez pas ouvrir cette page.</h1><p>Votre rôle ou votre exploitation ne donne pas accès à cette ressource. Aucune donnée n’a été modifiée.</p><a class="button button-primary" href="{{ auth()->user()->role === 'admin' && !auth()->user()->exploitation_id ? route('platform.dashboard') : route('dashboard') }}">Retour à mon espace</a></section>
@endsection
