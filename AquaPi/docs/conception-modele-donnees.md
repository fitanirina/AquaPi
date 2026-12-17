# AquaPi --- Conception du modèle de données

**Version :** 1.0\
**Statut :** Proposition de conception à valider\
**Périmètre :** 16 tables métier après ajout justifié des fournisseurs

## 1. Objectif

Ce document décrit le modèle de données de l'application **AquaPi**,
destinée à la gestion d'exploitations piscicoles. Il sert de référence
pour la création du MCD, du MLD, des migrations Laravel et des règles
métier.

Le modèle est conçu pour une application SaaS multi-exploitations :
chaque exploitation dispose de ses propres données, isolées de celles
des autres exploitations.

## 2. Décisions métier retenues

1.  Le noyau comprend 15 tables métier; l'extension demandée de traçabilité des approvisionnements ajoute `fournisseurs` comme 16e table métier. Elle normalise les coordonnées des fournisseurs et relie ceux-ci aux entrées de stock, par exploitation. `platform_settings` est une table technique ajoutée; `failed_jobs` est déjà créée par la migration Laravel de 2019. Elles ne sont pas comptées comme entités métier.
2.  Les suivis de croissance et de mortalité sont enregistrés comme des
    activités structurées dans `activites` ; aucune table `suivis_lot`
    supplémentaire n'est créée.
3.  Un utilisateur appartient à une seule exploitation. L'association
    peut être nulle uniquement pour un administrateur global de la
    plateforme.
4.  Le catalogue des espèces est global et partagé entre les
    exploitations.
5.  Les seuils de qualité de l'eau sont définis par espèce et
    personnalisables pour chaque exploitation.
6.  Une campagne concerne un seul bassin et une seule espèce.
7.  Un bassin ne peut avoir qu'une campagne active à la fois, mais peut
    accueillir plusieurs campagnes successives.
8.  Un lot peut faire l'objet de plusieurs récoltes partielles.
9.  Les mesures d'eau sont reçues automatiquement depuis les capteurs
    via une API. Un mode de simulation peut être utilisé pour les
    démonstrations.
10. Les stocks, activités, capteurs, mesures, alertes, récoltes et
    opérations financières sont rattachés à une exploitation,
    directement ou par une relation métier contrôlée.

## 3. Liste des 16 tables métier

    N° Table                      Rôle
  ---- -------------------------- --------------------------------------------
     1 `exploitations`            Informations des exploitations
     2 `utilisateurs`             Comptes et rattachement à une exploitation
     3 `bassins`                  Bassins piscicoles
     4 `especes`                  Catalogue global des espèces
     5 `campagnes`                Cycles d'élevage dans les bassins
     6 `lots_poissons`            Population de poissons d'une campagne
     7 `intrants`                 Aliments et consommables
     8 `mouvements_stock`         Entrées, sorties et ajustements de stock
     9 `activites`                Opérations et suivis structurés
    10 `capteurs`                 Capteurs associés aux bassins
    11 `mesures_eau`              Historique des mesures transmises
    12 `seuils_qualite`           Seuils par espèce et exploitation
    13 `alertes`                  Anomalies et alertes générées
    14 `recoltes`                 Récoltes partielles ou totales
    15 `operations_financieres`   Dépenses et recettes
    16 `fournisseurs`             Répertoire par exploitation et traçabilité des entrées

> Les tables techniques éventuellement ajoutées par Laravel ou par un
> système d'authentification (sessions, cache, migrations,
> réinitialisation de mot de passe, etc.) ne sont pas comptées dans les
> 16 tables métier après extension fournisseur. Pour rester compatible avec l'authentification Laravel,
> l'entité métier `utilisateurs` est stockée dans la table physique `users`
> déjà créée par le squelette; la migration AquaPi l'étend avec son rôle,
> son statut et son rattachement à l'exploitation.

## 4. Description des tables

Les types ci-dessous sont indicatifs et pourront être adaptés au moteur
SQL choisi. Les clés primaires sont des identifiants numériques
auto-incrémentés. Les dates sont stockées en `date`, `datetime` ou
`timestamp` selon leur usage.

