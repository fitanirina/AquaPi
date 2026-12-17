# API AquaPi — mesures des capteurs (v1)

Les routes API v1 retournent du JSON. La consultation par utilisateur utilise Sanctum et l'utilisateur doit appartenir à la même exploitation que le capteur. L'ingestion IoT dispose d'une route séparée, authentifiée par secret individuel et signature HMAC-SHA-256.

## 1. Jeton d'utilisateur pour consulter l'historique

Pour la route `GET /api/v1/capteurs/{capteur}/mesures`, obtenir un jeton local de démonstration depuis `php artisan tinker` :

```php
$user = App\Models\User::where('email', 'responsable@aquapi.test')->firstOrFail();
$user->createToken('consultation-locale')->plainTextToken;
```

Conserver cette valeur comme un secret; ne pas la committer. Envoyer `Authorization: Bearer <jeton>` et `Accept: application/json`.

## 2. Enrôlement sécurisé d'un capteur

Dans **Gestion > Capteurs**, un responsable peut créer ou renouveler un secret propre au capteur, ou révoquer le secret courant. Le secret en clair n'est affiché qu'une fois après création/rotation. Le serveur ne conserve qu'une version chiffrée avec l'encrypteur Laravel (`APP_KEY`, AES-256-CBC). Toute rotation invalide l'ancien secret; la révocation bloque immédiatement l'ingestion signée.

Le secret est une valeur aléatoire d'au moins 256 bits encodée en Base64URL. Il doit être stocké dans la configuration sécurisée du capteur, jamais dans le code source, les journaux ou un dépôt Git.

## 3. Envoyer une mesure depuis un capteur

`POST /api/v1/iot/capteurs/{capteur}/mesures`

En-têtes obligatoires :

- `Content-Type: application/json`
- `Accept: application/json`
- `X-Sensor-Timestamp`: heure Unix en secondes
- `X-Sensor-Nonce`: identifiant unique aléatoire, 16 à 128 caractères (`A-Z a-z 0-9 . _ ~ -`)
- `X-Sensor-Signature`: HMAC-SHA-256 hexadécimal minuscule (64 caractères)

Corps JSON exemple :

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

Le serveur et l'émetteur construisent la même chaîne canonique UTF-8, avec des sauts de ligne LF (`\n`) et sans saut final :

```text
<sensor_id>\n<timestamp>\n<nonce>\n<sha256_hex_du_corps_brut>
```

Puis calculent :

```text
signature = hex_lower(HMAC-SHA-256(secret_capteur, chaîne_canonique))
```

Le digest porte sur les octets exacts du corps HTTP, avant parsing JSON. L'identifiant du capteur vient de l'URL; il est inclus dans la chaîne canonique. Le client doit sérialiser le JSON une seule fois, signer ces octets exacts et envoyer exactement les mêmes octets.

Exemple Python 3 pour un banc de test local (ne pas placer le secret en dur dans un firmware ou dépôt) :

```python
import hashlib
import hmac
import json
import os
import time
import uuid

sensor_id = 1
secret = os.environ["AQUAPI_SENSOR_SECRET"].encode("ascii")
body = json.dumps({"date_mesure": "2026-12-17T10:00:00+03:00", "ph": 7.2}, separators=(",", ":")).encode("utf-8")
timestamp = str(int(time.time()))
nonce = uuid.uuid4().hex
body_digest = hashlib.sha256(body).hexdigest()
canonical = "\n".join([str(sensor_id), timestamp, nonce, body_digest]).encode("utf-8")
signature = hmac.new(secret, canonical, hashlib.sha256).hexdigest()
print(timestamp, nonce, signature, body.decode("utf-8"))
```

La commande cliente doit ensuite envoyer **le même `body`** et ces trois en-têtes. En production, utiliser exclusivement HTTPS/TLS; le HMAC ne chiffre pas le contenu réseau. Les horloges doivent être synchronisées.

## 4. Anti-rejeu et erreurs

- L'horodatage doit être à moins de cinq minutes de l'heure serveur.
- Un nonce déjà accepté pour ce capteur est refusé pendant dix minutes (HTTP `409`).
- Une signature ou un secret invalide produit `401`; une exploitation désactivée produit `403`; un contenu mal formé produit `422`.
- Limite spécifique de l'endpoint IoT : 120 requêtes par minute et par capteur, en plus de la limite générale de l'API.
- Le cache servant à mémoriser les nonces doit être partagé entre les instances de production. Pour un déploiement multi-instance, configurez Redis ou un store partagé et persistant; le cache fichier convient au développement mono-instance.

## 5. Validation métier et historique utilisateur

La route utilisateur `POST /api/v1/capteurs/{capteur}/mesures` utilise toujours Sanctum. Les requêtes validées sont sauvegardées, comparées aux seuils personnalisés de l'exploitation (avec repli sur les références de l'espèce), et les alertes actives sont dédupliquées par bassin et paramètre. Une valeur redevenue normale résout l'alerte correspondante.

`GET /api/v1/capteurs/{capteur}/mesures` renvoie les mesures les plus récentes en premier, paginées à 25 résultats, avec les alertes liées. La route d'ingestion HMAC retourne `201` après enregistrement. Les mesures de chaque route sont soumises aux mêmes validations et règles du service qualité de l'eau.
