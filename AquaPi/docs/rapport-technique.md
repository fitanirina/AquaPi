# Rapport technique — AquaPi

**Projet individuel — Licence 3 SIO, Framework PHP / Laravel**  
**Domaine :** pisciculture à Madagascar  
**Devise :** MGA — **Fuseau :** `Indian/Antananarivo`  
**État :** version de travail à compléter avec les captures d'écran et la validation locale de l'étudiant.

> Ce rapport est un livrable de travail fondé sur le code source et le cahier des charges. Avant remise, l'étudiant doit confirmer les résultats de tests sur son poste, ajouter ses propres captures, vérifier les choix décrits et compléter les informations personnelles de soutenance.

## 1. Résumé

AquaPi est une application Web de gestion piscicole conçue pour une exploitation, tout en utilisant une architecture SaaS multi-exploitations. Elle centralise la gestion des bassins, campagnes, lots de poissons, activités, intrants, mouvements de stock, récoltes, finances et qualité de l'eau. Les utilisateurs se connectent avec un rôle et un rattachement à leur exploitation; les données opérationnelles sont cloisonnées côté serveur.

Le projet vise à démontrer plus qu'une suite de formulaires CRUD. Les règles métier importantes sont placées dans des services Laravel : consommation de stock non négative avec verrou de ligne, mise à jour d'effectif à la mortalité ou à la récolte, calcul de seuils d'eau et génération d'alertes. L'application comprend aussi une API protégée par Sanctum, des événements et listeners, des notifications en file d'attente, du cache pour les indicateurs et une commande planifiée de détection des capteurs silencieux.

## 2. Contexte et besoin

Une petite exploitation piscicole doit suivre simultanément les unités de production, les cycles d'élevage, les intrants distribués, les pertes, les récoltes et les opérations financières. Des registres papier ou fichiers séparés rendent difficiles la recherche de l'historique, la détection des incohérences et l'identification des stocks critiques.

AquaPi est contextualisé pour Madagascar : interface francophone, montants exprimés en ariary (MGA), fuseau horaire `Indian/Antananarivo` et exemples de données issus d'une exploitation piscicole locale. Le module individuel spécialisé est la qualité de l'eau : capteurs, mesures, seuils personnalisés et alertes. La contrainte métier principale est l'intégrité des quantités et l'isolation stricte entre exploitations.

## 3. Acteurs et périmètres

### 3.1 Administrateur général

Un compte `admin` sans `exploitation_id` est réservé à l'administration plateforme. Il crée ou désactive les exploitations puis crée les premiers responsables et techniciens. Il n'accède pas automatiquement aux opérations métier d'une exploitation; les routes plateforme sont séparées des routes opérationnelles.

### 3.2 Responsable d'exploitation

Le responsable gère les bassins et campagnes, les lots, les stocks, les récoltes, la qualité de l'eau, les finances et les comptes techniciens de son exploitation. Les autorisations sont vérifiées par les Policies et contrôleurs côté serveur, et pas seulement en masquant les boutons.

### 3.3 Technicien

Le technicien saisit les activités et mesures opérationnelles et consulte les informations permises. Il ne reçoit pas les droits de gestion des utilisateurs ou les actions réservées au responsable.

## 4. Analyse fonctionnelle

Les fonctions livrées couvrent :

- authentification avec contrôle du statut du compte;
- gestion des exploitations par l'administrateur général;
- gestion des utilisateurs et des rôles;
- bassins, campagnes et lots;
- activités de mortalité, pesée, alimentation et entretien;
- intrants, entrées/sorties/ajustements et suivi des stocks;
- récoltes partielles ou totales et mise à jour du lot;
- dépenses, recettes et marge simplifiée;
- tableau de bord avec effectif, biomasse, survie estimée, finances, stocks critiques et alertes;
- mesures d'eau depuis l'interface ou API, seuils personnalisés, alertes et statut des capteurs;
- recherche, filtres, tri et pagination sur les listes opérationnelles; l'historique d'activités filtre aussi par bassin, campagne, période, type et utilisateur;
- fiche de performance d'une campagne et comparaison des productions récoltées, avec indicateurs de marge, alimentation, mortalités et objectif;
- stocks critiques mis en évidence sur le tableau de bord;
- tableau administrateur avec annuaire des utilisateurs, paramètres de délai capteur/cache et supervision en lecture seule des tables de queue;
- répertoire de fournisseurs propre à chaque exploitation, associé aux entrées de stock;
- graphe des 30 derniers relevés d'un paramètre d'eau, export CSV des mesures/campagnes et rapport campagne imprimable en PDF depuis le navigateur.