### 4.1 `exploitations`

  Champ                        Type indicatif   Contraintes / description
  ---------------------------- ---------------- ---------------------------
  `id`                         BIGINT           PK
  `nom`                        VARCHAR(150)     Obligatoire
  `type_exploitation`          VARCHAR(80)      Obligatoire
  `responsable`                VARCHAR(150)     Facultatif
  `adresse`                    VARCHAR(255)     Localisation, facultatif
  `superficie_ha`              DECIMAL(10,2)    Facultatif
  `capacite_m3`                DECIMAL(12,2)    Facultatif
  `telephone`                  VARCHAR(30)      Facultatif
  `email`                      VARCHAR(150)     Facultatif
  `devise`                     CHAR(3)          Par défaut `MGA`
  `statut`                     VARCHAR(20)      Active / inactive
  `created_at`, `updated_at`   TIMESTAMP        Horodatage

### 4.2 `utilisateurs`

  -----------------------------------------------------------------------
  Champ                   Type indicatif          Contraintes /
                                                  description
  ----------------------- ----------------------- -----------------------
  `id`                    BIGINT                  PK

  `exploitation_id`       BIGINT                  FK vers
                                                  `exploitations.id`,
                                                  nullable uniquement
                                                  pour l'administrateur
                                                  global

  `nom`                   VARCHAR(100)            Obligatoire

  `prenom`                VARCHAR(100)            Facultatif

  `email`                 VARCHAR(150)            Unique

  `password`              VARCHAR(255)            Mot de passe haché

  `role`                  VARCHAR(30)             `admin`, `responsable`
                                                  ou `technicien`

  `statut`                VARCHAR(20)             Active / inactive

  `created_at`,           TIMESTAMP               Horodatage
  `updated_at`                                    
  -----------------------------------------------------------------------

Règle : un utilisateur non global doit obligatoirement être rattaché à
une exploitation. Un utilisateur ne peut pas appartenir à plusieurs
exploitations.

### 4.3 `bassins`

  Champ                        Type indicatif   Contraintes / description
  ---------------------------- ---------------- -----------------------------------------
  `id`                         BIGINT           PK
  `exploitation_id`            BIGINT           FK vers `exploitations.id`
  `nom`                        VARCHAR(100)     Obligatoire, unique dans l'exploitation
  `type`                       VARCHAR(50)      Étang, bassin béton, bac, etc.
  `volume_m3`                  DECIMAL(10,2)    Volume en m³
  `capacite_max`               INT              Capacité indicative en poissons
  `statut`                     VARCHAR(20)      Disponible, occupé, maintenance
  `description`                TEXT             Facultatif
  `created_at`, `updated_at`   TIMESTAMP        Horodatage

### 4.4 `especes`

Catalogue global : les espèces ne sont pas dupliquées pour chaque
exploitation.

  Champ                        Type indicatif   Contraintes / description
  ---------------------------- ---------------- ---------------------------
  `id`                         BIGINT           PK
  `nom`                        VARCHAR(120)     Obligatoire
  `nom_scientifique`           VARCHAR(150)     Facultatif
  `description`                TEXT             Facultatif
  `temperature_min`            DECIMAL(5,2)     Référence indicative
  `temperature_max`            DECIMAL(5,2)     Référence indicative
  `ph_min`                     DECIMAL(4,2)     Référence indicative
  `ph_max`                     DECIMAL(4,2)     Référence indicative
  `oxygene_min`                DECIMAL(5,2)     Référence indicative
  `actif`                      BOOLEAN          Par défaut vrai
  `created_at`, `updated_at`   TIMESTAMP        Horodatage

Les valeurs de référence de cette table servent de valeurs par défaut ou
d'information générale. Les seuils réellement utilisés pour les alertes
sont ceux de `seuils_qualite`.

