# API AquaPi — mesures des capteurs (v1)

Toutes les routes sont sous `/api/v1`, exigent un jeton personnel Sanctum et retournent du JSON. Le compte doit appartenir à la même exploitation que le bassin du capteur.

## Obtenir un jeton local de démonstration

Dans `php artisan tinker` :

```php
$user = App\Models\User::where('email', 'responsable@aquapi.test')->firstOrFail();
$user->createToken('simulation-locale')->plainTextToken;
```

Conserver la valeur affichée dans un endroit sûr; ne pas la committer.

## Envoyer une mesure

`POST /api/v1/capteurs/{capteur}/mesures`

En-têtes : `Authorization: Bearer <jeton>`, `Accept: application/json`, `Content-Type: application/json`.

Exemple de corps :

```json
{
  "date_mesure": "2026-12-17T10:00:00+03:00",
  "temperature": 27.1,
  "ph": 7.2,
  "oxygene_dissous": 4.2,
  "transparence_cm": 32,
  "donnees_brutes": {"mode": "simulation"}
}
```

`date_mesure` est obligatoire. Au moins un paramètre (`temperature`, `ph`, `oxygene_dissous`, `transparence_cm`) doit être fourni. Les mesures sont validées, sauvegardées, comparées aux seuils personnalisés de l'exploitation (avec repli sur les références de l'espèce), et les alertes ouvertes sont dédupliquées par bassin et paramètre. Une valeur redevenue normale résout l'alerte active correspondante; une anomalie ultérieure ouvre une nouvelle alerte.

Réponses principales : `201` mesure enregistrée, `401` jeton absent/invalide, `403` capteur hors exploitation, `422` contenu invalide.

## Historique

`GET /api/v1/capteurs/{capteur}/mesures`

Renvoie les mesures du capteur, les plus récentes en premier, avec pagination Laravel (25 résultats par page). La réponse inclut les alertes associées aux mesures.