La saisie manuelle des mesures facilite la démonstration en l'absence de matériel connecté; elle passe par le même service métier que l'API.

## 5. Règles métier principales

1. Chaque compte opérationnel appartient à une seule exploitation; l'administrateur général seul peut avoir un rattachement nul.
2. Les requêtes opérationnelles filtrent par l'exploitation de l'utilisateur et les relations entrantes sont vérifiées côté serveur.
3. Un bassin peut accueillir des campagnes successives, mais le service de campagne interdit deux campagnes actives incompatibles sur le même bassin.
4. Une campagne est associée à une espèce et au plus à un lot selon le modèle adopté.
5. Les mortalités diminuent la quantité actuelle du lot; une quantité supérieure au stock de poissons est refusée.
6. Les récoltes partielles diminuent l'effectif dans une transaction et ne peuvent dépasser l'effectif restant. Le prix de récolte peut créer une recette liée.
7. Une sortie d'intrant ne peut dépasser le stock disponible. Un ajustement conserve un mouvement d'audit et peut déclencher l'alerte critique.
8. Les seuils d'eau personnalisés sont définis par exploitation et espèce. Une valeur absente retombe sur la référence globale de l'espèce lorsqu'elle existe.
9. Une anomalie déjà active ne crée pas une nouvelle alerte à chaque mesure; une anomalie corrigée résout l'alerte correspondante.
10. Un compte désactivé ou rattaché à une exploitation inactive n'accède pas aux fonctions opérationnelles ni à l'API.

## 6. Modèle de données

Le noyau initial comprend 15 tables métier. L'extension de traçabilité fournisseur ajoute `fournisseurs`, soit 16 tables métier : `exploitations`, `users`, `bassins`, `especes`, `campagnes`, `lots_poissons`, `intrants`, `mouvements_stock`, `activites`, `capteurs`, `mesures_eau`, `seuils_qualite`, `alertes`, `recoltes`, `operations_financieres` et `fournisseurs`. Cette 16e table est justifiée par le besoin d'un répertoire normalisé, isolé par exploitation, et de relier les fournisseurs aux entrées de stock. `platform_settings` est une table technique de configuration; `failed_jobs` est fournie par la migration Laravel 2019 déjà présente. Ces tables ne sont pas des entités métier piscicoles.

Les relations détaillées, cardinalités et diagramme Mermaid sont fournis dans [`diagramme-modele-donnees.md`](diagramme-modele-donnees.md). Les décisions du modèle évitent une table séparée pour chaque type d'activité : mortalité et croissance sont des enregistrements structurés dans `activites`. Le catalogue d'espèces est global, alors que les seuils appliqués sont propres à l'exploitation.

Les migrations définissent clés étrangères et index pour le filtrage tenant, l'historique des mesures, les alertes actives et les recherches fréquentes. L'ajout de `traitee_par_id` et `commentaire_resolution` conserve la traçabilité du traitement des alertes.

## 7. Architecture Laravel

- **Models Eloquent** : entités et relations.
- **Controllers Web/API** : orchestration HTTP, sans déplacer les règles transactionnelles dans les vues.
- **Form Requests** : validation dédiée notamment aux activités, stocks, campagnes, lots, récoltes et mesures API.
- **Services** : `StockService`, `HarvestService`, `ProductionService`, `WaterQualityService`, `DashboardService`, ainsi que les services de campagne et de lot.
- **Policies / middleware** : autorisation par rôle et tenant, statut d'exploitation et espace plateforme.
- **Events / Listeners / Notifications** : événements de stock critique, récolte et qualité de l'eau, avec notifications database en file.
- **API Resources** : réponse de mesure structurée.
- **Tests Feature** : parcours de règles métier, API, authentification, permissions et séparation des exploitations.