### 4.5 `campagnes`

  Champ                        Type indicatif   Contraintes / description
  ---------------------------- ---------------- -------------------------------------
  `id`                         BIGINT           PK
  `bassin_id`                  BIGINT           FK vers `bassins.id`
  `espece_id`                  BIGINT           FK vers `especes.id`
  `nom`                        VARCHAR(120)     Obligatoire
  `date_debut`                 DATE             Obligatoire
  `date_fin_prevue`            DATE             Facultatif
  `date_fin_reelle`            DATE             Facultatif
  `statut`                     VARCHAR(20)      Prévue, en cours, terminée, annulée
  `objectif_production_kg`     DECIMAL(12,2)    Facultatif
  `observations`               TEXT             Facultatif
  `created_at`, `updated_at`   TIMESTAMP        Horodatage

Règle : une campagne appartient à un bassin et utilise une seule espèce.
Une contrainte applicative et transactionnelle doit empêcher deux
campagnes simultanément actives dans le même bassin.

### 4.6 `lots_poissons`

  -------------------------------------------------------------------------
  Champ                     Type indicatif          Contraintes /
                                                    description
  ------------------------- ----------------------- -----------------------
  `id`                      BIGINT                  PK

  `campagne_id`             BIGINT                  FK vers `campagnes.id`,
                                                    unique si une campagne
                                                    possède un seul lot

  `date_empoissonnement`    DATE                    Obligatoire

  `quantite_initiale`       INT                     Nombre initial de
                                                    poissons

  `quantite_actuelle`       INT                     Nombre estimé restant

  `poids_moyen_initial_g`   DECIMAL(10,2)           Facultatif

  `poids_moyen_actuel_g`    DECIMAL(10,2)           Mis à jour par les
                                                    suivis

  `statut`                  VARCHAR(20)             En élevage, récolté,
                                                    clôturé

  `observations`            TEXT                    Facultatif

  `created_at`,             TIMESTAMP               Horodatage
  `updated_at`                                      
  -------------------------------------------------------------------------

La quantité actuelle doit être cohérente avec les mortalités et les
récoltes enregistrées. Les mises à jour doivent être effectuées dans des
transactions.

### 4.7 `intrants`

  Champ                        Type indicatif   Contraintes / description
  ---------------------------- ---------------- -----------------------------------------
  `id`                         BIGINT           PK
  `exploitation_id`            BIGINT           FK vers `exploitations.id`
  `nom`                        VARCHAR(120)     Obligatoire
  `categorie`                  VARCHAR(50)      Aliment, traitement, consommable, autre
  `unite`                      VARCHAR(20)      kg, sac, litre, unité, etc.
  `quantite_stock`             DECIMAL(12,3)    Stock courant
  `stock_minimum`              DECIMAL(12,3)    Seuil d'alerte
  `prix_unitaire`              DECIMAL(12,2)    Facultatif
  `actif`                      BOOLEAN          Par défaut vrai
  `created_at`, `updated_at`   TIMESTAMP        Horodatage

Contrainte recommandée : unicité du nom d'intrant par exploitation,
selon la catégorie si nécessaire.

### 4.8 `mouvements_stock`

  Champ                        Type indicatif   Contraintes / description
  ---------------------------- ---------------- ----------------------------
  `id`                         BIGINT           PK
  `intrant_id`                 BIGINT           FK vers `intrants.id`
  `utilisateur_id`             BIGINT           FK vers `utilisateurs.id`
  `fournisseur_id`             BIGINT           FK nullable vers `fournisseurs.id` pour les entrées
  `type_mouvement`             VARCHAR(20)      Entrée, sortie, ajustement
  `quantite`                   DECIMAL(12,3)    Strictement positive
  `date_mouvement`             DATETIME         Obligatoire
  `motif`                      VARCHAR(255)     Facultatif
  `reference`                  VARCHAR(100)     Facultatif
  `created_at`, `updated_at`   TIMESTAMP        Horodatage

Chaque mouvement doit modifier le stock de l'intrant dans une
transaction. Une sortie ne doit jamais rendre le stock négatif. Utiliser
un verrouillage de ligne (`lockForUpdate`) lors des opérations
concurrentes.

### 4.8.1 `fournisseurs`

Chaque fournisseur appartient à une exploitation et conserve les coordonnées utiles à l'approvisionnement. Une entrée de stock peut référencer un fournisseur; la clé étrangère est nullable pour conserver l'historique existant et permettre les achats sans fournisseur déclaré.

