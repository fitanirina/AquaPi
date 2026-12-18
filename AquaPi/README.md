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

### Dépannage de `Illuminate\\Database\\QueryException` à `/login`

Le middleware de connexion efface maintenant une identité de session périmée afin de laisser la page de connexion accessible et affiche une procédure de réparation, plutôt qu'une page d'exception. Pour rétablir l'authentification, démarrer MySQL/MariaDB, vérifier `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` et `DB_PASSWORD` dans `AquaPi/.env`, confirmer que la base `aquapi` existe, puis depuis `AquaPi` lancer :

```powershell
php artisan config:clear
php artisan migrate --force
```

Cette commande applique uniquement les migrations en attente et préserve les données existantes. Ne pas lancer `php artisan migrate:fresh`. Ensuite, fermer et relancer le serveur Laravel et supprimer les cookies du site `127.0.0.1` si une ancienne session persiste. Si l'erreur continue, consulter `storage/logs/laravel.log` : le message SQL précis y identifie la connexion ou table manquante.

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

Ouvrir `http://127.0.0.1:8000`. Pour démarrer sans VS Code, double-cliquer sur [`lancement.bat`](lancement.bat) à la racine de `AquaPi`; le script vérifie PHP/Composer, prépare les migrations et données de démonstration en local, puis ouvre deux fenêtres séparées pour le serveur et le worker. MySQL/MariaDB doit être démarré et la base `aquapi` doit déjà exister.

Si une erreur `Illuminate\Database\QueryException` apparaît au moment de la connexion, ne relancez pas le serveur en boucle : vérifiez d’abord que `.env` pointe vers la base `aquapi` attendue, puis exécutez `php artisan config:clear` et `php artisan migrate:status`. Si des migrations sont `Pending`, lancez `php artisan migrate`, puis `php artisan db:seed` pour créer les comptes de démonstration. Les migrations ajoutent notamment `users.status`, utilisé pour refuser les comptes désactivés. Ne lancez pas `migrate:fresh` sur une base contenant des données à conserver.

### Sécurité des comptes et des capteurs

Les mots de passe sont hachés (bcrypt par défaut, 12 rounds). Sur WampServer, testez d’abord la disponibilité native d’Argon2id avant de choisir ce pilote :

```powershell
php -r "var_export(defined('PASSWORD_ARGON2ID') && password_hash('test', PASSWORD_ARGON2ID) !== false);"
```

Si le résultat est `true`, vous pouvez définir `HASH_DRIVER=argon2id`; sinon conservez `HASH_DRIVER=bcrypt`. Les sessions sont chiffrées avec la clé Laravel. En production, HTTPS est obligatoire et `SESSION_SECURE_COOKIE=true` doit être activé; gardez cette option à `false` en local HTTP. Une perte/rotation de `APP_KEY` sans procédure de re-chiffrement rend les secrets IoT existants illisibles : sauvegardez la clé hors du dépôt, contrôlez-en les accès et documentez sa rotation.

Les capteurs IoT disposent d'un secret aléatoire individuel stocké chiffré. L'interface ne l'affiche qu'à sa création/rotation. La documentation de signature HMAC, d'anti-rejeu et d'appel est dans [`docs/api-capteurs.md`](docs/api-capteurs.md). L'ingestion HMAC exige HTTPS en production; le HMAC authentifie et protège l'intégrité, mais ne chiffre pas le trafic.

La rotation d'`APP_KEY` est une opération de maintenance sensible, à faire uniquement après sauvegarde vérifiée et avec l'application hors ligne : `php artisan down`, puis `php artisan aquapi:rotate-sensor-encryption-key`. Remplacez immédiatement `APP_KEY` dans `.env` par la valeur générée affichée en local, exécutez `php artisan config:clear`, redémarrez les workers (`php artisan queue:restart`) puis `php artisan up`. Ne copiez jamais la nouvelle clé dans un ticket, un journal ou Git. Les sessions existantes seront invalidées.

Les utilisateurs peuvent demander un lien de réinitialisation depuis la page de connexion. La configuration SMTP de `.env` doit être reliée à un vrai service pour que les courriels soient livrés; en développement, utilisez un serveur mail de test. Les jetons personnels Sanctum et secrets de capteurs ne doivent jamais être ajoutés au dépôt.

### Données de démonstration

`php artisan db:seed` prépare un exemple d'exploitation à Madagascar avec une campagne de tilapia, un lot, des mouvements et activités, une récolte partielle, des mesures simulées, un seuil et une alerte de qualité de l'eau. La liste des campagnes ouvre leur fiche de performance (production récoltée, mortalités, survie estimée, alimentation, objectif et marge); le tableau de bord présente aussi les récoltes comparées et les stocks sous seuil. L'historique des activités peut être filtré par période, type, bassin, campagne et utilisateur.

Comptes locaux :

- Administrateur général : `admin@aquapi.test` (créé uniquement lorsque `APP_ENV=local`)
- Responsable : `responsable@aquapi.test`
- Technicien : `technicien@aquapi.test`
- Mot de passe initial : `AquapiDemo2026!`

L’administrateur général accède à l’espace **Plateforme** depuis `/plateforme`. Il peut consulter la vue d’ensemble, gérer les exploitations et leurs profils, créer leurs comptes responsables et techniciens, filtrer l’annuaire global, régler le délai d’alerte/cache et vérifier les files de tâches. Un responsable connecté à son exploitation peut ouvrir **Utilisateurs** pour créer des comptes techniciens. Les comptes désactivés et les exploitations inactives n’ont pas accès aux écrans opérationnels.