Le schéma Laravel 8 est conservé compatible avec l'environnement cible PHP 7.3.5/MySQL 5.7. Les migrations sont additives; la base existante ne doit pas être réinitialisée pour une mise à jour normale.

## 8. Transactions et concurrence

Le cas de concurrence principal est la consommation simultanée d'un même stock. `StockService` ouvre une transaction, recharge l'intrant avec `lockForUpdate`, calcule les quantités en millièmes pour limiter les erreurs d'arrondi, refuse la sortie si le stock est insuffisant et crée le mouvement dans la même transaction. Une erreur annule l'ensemble.

`HarvestService` et `ProductionService` verrouillent également le lot avant de vérifier puis modifier l'effectif. La création de la récolte ou activité et l'actualisation du lot sont atomiques. Ces mécanismes empêchent des doubles sorties ou récoltes excédant la quantité disponible en cas de requêtes concurrentes.

## 9. Qualité de l'eau et module spécialisé

Les mesures sont associées à un capteur, lui-même rattaché à un bassin et donc à une exploitation. `WaterQualityService` valide qu'au moins un paramètre est fourni, écrit la mesure et met à jour le dernier contact du capteur dans une transaction. Pendant une campagne active, il applique les seuils personnalisés et, à défaut, les références d'espèce.

La comparaison couvre température, pH, oxygène dissous et transparence lorsque les seuils pertinents sont renseignés. Les anomalies entraînent une alerte anti-doublon; le retour à une valeur normale résout l'alerte de paramètre. Un événement transmet les nouvelles alertes au listener de notification.

Les seuils sont configurables par espèce et exploitation. Les alertes peuvent être résolues par les rôles habilités, avec date, responsable et commentaire. La commande `aquapi:sensors-offline` repère les capteurs silencieux depuis le délai configuré et évite les alertes en double. Elle est planifiée toutes les cinq minutes. La réception d'une nouvelle mesure réactive le capteur et clôt son alerte de silence.

## 10. API REST

L'API v1 expose l'historique et la création des mesures par capteur sous `/api/v1/capteurs/{capteur}/mesures`. Les routes sont protégées par Sanctum, limitées à un utilisateur actif d'une exploitation active et valident les paramètres. La réponse de création utilise le code HTTP 201; les erreurs d'authentification, d'autorisation et de validation correspondent aux codes HTTP appropriés.

Le guide technique et l'exemple de jeton local sont dans [`api-capteurs.md`](api-capteurs.md). Les jetons ne doivent pas être ajoutés au dépôt ou communiqués publiquement.

## 11. Sécurité et isolation

La connexion impose un compte `active`. Le middleware d'exploitation vérifie aussi l'état de l'exploitation à chaque requête opérationnelle; l'API applique la même restriction. L'espace plateforme est réservé aux comptes administrateurs généraux explicitement non rattachés à une exploitation.

Les formulaires web utilisent CSRF; Blade échappe les valeurs affichées; les modèles utilisent une liste de champs mass-assignable; les mots de passe sont hachés; les entrées reçoivent une validation Laravel; les rôles et les appartenances sont revérifiés côté serveur. Les erreurs d'accès inter-tenant sont testées par des tests Feature.

## 12. Événements, notifications, files et planification

Les événements métier existants séparent les traitements complémentaires des services transactionnels. Le listener `NotifyWaterAlert` implémente `ShouldQueue`, et les notifications sont enregistrées dans le canal database. `NotifyStockCritical` traite le seuil de stock, tandis que `LogHarvestRecorded` conserve une trace de récolte.

