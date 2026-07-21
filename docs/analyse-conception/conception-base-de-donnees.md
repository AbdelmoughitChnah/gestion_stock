# Conception de la base de donnees - Gestion Stock

Ce document formalise la conception des donnees reelle du projet, d'apres `database/schema.sql` et les traitements applicatifs PHP.

## 1. MCD (Modele Conceptuel de Donnees) - description textuelle

### 1.1 Entites
- Role: profils d'acces (`admin`, `gestionnaire`, `employe`).
- Utilisateur: compte applicatif associe a un role.
- Categorie: classification des produits.
- Fournisseur: source d'approvisionnement produit.
- Produit: article de stock avec prix, quantite, seuil d'alerte.
- MouvementStock: trace de variation de stock (entree/sortie/ajustement).
- StockSnapshot: historique journalier de valeur globale de stock.

### 1.2 Associations et cardinalites
- Un Role possede 0..N Utilisateurs; un Utilisateur appartient a 1 Role.
- Une Categorie classe 0..N Produits; un Produit appartient a 0..1 Categorie.
- Un Fournisseur fournit 0..N Produits; un Produit appartient a 0..1 Fournisseur.
- Un Produit est concerne par 0..N MouvementsStock; un MouvementStock concerne 1 Produit.
- Un Utilisateur enregistre 0..N MouvementsStock; un MouvementStock est enregistre par 1 Utilisateur.
- Un StockSnapshot correspond a 1 date unique; une date possede au plus 1 snapshot.

## 2. MLD (Modele Logique de Donnees)

Tables et cles:
- roles
  - PK: id
  - UK: nom
- utilisateurs
  - PK: id
  - FK: role_id -> roles.id
  - UK: email
- categories
  - PK: id
  - UK: nom
- fournisseurs
  - PK: id
- produits
  - PK: id
  - FK: categorie_id -> categories.id (nullable, ON DELETE SET NULL)
  - FK: fournisseur_id -> fournisseurs.id (nullable, ON DELETE SET NULL)
  - UK: sku
  - INDEX: idx_produits_nom, idx_produits_sku
- mouvements_stock
  - PK: id
  - FK: produit_id -> produits.id
  - FK: utilisateur_id -> utilisateurs.id
  - INDEX: idx_mouvements_date, idx_mouvements_type
- stock_snapshots
  - PK: id
  - UK: date_snapshot

## 3. Diagramme entite-relation (Mermaid)

```mermaid
erDiagram
    roles ||--o{ utilisateurs : "role_id"
    categories ||--o{ produits : "categorie_id"
    fournisseurs ||--o{ produits : "fournisseur_id"
    produits ||--o{ mouvements_stock : "produit_id"
    utilisateurs ||--o{ mouvements_stock : "utilisateur_id"

    roles {
        INT id PK
        VARCHAR nom UK
        TIMESTAMP created_at
    }

    utilisateurs {
        INT id PK
        INT role_id FK
        VARCHAR nom
        VARCHAR email UK
        VARCHAR mot_de_passe_hash
        TINYINT actif
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    categories {
        INT id PK
        VARCHAR nom UK
        TEXT description
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    fournisseurs {
        INT id PK
        VARCHAR nom
        VARCHAR contact
        VARCHAR telephone
        VARCHAR email
        TEXT adresse
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    produits {
        INT id PK
        INT categorie_id FK
        INT fournisseur_id FK
        VARCHAR nom
        VARCHAR sku UK
        TEXT description
        DECIMAL prix_achat
        DECIMAL prix_vente
        VARCHAR unite
        VARCHAR image_path
        DECIMAL quantite_stock
        DECIMAL seuil_alerte
        TINYINT actif
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    mouvements_stock {
        INT id PK
        INT produit_id FK
        INT utilisateur_id FK
        ENUM type_mouvement
        DECIMAL quantite
        DECIMAL prix_unitaire
        VARCHAR reference_doc
        TEXT commentaire
        DATETIME date_mouvement
        TIMESTAMP created_at
    }

    stock_snapshots {
        INT id PK
        DATE date_snapshot UK
        DECIMAL valeur_totale
        TIMESTAMP created_at
    }
```

## 4. Detail des tables (colonnes, types, contraintes)

### 4.1 roles
- id: INT UNSIGNED, PK, AUTO_INCREMENT, NOT NULL
- nom: VARCHAR(50), NOT NULL, UNIQUE
- created_at: TIMESTAMP, DEFAULT CURRENT_TIMESTAMP

### 4.2 utilisateurs
- id: INT UNSIGNED, PK, AUTO_INCREMENT, NOT NULL
- role_id: INT UNSIGNED, NOT NULL, FK -> roles(id)
- nom: VARCHAR(150), NOT NULL
- email: VARCHAR(190), NOT NULL, UNIQUE
- mot_de_passe_hash: VARCHAR(255), NOT NULL
- actif: TINYINT(1), NOT NULL, DEFAULT 1
- created_at: TIMESTAMP, DEFAULT CURRENT_TIMESTAMP
- updated_at: TIMESTAMP, DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

