# Conception UML - Gestion Stock

Ce document decrit la conception UML du projet tel qu'il est implemente dans le code PHP existant.

## 1. Diagramme de cas d'utilisation

Ce diagramme montre les actions principales par acteur metier:
- Admin: acces complet, y compris gestion utilisateurs.
- Gestionnaire: gestion referentiel + operations stock, sans gestion utilisateurs.
- Employe: operations de mouvement et consultation.

```mermaid
flowchart LR
    A[Admin]
    G[Gestionnaire]
    E[Employe]

    UC1((Se connecter))
    UC2((Consulter dashboard))
    UC3((Gerer utilisateurs))
    UC4((Gerer categories))
    UC5((Gerer fournisseurs))
    UC6((Gerer produits))
    UC7((Enregistrer mouvement stock))
    UC8((Consulter etat stock et alertes))
    UC9((Consulter rapports))
    UC10((Exporter CSV))

    A --> UC1
    A --> UC2
    A --> UC3
    A --> UC4
    A --> UC5
    A --> UC6
    A --> UC7
    A --> UC8
    A --> UC9
    A --> UC10

    G --> UC1
    G --> UC2
    G --> UC4
    G --> UC5
    G --> UC6
    G --> UC7
    G --> UC8
    G --> UC9
    G --> UC10

    E --> UC1
    E --> UC2
    E --> UC7
    E --> UC8
    E --> UC9
    E --> UC10
```

## 2. Diagramme de classes

Le diagramme ci-dessous represente les entites metier persistantes et leurs relations, en coherence avec le schema SQL (`roles`, `utilisateurs`, `categories`, `fournisseurs`, `produits`, `mouvements_stock`, `stock_snapshots`).

```mermaid
classDiagram
    class Role {
      +int id
      +string nom
      +datetime created_at
    }

    class Utilisateur {
      +int id
      +int role_id
      +string nom
      +string email
      +string mot_de_passe_hash
      +bool actif
      +datetime created_at
      +datetime updated_at
      +seConnecter(email, motDePasse)
      +estActif() bool
    }

    class Categorie {
      +int id
      +string nom
      +text description
      +datetime created_at
      +datetime updated_at
    }

    class Fournisseur {
      +int id
      +string nom
      +string contact
      +string telephone
      +string email
      +text adresse
      +datetime created_at
      +datetime updated_at
    }

    class Produit {
      +int id
      +int categorie_id
      +int fournisseur_id
      +string nom
      +string sku
      +text description
      +decimal prix_achat
      +decimal prix_vente
      +string unite
      +string image_path
      +decimal quantite_stock
      +decimal seuil_alerte
      +bool actif
      +datetime created_at
      +datetime updated_at
      +estEnAlerte() bool
      +calculerValeurStock() decimal
    }

    class MouvementStock {
      +int id
      +int produit_id
      +int utilisateur_id
      +enum type_mouvement
      +decimal quantite
      +decimal prix_unitaire
      +string reference_doc
      +text commentaire
      +datetime date_mouvement
      +datetime created_at
      +appliquerSurStock(produit)
    }

    class StockSnapshot {
      +int id
      +date date_snapshot
      +decimal valeur_totale
      +datetime created_at
    }

    Role "1" --> "0..*" Utilisateur : possede
    Categorie "1" --> "0..*" Produit : classe
    Fournisseur "1" --> "0..*" Produit : fournit
    Produit "1" --> "0..*" MouvementStock : concerne
    Utilisateur "1" --> "0..*" MouvementStock : enregistre
```

## 3. Diagrammes de sequence

### 3.1 Scenario: ajouter une entree de stock

Ce scenario couvre la page `mouvements.php` pour un type `entree`.

```mermaid
sequenceDiagram
    actor U as Utilisateur connecte
    participant W as Page mouvements.php
    participant F as fonctions.php
    participant DB as MySQL

    U->>W: Soumet formulaire mouvement (produit, type=entree, quantite)
    W->>F: verify_csrf()
    F-->>W: token valide
    W->>DB: BEGIN
    W->>DB: SELECT produit FOR UPDATE
    DB-->>W: stock actuel
    W->>W: calcule nouveauStock = stockActuel + quantite
    W->>DB: UPDATE produits.quantite_stock
    W->>DB: INSERT mouvements_stock (..., utilisateur_id, type_mouvement)
    W->>DB: COMMIT
    W-->>U: Flash succes + redirection
```

### 3.2 Scenario: authentification utilisateur

Ce scenario couvre la page `login.php`.

```mermaid
sequenceDiagram
    actor V as Visiteur
    participant L as login.php
    participant F as fonctions.php
    participant DB as MySQL
    participant S as Session PHP

    V->>L: Envoie email + mot de passe
    L->>F: verify_csrf()
    F-->>L: token valide
    L->>DB: SELECT utilisateur + role par email
    DB-->>L: donnees utilisateur
    L->>L: password_verify() et actif=1 ?
    alt Identifiants valides
        L->>S: session_regenerate_id()
        L->>S: stocke user + last_activity
        L-->>V: Redirection dashboard.php
    else Echec
        L-->>V: Message "Identifiants invalides"
    end
```

## 4. Diagramme d'activite - gestion d'un mouvement de stock

Le diagramme suivant decrit le flux de traitement pour un mouvement (entree, sortie, ajustement), tel qu'implemente dans `mouvements.php`.

```mermaid
flowchart TD
    A[Debut: soumission formulaire] --> B{CSRF valide et donnees valides ?}
    B -- Non --> E[Retour erreur]
    B -- Oui --> C[Demarrer transaction SQL]
    C --> D[Charger produit FOR UPDATE]
    D --> F{Type mouvement}

    F -- entree --> G[nouveauStock = stockActuel + quantite]
    F -- sortie --> H{stockActuel >= quantite ?}
    H -- Non --> I[Erreur stock insuffisant + ROLLBACK]
    H -- Oui --> J[nouveauStock = stockActuel - quantite]
    F -- ajustement --> K[nouveauStock = quantite]

    G --> L[UPDATE produits.quantite_stock]
    J --> L
    K --> L

    L --> M[INSERT mouvements_stock]
    M --> N[COMMIT]
    N --> O[Flash succes + redirection]

    E --> P[Fin]
    I --> P
    O --> P
```