### 4.9 `activites`

Cette table contient les activités courantes et les suivis structurés de
croissance et de mortalité.

  ---------------------------------------------------------------------------
  Champ                       Type indicatif          Contraintes /
                                                      description
  --------------------------- ----------------------- -----------------------
  `id`                        BIGINT                  PK

  `exploitation_id`           BIGINT                  FK vers
                                                      `exploitations.id`

  `bassin_id`                 BIGINT                  FK vers `bassins.id`

  `campagne_id`               BIGINT                  FK vers `campagnes.id`,
                                                      nullable si non
                                                      applicable

  `lot_poisson_id`            BIGINT                  FK vers
                                                      `lots_poissons.id`,
                                                      nullable si non
                                                      applicable

  `utilisateur_id`            BIGINT                  FK vers
                                                      `utilisateurs.id`

  `type_activite`             VARCHAR(30)             Alimentation, pesée,
                                                      mortalité, nettoyage,
                                                      traitement, entretien,
                                                      changement_eau, autre

  `date_activite`             DATETIME                Obligatoire

  `quantite_aliment_kg`       DECIMAL(10,3)           Pour alimentation

  `nombre_poissons_mesures`   INT                     Pour une pesée

  `poids_moyen_g`             DECIMAL(10,2)           Pour une pesée

  `taille_moyenne_cm`         DECIMAL(10,2)           Facultatif

  `nombre_morts`              INT                     Pour mortalité

  `description`               TEXT                    Observations et détails

  `created_at`, `updated_at`  TIMESTAMP               Horodatage
  ---------------------------------------------------------------------------

Règles : - Une activité de pesée doit renseigner les données de mesure
nécessaires. - Une activité de mortalité doit indiquer un nombre de
morts strictement positif. - Une activité d'alimentation doit renseigner
la quantité distribuée si elle est connue. - Les champs non concernés
par le type d'activité restent nuls. - Les validations doivent être
faites dans les Form Requests et les Services Laravel. -
L'enregistrement d'une mortalité doit mettre à jour la quantité actuelle
du lot de manière transactionnelle.

### 4.10 `capteurs`

  -------------------------------------------------------------------------------
  Champ                           Type indicatif          Contraintes /
                                                          description
  ------------------------------- ----------------------- -----------------------
  `id`                            BIGINT                  PK

  `bassin_id`                     BIGINT                  FK vers `bassins.id`

  `identifiant`                   VARCHAR(120)            Identifiant technique
                                                          unique

  `type_capteur`                  VARCHAR(30)             Température, pH,
                                                          oxygène, transparence,
                                                          multi-paramètres

  `mode`                          VARCHAR(20)             Réel ou simulation

  `date_derniere_communication`   DATETIME                Facultatif

  `statut`                        VARCHAR(20)             Actif, inactif,
                                                          hors_ligne

  `created_at`, `updated_at`      TIMESTAMP               Horodatage
  -------------------------------------------------------------------------------

Un capteur est rattaché à un bassin. L'identifiant technique doit être
unique.

### 4.11 `mesures_eau`

  Champ                        Type indicatif   Contraintes / description
  ---------------------------- ---------------- -------------------------------------
  `id`                         BIGINT           PK
  `capteur_id`                 BIGINT           FK vers `capteurs.id`
  `date_mesure`                DATETIME         Date réelle de la mesure
  `temperature`                DECIMAL(5,2)     Facultatif
  `ph`                         DECIMAL(4,2)     Facultatif
  `oxygene_dissous`            DECIMAL(6,2)     Facultatif
  `transparence_cm`            DECIMAL(6,2)     Facultatif
  `donnees_brutes`             JSON             Facultatif, données complémentaires
  `created_at`, `updated_at`   TIMESTAMP        Horodatage

Une mesure doit contenir au moins un paramètre exploitable. Les valeurs
doivent être validées avant enregistrement. Prévoir un index sur
(`capteur_id`, `date_mesure`) pour accélérer les historiques.

### 4.12 `seuils_qualite`

