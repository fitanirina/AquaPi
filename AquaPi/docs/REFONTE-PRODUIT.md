# Refonte AquaPi — direction et périmètre

## Audit et décision de conception

AquaPi dispose déjà d’un socle Laravel 8 exploitable : espaces séparés par exploitation, rôles, opérations de pisciculture, suivi de l’eau et capteurs, stocks, récoltes, finances et tableau de bord calculé. La refonte s’appuie sur ce socle sans inventer de menus, d’indicateurs ou de flux de production.

### Direction artistique : « terrain calme, données fiables »

- Palette de lagon profond, jade et ivoire; accents orange réservés aux alertes.
- Typographie système robuste pour limiter les dépendances distantes et rester lisible sur les appareils modestes.
- Contraste net, actions explicites, tables utilisables au clavier et états vides compréhensibles.
- Navigation regroupée autour du pilotage, de la production, du suivi technique, des ressources et de la gestion.
- Barre de navigation latérale indépendante sur grand écran et navigation compacte adaptée au mobile; accès compte et déconnexion en haut à droite.
- MGA affiché sans conversion implicite; pas de chiffres de démonstration ajoutés.

## Livrables implémentés dans cette passe

- Shell de navigation harmonisé et accès rapides au compte, notifications et recherche d’exploitation.
- Centre de notifications par utilisateur, avec filtres lu/non lu et actions de lecture protégées contre l’accès aux notifications d’autrui.
- Recherche métier bornée à l’exploitation connectée, sur les bassins, campagnes, lots, espèces, capteurs, fournisseurs, récoltes et opérations financières existantes.
- Profil, mise à jour du mot de passe avec vérification de l’ancien, minimum 12 caractères, rotation du jeton « remember me » et révocation des jetons API Sanctum.
- Journal de traçabilité des requêtes d’écriture authentifiées réussies, sans enregistrer corps de requête ni secrets; périmètre tenant imposé côté serveur et vue de supervision plateforme réservée.
- Vues d’erreur 403/404, formulaires, résultats, filtres, états vides, adaptation mobile et réduction de mouvement.
- Tests fonctionnels dédiés à ces nouveaux parcours et à l’isolation inter-exploitations.

## Données, performance et sécurité

Les requêtes de recherche limitent chaque catégorie à cinq résultats et utilisent les relations d’exploitation comme frontière serveur. Les listes paginent à 20 ou 30 résultats. Le journal ne collecte que l’identité, la route, la méthode, l’IP et un éventuel identifiant de modèle; aucun contenu de formulaire ou secret capteur n’est persisté. Le tableau de bord existant conserve ses calculs métier et avertissements sur les estimations.

La recherche SQL partielle (`LIKE`) privilégie ici la compatibilité avec SQLite et MySQL et les index déjà présents; elle ne remplace pas un moteur de recherche volumineux. Pour une flotte de production nettement plus importante, évaluer les index de texte plein et mesurer la charge réelle avant d’introduire une infrastructure additionnelle.

## Extension AquaMap et AquaPredict

AquaMap ajoute un plan SVG interactif multi-couche avec drag/pan, zoom, recherche, états de qualité conservateurs, édition du dessin (forme, taille, orientation), détails métier, historique récent et comparaison de deux à quatre bassins. Une migration additive ajoute uniquement des colonnes de coordonnées et de dessin sur `bassins`; elle ne touche pas aux mesures ou données de production. AquaPredict fournit une extrapolation descriptive à 30 jours à partir de pesées périodiques et de la moyenne alimentaire observée, avec confiance proportionnelle à la couverture de l’historique.

Ces deux modules ne simulent ni météo, ni mortalité future, ni prix ni récolte garantie. AquaMap ne signale « Normal » qu’avec données d’eau récentes (moins de 24 h) et seuils de l’espèce disponibles; sinon l’état est explicitement indisponible.

## Mise en service et limites de validation

Avant déploiement, exécuter `php artisan migrate --force` pour créer le journal d’audit, puis `php artisan test`. Cette session de travail n’a pas d’interpréteur PHP disponible; ces commandes, les migrations et le rendu navigateur ne peuvent donc pas être certifiés ici. Les migrations existantes restent nécessaires à l’application complète. Le journal commence à collecter les événements une fois sa migration appliquée; aucune rétrospective n’est fabriquée.

## Extension commerciale

Le module Ventes & factures permet de créer des clients tenant-scoped, saisir des commandes avec lignes de poissons en kg, lier une ligne à une récolte réelle et contrôler son poids non réservé, générer une facture due à 30 jours, enregistrer des paiements partiels/intégraux avec contrôle de solde, puis suivre l'état et les informations de livraison. Des clés d’idempotence empêchent les doubles commandes et paiements; les paiements créent en transaction une recette reliée à la facture et au paiement. Lorsqu’une recette provisoire de récolte est facturée, elle reste en historique comme valorisation non encaissée et est exclue des recettes encaissées jusqu’aux paiements. Une commande payée ne peut pas être annulée depuis cet écran : un avoir reste une procédure comptable explicite. Les commandes ne déduisent pas automatiquement des intrants de stock, car aucune règle de stock de poisson vendable n'est configurée dans le domaine existant.

Les factures produites sont des enregistrements de suivi; la génération PDF, taxes, avoirs, numérotation légale, export comptable et notification client ne sont pas encore fournis et doivent être vérifiés/configurés selon les obligations locales avant usage comme facture fiscale. AquaCompare/AquaTwin avancés restent à construire : les comparaisons descriptives actuelles ne constituent pas un jumeau numérique validé.

La migration commerciale est additive. Après sauvegarde et configuration, tester en préproduction puis exécuter `php artisan migrate` et `php artisan test`. PHP n'étant pas disponible ici, les tests, migrations et rendu ne sont pas certifiés dans cet environnement.
