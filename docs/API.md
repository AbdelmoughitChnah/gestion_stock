# API / Endpoints internes

Application orientee pages PHP (pas d'API REST externe), avec endpoints HTTP internes.

## Auth

- `GET/POST /login.php`
  - POST params: `email`, `mot_de_passe`, `csrf_token`
- `GET /logout.php`

## Dashboard

- `GET /dashboard.php`

## Utilisateurs

- `GET/POST /utilisateurs.php`
  - create: `action=create`, `nom`, `email`, `mot_de_passe`, `role_id`, `csrf_token`
  - toggle actif: `action=toggle`, `id`, `csrf_token`

## Categories

- `GET/POST /categories.php`
  - create/update/delete via `action`

## Fournisseurs

- `GET/POST /fournisseurs.php`
  - create/update/delete via `action`

## Produits

- `GET /produits.php` (filtres: `q`, `sku`, `categorie_id`, `fournisseur_id`, `stock_status`)
- `POST /produits.php` (create/update/delete + upload image)

## Mouvements

- `GET /mouvements.php` (filtres: `start_date`, `end_date`, `type`)
- `POST /mouvements.php` (enregistrement mouvement)

## Stock

- `GET /stock.php`

## Rapports

- `GET /rapports.php` (filtres date)

## Export CSV

- `GET /export.php?type=produits`
- `GET /export.php?type=mouvements&start_date=YYYY-MM-DD&end_date=YYYY-MM-DD`