Cette table stocke les seuils réellement appliqués par une exploitation
pour une espèce donnée.

  Champ                        Type indicatif   Contraintes / description
  ---------------------------- ---------------- ----------------------------
  `id`                         BIGINT           PK
  `exploitation_id`            BIGINT           FK vers `exploitations.id`
  `espece_id`                  BIGINT           FK vers `especes.id`
  `temperature_min`            DECIMAL(5,2)     Facultatif
  `temperature_max`            DECIMAL(5,2)     Facultatif
  `ph_min`                     DECIMAL(4,2)     Facultatif
  `ph_max`                     DECIMAL(4,2)     Facultatif
  `oxygene_min`                DECIMAL(6,2)     Facultatif
  `transparence_min_cm`        DECIMAL(6,2)     Facultatif
  `transparence_max_cm`        DECIMAL(6,2)     Facultatif
  `created_at`, `updated_at`   TIMESTAMP        Horodatage

Contrainte : unicité du couple (`exploitation_id`, `espece_id`). Les
seuils peuvent être initialisés à partir des références de l'espèce puis
personnalisés. Les valeurs limites doivent être cohérentes (minimum
inférieur au maximum).

### 4.13 `alertes`

  -----------------------------------------------------------------------
  Champ                   Type indicatif          Contraintes /
                                                  description
  ----------------------- ----------------------- -----------------------
  `id`                    BIGINT                  PK

  `exploitation_id`       BIGINT                  FK vers
                                                  `exploitations.id`

  `mesure_eau_id`         BIGINT                  FK vers
                                                  `mesures_eau.id`,
                                                  nullable si alerte non
                                                  issue d'une mesure

  `bassin_id`             BIGINT                  FK vers `bassins.id`

  `type_alerte`           VARCHAR(40)             Eau, capteur, stock,
                                                  mortalité, autre

  `parametre`             VARCHAR(40)             Température, pH,
                                                  oxygène, stock, etc.

  `valeur_detectee`       DECIMAL(12,3)           Facultatif

  `seuil_reference`       DECIMAL(12,3)           Facultatif

  `gravite`               VARCHAR(20)             Information,
                                                  avertissement, critique

  `message`               TEXT                    Explication

  `statut`                VARCHAR(20)             Active, en cours,
                                                  résolue, ignorée

  `date_detection`        DATETIME                Obligatoire

  `date_resolution`       DATETIME                Facultatif

  `created_at`,           TIMESTAMP               Horodatage
  `updated_at`                                    
  -----------------------------------------------------------------------

Prévoir une logique anti-doublon : une anomalie persistante ne doit pas
générer une nouvelle alerte à chaque mesure. Une nouvelle alerte peut
être créée après résolution puis réapparition du problème.

### 4.14 `recoltes`

  Champ                        Type indicatif   Contraintes / description
  ---------------------------- ---------------- ----------------------------
  `id`                         BIGINT           PK
  `lot_poisson_id`             BIGINT           FK vers `lots_poissons.id`
  `utilisateur_id`             BIGINT           FK vers `utilisateurs.id`
  `date_recolte`               DATETIME         Obligatoire
  `nombre_poissons`            INT              Strictement positif
  `poids_total_kg`             DECIMAL(12,3)    Strictement positif
  `poids_moyen_g`              DECIMAL(10,2)    Facultatif ou calculé
  `prix_total`                 DECIMAL(14,2)    Facultatif
  `observations`               TEXT             Facultatif
  `created_at`, `updated_at`   TIMESTAMP        Horodatage

Chaque récolte diminue la quantité actuelle du lot dans une transaction.
Interdire une récolte supérieure à la quantité disponible. Une campagne
peut comporter plusieurs récoltes.

