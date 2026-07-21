# Gestion Stock - Application PHP Native

Application web de gestion de stock/inventaire developpee en PHP 8+ sans framework, avec MySQL/MariaDB et frontend HTML/CSS/JS natif.

## Fonctionnalites couvertes

- Authentification (connexion/deconnexion) et gestion de session
- Gestion des utilisateurs et roles (admin, gestionnaire, employe)
- CRUD categories, fournisseurs, produits
- Recherche et filtres produits
- Mouvements de stock (entree, sortie, ajustement) avec historique
- Alertes stock bas
- Dashboard de suivi
- Exports CSV (produits, mouvements)
- Rapports simples (periode, top produits, valeur stock)

## Prerequis

- XAMPP (Apache + MySQL/MariaDB)
- PHP 8+
- Extension PHP PDO MySQL activee

## Installation

1. Placer le projet dans `c:/xampp/htdocs/gestion_stock`
2. Le fichier `.env` est deja fourni pour un usage local XAMPP
3. Adapter les variables dans `.env` si necessaire (host, user, pass, db)
4. Creer la base et les tables:
   - Executer `database/schema.sql`
   - Executer `database/seed.sql`
5. Demarrer Apache et MySQL via XAMPP
6. Ouvrir `http://localhost/gestion_stock`

## Compte par defaut (seed)

- Email: `admin@stock.local`
- Mot de passe: `Admin123!`

## Notes securite

- Requetes SQL via PDO + prepared statements
- Protection CSRF sur tous les formulaires POST
- Echappement HTML via helper `e()`
- Validation serveur sur toutes les pages

## Exports

- Produits: `export.php?type=produits`
- Mouvements: `export.php?type=mouvements&start_date=YYYY-MM-DD&end_date=YYYY-MM-DD`

## Arborescence

Voir `docs/ARCHITECTURE.md` pour le detail complet.
