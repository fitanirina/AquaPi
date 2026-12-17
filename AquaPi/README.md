# AquaPi

AquaPi est une application Laravel de gestion d'une exploitation piscicole à Madagascar. Le projet est réalisé dans le cadre du module Framework PHP / Laravel (Licence 3 SIO). Il vise une gestion traçable de la production, des bassins, des stocks et intrants, des activités, des récoltes, des finances et de la qualité de l'eau.

## Environnement cible

- PHP 7.3.5 (environnement WampServer communiqué)
- Laravel 8.83.29 (version verrouillée dans `composer.lock`)
- MySQL 5.7.26
- Fuseau horaire : `Indian/Antananarivo`
- Devise par défaut : MGA (Ariary)

> PHP 7.3 et MySQL 5.7 sont des versions anciennes. Cette configuration convient au développement local demandé; une mise en production doit utiliser des versions encore maintenues.

## Installation locale sous Windows / WampServer

Depuis la racine du dépôt, ouvrir le dossier Laravel `AquaPi` dans VS Code puis, dans PowerShell :

```powershell
cd .\AquaPi
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

Créer une base vide nommée `aquapi` dans phpMyAdmin. Vérifier ensuite dans `.env` :

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=aquapi
DB_USERNAME=root
DB_PASSWORD=
QUEUE_CONNECTION=database
```

Adapter les identifiants si WampServer utilise un autre compte MySQL. Puis lancer :

```powershell
php artisan key:generate
php artisan config:clear
php artisan migrate
php artisan db:seed
php artisan serve
# Dans un second terminal, pour traiter les notifications en arrière-plan :
php artisan queue:work
```

Ouvrir `http://127.0.0.1:8000`.

### Données de démonstration

`php artisan db:seed` prépare un exemple d'exploitation à Madagascar avec une campagne de tilapia, un lot, des mouvements et activités, une récolte partielle, des mesures simulées, un seuil et une alerte de qualité de l'eau.

Comptes locaux :

- Responsable : `responsable@aquapi.test`
- Technicien : `technicien@aquapi.test`
- Mot de passe initial : `AquapiDemo2026!`

Ces identifiants sont réservés à la démonstration locale et ne doivent pas être utilisés en production.

Pour supprimer toutes les tables puis les recréer, uniquement sur une base sans données à conserver :

```powershell
php artisan migrate:fresh --seed
```

## API des mesures de capteurs

La documentation et l'exemple JSON sont dans [`docs/api-capteurs.md`](docs/api-capteurs.md). Les routes v1 permettent de consulter et transmettre les mesures de qualité de l'eau et sont protégées par Sanctum.

## Structure du dépôt

- `app/Models` : modèles Eloquent et relations
- `app/Services` : logique métier et transactions
- `app/Http/Requests` : validation des entrées
- `app/Http/Controllers/API` : endpoints REST des capteurs
- `database/migrations` : schéma versionné
- `database/seeders` et `database/factories` : jeu de démonstration
- `docs` : conception du modèle, cahier des charges et documentation API
- `tests` : tests unitaires et fonctionnels (à étoffer pendant la réalisation)

## Tests automatisés

Les tests utilisent une base séparée `aquapi_test` configurée dans `phpunit.xml` et `RefreshDatabase` recrée son schéma. Créer cette base vide dans phpMyAdmin avant les tests; ne changez pas `DB_DATABASE` de `phpunit.xml` vers `aquapi`, car les tests détruisent/recréent leur propre schéma.

```powershell
php artisan test
```

## Commandes utiles

```powershell
php artisan migrate:status
php artisan route:list
```

Le schéma relationnel approuvé est décrit dans [`docs/conception-modele-donnees.md`](docs/conception-modele-donnees.md). Le cahier des charges universitaire reçu est archivé dans [`docs/cahier-des-charges-l3.pdf`](docs/cahier-des-charges-l3.pdf).