### 4.15 `operations_financieres`

  -----------------------------------------------------------------------
  Champ                   Type indicatif          Contraintes /
                                                  description
  ----------------------- ----------------------- -----------------------
  `id`                    BIGINT                  PK

  `exploitation_id`       BIGINT                  FK vers
                                                  `exploitations.id`

  `campagne_id`           BIGINT                  FK vers `campagnes.id`,
                                                  nullable

  `utilisateur_id`        BIGINT                  FK vers
                                                  `utilisateurs.id`

  `type_operation`        VARCHAR(20)             Dépense ou recette

  `categorie`             VARCHAR(60)             Aliment, matériel,
                                                  vente_poissons,
                                                  transport, etc.

  `libelle`               VARCHAR(180)            Obligatoire

  `montant`               DECIMAL(14,2)           Strictement positif

  `date_operation`        DATE                    Obligatoire

  `reference`             VARCHAR(100)            Facultatif

  `observations`          TEXT                    Facultatif

  `created_at`,           TIMESTAMP               Horodatage
  `updated_at`                                    
  -----------------------------------------------------------------------

Les montants sont interprétés dans la devise de l'exploitation. Une
dépense ou une recette doit être clairement identifiée par
`type_operation`.

## 5. Relations et cardinalités

  -----------------------------------------------------------------------
  Entité source     Cardinalité       Entité cible      Interprétation
  ----------------- ----------------- ----------------- -----------------
  Exploitation      1,N               Utilisateur       Une exploitation
                                                        possède plusieurs
                                                        utilisateurs

  Exploitation      1,N               Bassin            Une exploitation
                                                        possède plusieurs
                                                        bassins

  Exploitation      1,N               Intrant           Une exploitation
                                                        gère plusieurs
                                                        intrants

  Exploitation      1,N               Activité          Une exploitation
                                                        enregistre
                                                        plusieurs
                                                        activités

  Exploitation      1,N               Seuil qualité     Une exploitation
                                                        configure
                                                        plusieurs seuils

  Exploitation      1,N               Alerte            Une exploitation
                                                        possède plusieurs
                                                        alertes

  Exploitation      1,N               Opération         Une exploitation
                                      financière        possède plusieurs
                                                        opérations

  Bassin            1,N               Campagne          Un bassin
                                                        accueille
                                                        plusieurs
                                                        campagnes
                                                        successives

  Espèce            1,N               Campagne          Une espèce peut
                                                        être utilisée
                                                        dans plusieurs
                                                        campagnes

  Campagne          1,1               Lot de poissons   Une campagne
                                                        possède un lot

  Lot de poissons   1,N               Récolte           Un lot peut avoir
                                                        plusieurs
                                                        récoltes

  Bassin            1,N               Capteur           Un bassin peut
                                                        posséder
                                                        plusieurs
                                                        capteurs

  Capteur           1,N               Mesure eau        Un capteur
                                                        transmet
                                                        plusieurs mesures

  Espèce            1,N               Seuil qualité     Une espèce
                                                        possède des
                                                        configurations de
                                                        seuils par
                                                        exploitation

  Mesure eau        1,N               Alerte            Une mesure peut
                                                        déclencher
                                                        plusieurs alertes

  Intrant           1,N               Mouvement stock   Un intrant
                                                        possède un
                                                        historique de
                                                        mouvements

  Utilisateur       1,N               Activité          Un utilisateur
                                                        enregistre
                                                        plusieurs
                                                        activités

  Utilisateur       1,N               Récolte           Un utilisateur
                                                        enregistre
                                                        plusieurs
                                                        récoltes
  -----------------------------------------------------------------------

Les relations optionnelles doivent être précisées dans les migrations
avec des clés étrangères nullables uniquement lorsque le métier le
justifie.

## 6. Contraintes métier essentielles

### 6.1 Isolation multi-exploitations

-   Toute donnée appartenant à une exploitation doit être filtrée et
    autorisée côté serveur.
-   Les identifiants reçus du navigateur ne suffisent jamais à prouver
    l'appartenance d'une donnée.
-   Les relations doivent être vérifiées : un bassin, une campagne, un
    lot, un intrant ou un capteur utilisé dans une opération doit
    appartenir à la même exploitation que l'utilisateur connecté.
-   Les espèces sont globales et constituent l'exception au
    cloisonnement par exploitation.
-   L'administrateur global dispose d'autorisations spécifiques et
    contrôlées.

### 6.2 Cohérence des quantités de poissons

