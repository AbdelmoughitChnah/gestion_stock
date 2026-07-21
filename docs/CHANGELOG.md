# Changelog

Toutes les modifications notables de ce projet sont documentees ici.

Le format suit l'esprit de Keep a Changelog.

## [0.1.0] - 2026-07-20

### Added

- Initialisation complete du projet PHP natif de gestion de stock
- Configuration via `.env.example`, connexion PDO, helpers communs
- Authentification login/logout avec roles
- Dashboard avec KPI, alertes stock bas et derniers mouvements
- CRUD utilisateurs, categories, fournisseurs, produits
- Module mouvements de stock (entree/sortie/ajustement) avec transaction SQL
- Module stock et alertes
- Export CSV produits et mouvements
- Rapports simples (mouvements par periode, top produits, snapshots valeur)
- Documentation initiale: README, status, todo, changelog, architecture, api, database
- Documentation d'analyse et conception ajoutee dans `docs/analyse-conception/`:
	- `cahier-des-charges.md`
	- `conception-uml.md`
	- `conception-base-de-donnees.md`

### Changed

- Ajout d'un fichier `.env` local pret a l'emploi pour l'environnement XAMPP
- Validation syntaxique complete des fichiers PHP via binaire XAMPP
- Correctif securite session: configuration cookie appliquee avant `session_start`