Ces identifiants sont réservés à la démonstration locale et ne doivent pas être utilisés en production. En production, provisionnez un administrateur général avec un mot de passe unique et sécurisé.

Pour supprimer toutes les tables puis les recréer, uniquement sur une base sans données à conserver :

```powershell
php artisan migrate:fresh --seed
```

## AquaMap et prévisions

`/gestion/aquamap` affiche les bassins de l’exploitation sur un plan SVG interactif. Les coordonnées, la forme, la rotation et la taille graphique sont conservées séparément du volume physique. Les anciens bassins sans position reçoivent une position à leur première ouverture de la carte; les nouveaux bassins sont placés automatiquement. Le statut « Normal » n’est affiché qu’avec mesure de moins de 24 h et seuils connus; une donnée manquante ou périmée reste explicitement indisponible. Les déplacements sont enregistrés côté serveur et limités au tenant connecté. La carte offre des couches qualité/production/alimentation/alertes/capteurs, un panneau d’historique et une comparaison côte à côte. Appliquer les nouvelles migrations avec `php artisan migrate` avant d’ouvrir la carte.

`/gestion/previsions` (AquaPredict) extrapole sur 30 jours le poids moyen, la biomasse à effectif constant et la consommation alimentaire à partir des pesées et distributions réellement saisies. Les niveaux de confiance dépendent du nombre et de l’espacement des relevés; sans deux pesées valides, la croissance et la biomasse projetée restent vides. Les mortalités, les prix et une date de récolte future ne sont pas inventés.

## Gestion avancée et exports

- L'administrateur général ouvre `/plateforme` pour la synthèse, `/plateforme/configuration` pour le délai des alertes hors ligne et le cache tableau de bord, et `/plateforme/systeme` pour consulter l'état des tables de files `jobs`/`failed_jobs`.
- La fiche d'exploitation contient son type, sa superficie et/ou sa capacité; ces champs sont modifiables depuis la page Exploitations.
- Le responsable peut tenir un répertoire de fournisseurs et les relier aux entrées de stock. Cette extension ajoute la table métier `fournisseurs` (16e table métier), justifiée par la traçabilité des achats. `platform_settings` et `failed_jobs` sont des tables techniques.
- L'historique des mesures d'eau offre un graphe simple par paramètre et un export CSV. Les campagnes ont aussi un export CSV et une page imprimable; dans le navigateur, choisir « Enregistrer au format PDF » pour produire un PDF sans dépendance serveur additionnelle.
- Un scénario k6 progressif est documenté dans [`docs/test-charge.md`](docs/test-charge.md). Ne l'exécuter que sur un environnement de test avec un capteur dédié; il crée des mesures.

Après mise à jour, lancer `php artisan migrate` après sauvegarde de la base. Ne pas exécuter `migrate:fresh` sur des données à conserver.

## Ventes, facturation et livraisons

Le menu « Ventes & factures » (`/gestion/commercial`) suit les clients, commandes (poisson vendu au kg, prix en MGA), factures de suivi, paiements partiels et livraisons. Une ligne peut être liée à une récolte réellement enregistrée; sa quantité encore disponible est contrôlée et réservée contre les autres commandes non annulées. Les clés d’idempotence protègent contre le double-envoi des commandes et paiements. Chaque encaissement crée en transaction une recette financière reliée à la facture et au paiement; lorsqu’une valorisation de récolte antérieure est reprise dans une facture, elle reste dans l’historique mais cesse d’être comptée comme recette encaissée afin d’éviter un double compte. Les écritures sont isolées par exploitation et les paiements ne peuvent pas dépasser le solde. Ce module ne fournit pas encore taxes, avoirs ni numérotation légale : le document imprimable est explicitement un document de suivi, pas une facture fiscale certifiée. Vérifier les règles comptables locales avant usage fiscal. La migration commerciale est additive; sauvegarder puis appliquer `php artisan migrate`.

AquaCompare/AquaTwin au sens d'un jumeau numérique validé ne sont pas encore livrés. Voir [`docs/REFONTE-PRODUIT.md`](docs/REFONTE-PRODUIT.md) pour les limites et les travaux à poursuivre.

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

Les tests utilisent SQLite en mémoire (`:memory:`) configuré dans `phpunit.xml` : ils ne touchent ni à la base locale `aquapi`, ni aux données de démonstration, et ne nécessitent pas de créer `aquapi_test` dans phpMyAdmin. Vérifiez que l’extension PHP `pdo_sqlite` est activée; l’application en utilisation normale conserve MySQL via `.env`.

```powershell
php artisan test
```

## Commandes utiles

```powershell
php artisan migrate:status
php artisan route:list
```

Le schéma relationnel est décrit dans [`docs/conception-modele-donnees.md`](docs/conception-modele-donnees.md) et son diagramme dans [`docs/diagramme-modele-donnees.md`](docs/diagramme-modele-donnees.md). Un rapport technique de travail est disponible dans [`docs/rapport-technique.md`](docs/rapport-technique.md); il doit être personnalisé avec les résultats réels, captures d’écran et explications de l’étudiant avant remise. Le cahier des charges universitaire est archivé dans [`docs/cahier-des-charges-l3.pdf`](docs/cahier-des-charges-l3.pdf).

### Ordonnanceur des capteurs

Pour tester la détection en local, exécuter `php artisan aquapi:sensors-offline --minutes=1`. En production Windows, configurer le Planificateur de tâches pour lancer chaque minute `php artisan schedule:run` dans le dossier du projet. Le worker `php artisan queue:work` doit rester actif pour traiter les notifications asynchrones.