La quantité courante d'un lot suit la logique :

`quantite_actuelle = quantite_initiale - total_mortalites - total_recoltes`

Toute correction manuelle doit être tracée dans une activité de type
ajustement ou dans une opération d'inventaire documentée. La valeur ne
doit jamais devenir négative.

### 6.3 Cohérence des stocks

Le stock courant est modifié à chaque mouvement : - Entrée : augmente le
stock. - Sortie : diminue le stock. - Ajustement : corrige le stock
selon une justification.

Les mises à jour du stock et l'enregistrement du mouvement doivent être
réalisés dans la même transaction SQL.

### 6.4 Qualité de l'eau et alertes

-   Comparer les mesures aux seuils configurés pour l'espèce de la
    campagne du bassin et l'exploitation concernée.
-   Si aucun seuil personnalisé n'existe, utiliser les valeurs de
    référence de l'espèce selon une règle explicitement définie.
-   Ne pas déclencher d'alerte sur une valeur absente ou invalide.
-   Détecter les capteurs hors ligne à partir de la date de dernière
    communication et d'un délai configurable.

### 6.5 Unités et précision

Conserver des unités cohérentes : - Poids des poissons : grammes pour le
poids moyen. - Biomasse et récoltes : kilogrammes. - Volume des bassins
: mètres cubes. - Température : degrés Celsius. - Oxygène dissous :
mg/L. - pH : sans unité. - Transparence : centimètres. - Stocks : unité
propre à chaque intrant.

## 7. Index et contraintes d'unicité recommandés

-   `utilisateurs.email` : UNIQUE.
-   `bassins(exploitation_id, nom)` : UNIQUE.
-   `capteurs.identifiant` : UNIQUE.
-   `seuils_qualite(exploitation_id, espece_id)` : UNIQUE.
-   `intrants(exploitation_id, nom, categorie)` : UNIQUE selon la règle
    retenue.
-   `mesures_eau(capteur_id, date_mesure)` : INDEX.
-   `activites(lot_poisson_id, date_activite)` : INDEX.
-   `recoltes(lot_poisson_id, date_recolte)` : INDEX.
-   `alertes(exploitation_id, statut, date_detection)` : INDEX.
-   Toutes les clés étrangères : INDEX si le moteur ne les crée pas
    automatiquement.

## 8. Points à préciser avant les migrations

Les décisions suivantes ne changent pas la structure générale, mais
doivent être confirmées avant de générer les migrations :

1.  **Un lot par campagne ou plusieurs lots ?** Le présent modèle
    retient un seul lot par campagne (`campagne_id` unique dans
    `lots_poissons`). Si plusieurs lots sont nécessaires dans une même
    campagne, retirer cette unicité.
2.  **Plusieurs paramètres par capteur ?** Le modèle autorise un capteur
    multi-paramètres en laissant plusieurs valeurs possibles dans une
    mesure. Pour des capteurs strictement mono-paramètre, rendre la
    validation dépendante de `type_capteur`.
3.  **Gestion des rôles :** le champ `role` est volontairement simple
    pour une première version. Une solution de permissions plus
    détaillée peut être ajoutée si le cahier des charges l'exige, en
    tenant compte de la limite de tables métier.
4.  **Suivi de croissance :** les mesures sont enregistrées dans
    `activites`. Les champs numériques doivent être validés selon
    `type_activite`.
5.  **Seuils :** confirmer si les seuils personnalisés sont suffisants
    ou si une gestion de seuils différents selon le stade de croissance
    est nécessaire.

## 9. Conclusion

Le modèle implémenté comprend **16 tables métier**, dont `fournisseurs` ajouté pour tracer les approvisionnements. Il couvre les exploitations, la production piscicole, les stocks, les activités, les capteurs, la qualité de l'eau, les alertes, les récoltes et les finances.

Les migrations Laravel sont la référence pour l'état exact du schéma. Ce document conserve certaines décisions initiales; avant une remise académique, vérifier ses cardinalités et exemples contre les migrations actuelles, en particulier les champs de profil d'exploitation, `fournisseur_id` sur les mouvements et les tables techniques.
