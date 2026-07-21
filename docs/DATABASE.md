# Base de donnees

## SGBD cible

- MySQL/MariaDB
- Jeu de caracteres: utf8mb4

## Tables

### roles

- `id` PK
- `nom` unique (`admin`, `gestionnaire`, `employe`)
- `created_at`

### utilisateurs

- `id` PK
- `role_id` FK -> `roles.id`
- `nom`
- `email` unique
- `mot_de_passe_hash`
- `actif`
- `created_at`, `updated_at`

### categories

- `id` PK
- `nom` unique
- `description`
- `created_at`, `updated_at`

### fournisseurs

- `id` PK
- `nom`, `contact`, `telephone`, `email`, `adresse`
- `created_at`, `updated_at`

### produits

- `id` PK
- `categorie_id` FK nullable -> `categories.id`
- `fournisseur_id` FK nullable -> `fournisseurs.id`
- `nom`, `sku` unique
- `description`
- `prix_achat`, `prix_vente`
- `unite`, `image_path`
- `quantite_stock`, `seuil_alerte`
- `actif`
- `created_at`, `updated_at`

### mouvements_stock

- `id` PK
- `produit_id` FK -> `produits.id`
- `utilisateur_id` FK -> `utilisateurs.id`
- `type_mouvement` (`entree`, `sortie`, `ajustement`)
- `quantite`, `prix_unitaire`
- `reference_doc`, `commentaire`
- `date_mouvement`, `created_at`

### stock_snapshots

- `id` PK
- `date_snapshot` unique
- `valeur_totale`
- `created_at`

## Relations

- roles 1-N utilisateurs
- categories 1-N produits
- fournisseurs 1-N produits
- produits 1-N mouvements_stock
- utilisateurs 1-N mouvements_stock

## Regles metier

- Stock bas quand `quantite_stock <= seuil_alerte`
- Mouvements modifies dans transaction SQL pour integrite
- Sortie refusee si stock insuffisant
