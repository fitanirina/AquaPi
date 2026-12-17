# Diagramme relationnel AquaPi

Diagramme conceptuel des **16 tables métier** du projet après ajout justifié des fournisseurs. Les tables Laravel techniques (sessions, cache, notifications, tâches, migrations) ne sont pas incluses. Les clés techniques sont omises dans le dessin pour rester lisible; les migrations restent la référence pour les types, index et noms exacts.

```mermaid
erDiagram
    EXPLOITATIONS ||--o{ USERS : rattache
    EXPLOITATIONS ||--o{ BASSINS : possede
    EXPLOITATIONS ||--o{ INTRANTS : gere
    EXPLOITATIONS ||--o{ FOURNISSEURS : reference
    EXPLOITATIONS ||--o{ ACTIVITES : trace
    EXPLOITATIONS ||--o{ SEUILS_QUALITE : configure
    EXPLOITATIONS ||--o{ ALERTES : recoit
    EXPLOITATIONS ||--o{ OPERATIONS_FINANCIERES : comptabilise

    BASSINS ||--o{ CAMPAGNES : accueille
    BASSINS ||--o{ CAPTEURS : equipe
    BASSINS ||--o{ ACTIVITES : concerne
    BASSINS ||--o{ ALERTES : localise
    ESPECES ||--o{ CAMPAGNES : eleve
    ESPECES ||--o{ SEUILS_QUALITE : reference
    CAMPAGNES ||--o| LOTS_POISSONS : produit
    CAMPAGNES ||--o{ ACTIVITES : organise
    CAMPAGNES ||--o{ MOUVEMENTS_STOCK : impute
    CAMPAGNES ||--o{ OPERATIONS_FINANCIERES : impute
    LOTS_POISSONS ||--o{ ACTIVITES : suivi
    LOTS_POISSONS ||--o{ RECOLTES : recolte
    INTRANTS ||--o{ MOUVEMENTS_STOCK : mouvemente
    FOURNISSEURS o|--o{ MOUVEMENTS_STOCK : approvisionne
    USERS ||--o{ ACTIVITES : saisit
    USERS ||--o{ MOUVEMENTS_STOCK : saisit
    USERS ||--o{ RECOLTES : saisit
    USERS ||--o{ OPERATIONS_FINANCIERES : saisit
    USERS o|--o{ ALERTES : traite
    CAPTEURS ||--o{ MESURES_EAU : transmet
    MESURES_EAU ||--o{ ALERTES : declenche

    EXPLOITATIONS {
        bigint id PK
        string nom
        string type_exploitation
        string adresse
        decimal superficie_ha
        decimal capacite_m3
        string devise
        string statut
    }
    USERS {
        bigint id PK
        bigint exploitation_id FK "nullable pour admin plateforme"
        string email UK
        string role
        string status
    }
    BASSINS {
        bigint id PK
        bigint exploitation_id FK
        string nom
        decimal volume_m3
        integer capacite_max
        string statut
    }
    ESPECES {
        bigint id PK
        string nom UK
        decimal temperature_min
        decimal temperature_max
        decimal ph_min
        decimal ph_max
        decimal oxygene_min
    }
    CAMPAGNES {
        bigint id PK
        bigint bassin_id FK
        bigint espece_id FK
        string statut
        date date_debut
    }
    LOTS_POISSONS {
        bigint id PK
        bigint campagne_id FK
        integer quantite_initiale
        integer quantite_actuelle
        decimal poids_moyen_actuel_g
    }
    INTRANTS {
        bigint id PK
        bigint exploitation_id FK
        string nom
        decimal quantite_stock
        decimal stock_minimum
    }
    FOURNISSEURS {
        bigint id PK
        bigint exploitation_id FK
        string nom
        string contact
        string telephone
        string email
        boolean actif
    }
    MOUVEMENTS_STOCK {
        bigint id PK
        bigint intrant_id FK
        bigint utilisateur_id FK
        bigint campagne_id FK
        bigint fournisseur_id FK
        string type_mouvement
        decimal quantite
    }
    ACTIVITES {
        bigint id PK
        bigint exploitation_id FK
        bigint bassin_id FK
        bigint campagne_id FK
        bigint lot_poisson_id FK
        bigint utilisateur_id FK
        string type_activite
        integer nombre_morts
    }
    CAPTEURS {
        bigint id PK
        bigint bassin_id FK
        string identifiant UK
        string type_capteur
        datetime date_derniere_communication
    }
    MESURES_EAU {
        bigint id PK
        bigint capteur_id FK
        datetime date_mesure
        decimal temperature
        decimal ph
        decimal oxygene_dissous
        decimal transparence_cm
    }
    SEUILS_QUALITE {
        bigint id PK
        bigint exploitation_id FK
        bigint espece_id FK
        decimal temperature_min
        decimal temperature_max
        decimal ph_min
        decimal ph_max
        decimal oxygene_min
    }
    ALERTES {
        bigint id PK
        bigint exploitation_id FK
        bigint bassin_id FK
        bigint mesure_eau_id FK
        bigint traitee_par_id FK
        string type_alerte
        string statut
        datetime date_detection
    }
    RECOLTES {
        bigint id PK
        bigint lot_poisson_id FK
        bigint utilisateur_id FK
        integer nombre_poissons
        decimal poids_total_kg
        decimal prix_total
    }
    OPERATIONS_FINANCIERES {
        bigint id PK
        bigint exploitation_id FK
        bigint campagne_id FK
        bigint utilisateur_id FK
        string type_operation
        decimal montant
    }
```

## Règles de cardinalité et d'isolation

- Une exploitation possède plusieurs unités, utilisateurs et ressources opérationnelles. L'utilisateur global de plateforme est le seul compte autorisé à avoir `exploitation_id` nul.
- Les espèces forment un catalogue partagé. La personnalisation des seuils est portée par le couple unique exploitation–espèce.
- Une campagne appartient à un bassin et à une espèce; un lot maximum est attaché à une campagne. Les campagnes successives d'un bassin sont conservées.
- Mortalités et pesées sont des activités typées, et non une table de suivi supplémentaire.
- Une récolte est rattachée au lot; chaque capteur transmet un historique de mesures. Une alerte peut provenir d'une mesure ou d'une surveillance de capteur.
- Les relations vers une exploitation doivent être vérifiées côté serveur; un identifiant fourni par le navigateur ne constitue jamais une preuve d'appartenance.

Pour générer une image dans Mermaid Live Editor, copier le bloc Mermaid ci-dessus. Le diagramme est aussi exploitable par les extensions Mermaid de VS Code et GitHub.