La commande de détection des capteurs hors ligne est configurée dans le Scheduler. En développement, `QUEUE_CONNECTION=database` nécessite un worker `php artisan queue:work`. En exploitation Windows, une tâche planifiée doit lancer `php artisan schedule:run` chaque minute; l'ordonnanceur Laravel applique ensuite la fréquence prévue.

## 13. Cache et invalidation

Les agrégats du tableau de bord sont mis en cache par clé d'exploitation pour une durée bornée. Les services de stock, production, récolte et qualité de l'eau invalident la clé après une écriture qui peut modifier les indicateurs. Cette clé tenant-scopée évite de partager des statistiques entre exploitations.

## 14. Tests et stratégie de validation

La suite PHPUnit utilise une base dédiée `aquapi_test` et `RefreshDatabase`. Les tests couvrent notamment authentification, API des mesures, isolement tenant, stock, récoltes, lots, activités, administration des utilisateurs et exploitations, seuils et traitement des alertes.

Avant remise, exécuter sur la configuration locale cible :

```powershell
php artisan migrate
php artisan test
php artisan route:list
php artisan aquapi:sensors-offline --minutes=1
```

La base `aquapi_test` doit être créée et rester séparée de la base de travail. `migrate:fresh` n'est pas une commande de mise à jour et détruit les tables de la base visée. Au moment de rédaction, l'étudiant indique que les tests des modifications actuelles passent sur son poste. Avant la remise, remplacer cette mention par le résultat exact (`N tests, M assertions`), la version PHP/MySQL réellement utilisée et, si possible, une capture du terminal.

## 15. Installation, données de démonstration et exploitation

Le README fournit la procédure WampServer, configuration `.env`, migrations, seeders, lancement de l'application et du worker. Le seeder prépare des données piscicoles de démonstration. En environnement local, les comptes de démonstration sont documentés dans le README; leurs mots de passe sont exclusivement destinés au développement.

La mise à jour d'une base comportant déjà des données se fait avec `php artisan migrate` après sauvegarde. La reconstruction par `migrate:fresh --seed` est réservée à une base locale jetable, après vérification explicite du nom de base.

## 16. Limites et perspectives

L'application n'intègre pas physiquement un fabricant de capteurs; le protocole d'ingestion est documenté et les mesures peuvent être simulées ou saisies manuellement. Les recommandations du tableau de bord sont des indicateurs calculés à partir des saisies, pas des prescriptions vétérinaires ou aquacoles. La procédure de récupération de compte, la distribution sécurisée des mots de passe provisoires et le déploiement en production nécessitent une configuration supplémentaire.

Les exports CSV des campagnes et mesures, la fiche imprimable des campagnes (enregistrement PDF depuis le navigateur), le graphe des 30 dernières mesures sélectionnées, le répertoire fournisseur et l'association fournisseur aux entrées de stock sont implémentés. L'administration dispose aussi d'une configuration pour le cache du tableau de bord et le délai d'alerte capteur hors ligne, ainsi que d'une supervision de lecture seule des jobs et failed jobs. Le script de charge k6 est fourni, mais doit être exécuté et documenté sur une instance de test; la supervision ne prouve pas à elle seule que worker et ordonnanceur sont en cours d'exécution. Les rapports finaux, captures et résultats réels de validation restent à compléter par l'étudiant.

## 17. Préparation de la démonstration

Ordre de démonstration recommandé :

1. Connexion administrateur général, création d'une exploitation et d'un responsable.
2. Connexion responsable, création d'un technicien et vérification de l'accès limité au tenant.
3. Présentation d'un bassin, campagne et lot de démonstration.
4. Enregistrement d'une mortalité ou d'une consommation d'intrant et explication de la transaction/verrou.
5. Saisie d'une mesure d'eau hors seuil, apparition de l'alerte, puis traitement avec commentaire.
6. Présentation d'une récolte et de son effet sur le lot et les finances.
7. Exécution des tests de règle métier, d'API et d'isolation.

Ajouter ici des captures d'écran personnelles et une courte explication orale de chaque relation, Policy, Service, transaction et test présentés.
