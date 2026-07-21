# Architecture technique

## Style general

- Backend en PHP natif 8+, sans framework
- Architecture procedurale/fonctionnelle, sans pattern MVC
- Une page PHP par fonctionnalite metier
- Fichiers partages dans `includes/`

## Structure des dossiers

- `includes/`: configuration, DB, helpers, layout
- Racine projet: pages metier (`produits.php`, `mouvements.php`, etc.)
- `assets/`: CSS, JS, images produits
- `database/`: schema SQL, seed et migration initiale
- `storage/`: exports et logs
- `docs/`: documentation projet

## Flux de donnees

1. Requete HTTP vers page metier
2. Inclusion `includes/auth.php` si page protegee
3. Traitement formulaire POST (validation serveur + CSRF)
4. Requetes PDO preparees vers MySQL/MariaDB
5. Rendu HTML avec echappement `e()`

## Securite

- Sessions + regeneration d'ID a la connexion
- Protection CSRF sur formulaires POST
- Echappement sorties HTML
- Validation serveur centralisee et locale page par page
- Controle d'acces par role

## Choix techniques

- Pas de framework: simplicite de deploiement XAMPP
- PDO prepare: securite SQL
- CSS/JS natif: zero dependance front
