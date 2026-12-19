<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#183b38">
    <title>AquaPi · Gestion aquacole</title>
    <link rel="stylesheet" href="{{ asset('css/aquapi.css') }}">
</head>
<body class="welcome-body">
    <main class="welcome-screen">
        <a class="brand brand-on-dark" href="{{ route('login') }}" aria-label="AquaPi, accueil">
            <span class="brand-mark" aria-hidden="true">A</span>
            <span>Aqua<span class="brand-light">Pi</span><small>GESTION AQUACOLE</small></span>
        </a>
        <div class="welcome-copy">
            <span class="eyebrow light-eyebrow">PISCICULTURE · MADAGASCAR</span>
            <h1>Le terrain en vue.<br><em>La production en confiance.</em></h1>
            <p>AquaPi rassemble le suivi des bassins, de la qualité de l’eau et des opérations de votre exploitation dans un espace pensé pour le quotidien aquacole.</p>
            <a class="button button-primary" href="{{ route('login') }}">Accéder à mon exploitation <span aria-hidden="true">→</span></a>
        </div>
        <div class="welcome-mark" aria-hidden="true"><span></span><span></span><span></span></div>
        <footer>Suivi aquacole · Traçabilité · Madagascar</footer>
    </main>
</body>
</html>
