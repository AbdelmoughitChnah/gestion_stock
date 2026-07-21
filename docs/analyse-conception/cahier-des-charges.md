# Cahier des charges - Application Gestion Stock

## 1. Contexte et objectifs

Le projet Gestion Stock est une application web interne developpee en PHP natif pour centraliser la gestion de stock d'une structure (PME/commerce/entrepot leger).

Objectifs principaux:
- Suivre les produits, leurs categories et fournisseurs.
- Enregistrer les mouvements de stock (entree, sortie, ajustement) avec tracabilite utilisateur.
- Surveiller les alertes de stock bas via seuil d'alerte.
- Fournir un dashboard de pilotage et des rapports exploitables.
- Exporter les donnees metier en CSV.

## 2. Presentation generale de l'application

Application web monolithique (pages PHP par module) avec authentification, controle d'acces par role, et stockage des donnees dans MySQL/MariaDB.

Modules implementes:
- Authentification: login/logout, session, expiration.
- Dashboard: KPI, alertes de stock bas, derniers mouvements.
- Utilisateurs: creation et activation/desactivation (admin uniquement).
- Categories: CRUD.
- Fournisseurs: CRUD.
- Produits: CRUD, upload image, filtres.
- Mouvements de stock: enregistrement transactionnel + historique filtre.
- Stock: vue globale et alertes.
- Rapports: agregats par periode, top produits, snapshots valeur stock.
- Export: CSV produits et CSV mouvements.

## 3. Public cible et utilisateurs

### 3.1 Administrateur
- Acces complet a tous les modules.
- Gestion des comptes utilisateurs (creation, activation/desactivation).
- Pilotage global du stock et consultation des rapports/exports.

### 3.2 Gestionnaire
- Gestion operationnelle du referentiel (categories, fournisseurs, produits).
- Saisie des mouvements de stock.
- Consultation dashboard, stock, rapports, exports.
- Pas d'acces fonctionnel a la gestion des utilisateurs (bloque cote serveur).

### 3.3 Employe
- Saisie des mouvements de stock.
- Consultation des donnees (dashboard, produits, stock, rapports, exports selon navigation existante).
- Pas de droits d'edition sur categories/fournisseurs/produits (bloque cote serveur).

## 4. Besoins fonctionnels

### 4.1 Authentification et session
- Connexion par email/mot de passe.
- Verification du hash mot de passe.
- Regeneration de session a la connexion.
- Expiration de session selon duree configurable (`SESSION_LIFETIME`).
- Deconnexion utilisateur.
- Protection CSRF sur actions POST.

### 4.2 Gestion des utilisateurs
- Ajouter un utilisateur (nom, email, mot de passe, role).
- Valider email et longueur minimale mot de passe.
- Activer/desactiver un utilisateur existant.
- Lister les utilisateurs avec role et statut.
- Restriction: module reserve au role admin.

### 4.3 Gestion des categories
- Ajouter, modifier, supprimer une categorie.
- Lister les categories.
- Restriction edition: admin/gestionnaire.

### 4.4 Gestion des fournisseurs
- Ajouter, modifier, supprimer un fournisseur.
- Validation email fournisseur si renseigne.
- Lister les fournisseurs.
- Restriction edition: admin/gestionnaire.

### 4.5 Gestion des produits
- Ajouter, modifier, supprimer un produit.
- Champs geres: categorie, fournisseur, nom, SKU unique, description, prix achat, prix vente, unite, image, stock, seuil alerte, actif.
- Upload image (JPG/PNG/WEBP).
- Filtrer la liste (nom, SKU, categorie, fournisseur, statut stock).
- Restriction edition: admin/gestionnaire.

### 4.6 Mouvements de stock
- Enregistrer un mouvement: entree, sortie, ajustement.
- Validation quantite > 0.
- Validation stock suffisant pour sortie.
- Mise a jour du stock produit dans une transaction SQL.
- Journaliser auteur, reference document, commentaire, date.
- Filtrer l'historique (date debut, date fin, type).

### 4.7 Alertes et vue stock
- Identifier les produits en alerte via `quantite_stock <= seuil_alerte`.
- Afficher une vue stock complete avec etat par produit.
- Afficher valeur de stock par produit (`quantite_stock * prix_achat`).

### 4.8 Dashboard
- KPI: nombre de produits actifs, valeur totale stock, nombre d'alertes.
- Tableau produits en alerte.
- Tableau derniers mouvements.

### 4.9 Rapports
- Rapport mouvements par type sur une periode.
- Top produits les plus mouvementes.
- Calcul de valeur actuelle du stock.
- Snapshot journalier de valeur stock (insert/update sur date du jour).

### 4.10 Export
- Export CSV des produits.
- Export CSV des mouvements (avec filtre de dates).

## 5. Besoins non fonctionnels

### 5.1 Securite
- PDO avec requetes preparees (protection SQL injection).
- Protection CSRF sur POST.
- Echappement HTML des sorties.
- Controle d'acces par role cote serveur.
- Cookie session HttpOnly + SameSite=Lax, secure conditionnel HTTPS.

### 5.2 Performance
- Index SQL sur colonnes de recherche/tri critiques (`produits.nom`, `produits.sku`, `mouvements_stock.date_mouvement`, `mouvements_stock.type_mouvement`).
- Limitation de certaines listes volumineuses (ex: 250 mouvements max dans la page mouvements).

### 5.3 Ergonomie
- Interface web simple orientee tableaux/formulaires.
- Messages flash de succes/erreur.
- Filtres metier sur modules produits et mouvements.

### 5.4 Compatibilite
- Cible navigateurs web modernes (Chrome, Edge, Firefox).
- Fonctionnement en environnement local XAMPP/Apache + PHP 8+.

### 5.5 Responsive
- Feuille CSS avec media query (< 980px): adaptation topbar, KPI et formulaires.
- Tables scrollables horizontalement sur petits ecrans.

## 6. Contraintes techniques

- Backend: PHP natif (sans framework).
- Architecture: procedurale/fonctionnelle, sans MVC.
- Base de donnees: MySQL/MariaDB, charset utf8mb4.
- Frontend: HTML/CSS/JS natifs (pas de framework JS).
- Deploiement cible: environnement type XAMPP.

## 7. Livrables attendus

- Code source de l'application de gestion stock.
- Scripts SQL: schema, seed, migration initiale.
- Interface web fonctionnelle sur modules metier.
- Documentation technique initiale (`README`, `ARCHITECTURE`, `DATABASE`, `API`, etc.).
- Documentation d'analyse et conception (le present dossier).

## 8. Planning indicatif (grandes etapes)

1. Cadrage et definition des besoins metier.
2. Conception de la base de donnees et du schema SQL.
3. Mise en place socle technique (config, connexion DB, securite session/CSRF).
4. Implementation des modules CRUD (categories, fournisseurs, produits).
5. Implementation des mouvements de stock transactionnels.
6. Implementation dashboard, stock, rapports, exports.
7. Redaction documentation projet et documentation analyse/conception.
8. Recette fonctionnelle et durcissement final.