### 4.3 categories
- id: INT UNSIGNED, PK, AUTO_INCREMENT, NOT NULL
- nom: VARCHAR(120), NOT NULL, UNIQUE
- description: TEXT, NULL
- created_at: TIMESTAMP, DEFAULT CURRENT_TIMESTAMP
- updated_at: TIMESTAMP, DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

### 4.4 fournisseurs
- id: INT UNSIGNED, PK, AUTO_INCREMENT, NOT NULL
- nom: VARCHAR(150), NOT NULL
- contact: VARCHAR(150), NULL
- telephone: VARCHAR(50), NULL
- email: VARCHAR(190), NULL
- adresse: TEXT, NULL
- created_at: TIMESTAMP, DEFAULT CURRENT_TIMESTAMP
- updated_at: TIMESTAMP, DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

### 4.5 produits
- id: INT UNSIGNED, PK, AUTO_INCREMENT, NOT NULL
- categorie_id: INT UNSIGNED, NULL, FK -> categories(id), ON DELETE SET NULL
- fournisseur_id: INT UNSIGNED, NULL, FK -> fournisseurs(id), ON DELETE SET NULL
- nom: VARCHAR(180), NOT NULL
- sku: VARCHAR(120), NOT NULL, UNIQUE
- description: TEXT, NULL
- prix_achat: DECIMAL(12,2), NOT NULL, DEFAULT 0
- prix_vente: DECIMAL(12,2), NOT NULL, DEFAULT 0
- unite: VARCHAR(50), NOT NULL, DEFAULT 'piece'
- image_path: VARCHAR(255), NULL
- quantite_stock: DECIMAL(12,2), NOT NULL, DEFAULT 0
- seuil_alerte: DECIMAL(12,2), NOT NULL, DEFAULT 0
- actif: TINYINT(1), NOT NULL, DEFAULT 1
- created_at: TIMESTAMP, DEFAULT CURRENT_TIMESTAMP
- updated_at: TIMESTAMP, DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
- index: idx_produits_nom(nom), idx_produits_sku(sku)

### 4.6 mouvements_stock
- id: INT UNSIGNED, PK, AUTO_INCREMENT, NOT NULL
- produit_id: INT UNSIGNED, NOT NULL, FK -> produits(id)
- utilisateur_id: INT UNSIGNED, NOT NULL, FK -> utilisateurs(id)
- type_mouvement: ENUM('entree','sortie','ajustement'), NOT NULL
- quantite: DECIMAL(12,2), NOT NULL
- prix_unitaire: DECIMAL(12,2), NULL
- reference_doc: VARCHAR(120), NULL
- commentaire: TEXT, NULL
- date_mouvement: DATETIME, NOT NULL, DEFAULT CURRENT_TIMESTAMP
- created_at: TIMESTAMP, DEFAULT CURRENT_TIMESTAMP
- index: idx_mouvements_date(date_mouvement), idx_mouvements_type(type_mouvement)

### 4.7 stock_snapshots
- id: INT UNSIGNED, PK, AUTO_INCREMENT, NOT NULL
- date_snapshot: DATE, NOT NULL, UNIQUE
- valeur_totale: DECIMAL(14,2), NOT NULL
- created_at: TIMESTAMP, DEFAULT CURRENT_TIMESTAMP

## 5. Regles de gestion liees aux donnees

Regles effectivement appliquees:
- Un mouvement de stock est obligatoirement rattache a un produit (`produit_id` NOT NULL) et a un utilisateur (`utilisateur_id` NOT NULL).
- Les mouvements autorises sont limites a `entree`, `sortie`, `ajustement` (ENUM).
- Une sortie est refusee si le stock disponible est insuffisant (controle applicatif dans `mouvements.php`).
- La mise a jour du stock produit et l'insertion du mouvement se font dans une transaction SQL.
- L'alerte stock bas est definie par `quantite_stock <= seuil_alerte`.
- Le SKU produit est unique.
- Un seul snapshot de valeur stock est conserve par jour (`UNIQUE(date_snapshot)`).

## 6. Incoherences / ecarts constates

Points a signaler entre regles metier attendues et implementation actuelle:
- La regle "la quantite en stock ne peut pas etre negative" n'est pas garantie au niveau base de donnees (pas de contrainte CHECK sur `produits.quantite_stock`).
- Cette non-negativite est partiellement assuree cote applicatif pour les sorties standards, mais un `ajustement` peut fixer toute valeur > 0 (validation actuelle), et une modification directe SQL reste possible.
- Le champ `utilisateurs.role_id` n'impose pas de valeur par defaut et la creation utilisateur cote page suppose une selection valide envoyee par le formulaire (pas de verification explicite serveur que le role existe avant insertion).
