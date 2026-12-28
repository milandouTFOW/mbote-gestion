# Mboté Gestion

**Application web de gestion commerciale, de suivi des stocks et des crédits clients** pour les petits commerces de quartier au Congo-Brazzaville.

Projet de fin de semestre — **Programmation Web 2 (PW2)**, Institut Bantu de Technologie (IBanT), Licence 2 – Développement Web, année académique **2026 – 2027**.

**Dépôt GitHub :** <https://github.com/milandouTFOW/mbote-gestion>

> Application **100 % fonctionnelle et autonome** : HTML5/CSS3/JS + PHP 8 (MVC maison, PDO) + MariaDB. Aucun framework, aucun Composer, aucun CDN : Bootstrap 5.3.3, les polices et les icônes sont servis localement.

---

## Sommaire

1. [Aperçu](#1-aperçu)
2. [Technologies](#2-technologies)
3. [Prérequis](#3-prérequis)
4. [Installation](#4-installation)
5. [Comptes de test](#5-comptes-de-test)
6. [Fonctionnalités (9 modules)](#6-fonctionnalités-9-modules)
7. [Règles de gestion (RG1 à RG11)](#7-règles-de-gestion-rg1-à-rg11)
8. [Sécurité et qualité](#8-sécurité-et-qualité)
9. [Bonus réalisés](#9-bonus-réalisés)
10. [Structure du projet](#10-structure-du-projet)
11. [Base de données et jeu de démonstration](#11-base-de-données-et-jeu-de-démonstration)
12. [Tests automatisés](#12-tests-automatisés)
13. [Documentation et livrables](#13-documentation-et-livrables)
14. [Crédits des images](#14-crédits-des-images)
15. [Dépannage](#15-dépannage)

---

## 1. Aperçu

Mboté Gestion remplace le cahier manuscrit d'une boutique de quartier (type « Chez Maman Nzaba » à Bacongo, Brazzaville) par une application web accessible depuis un ordinateur, une tablette ou un smartphone :

- **caisse tactile** multi-produits avec photos réelles, recherche par nom ou code-barres, paiement espèces / Mobile Money / crédit avec acompte ;
- **suivi du stock** en temps réel : entrées (approvisionnements), sorties (ventes), ajustements motivés, alertes de seuil, valeur du stock ;
- **crédits clients** : plafond, dette recalculée, remboursements partiels ou complets, reçus, Rappel WhatsApp / SMS ;
- **marges, dépenses et bénéfice net** : marge figée à la vente, bénéfice = marges − dépenses, tableau de bord, rapports avec graphiques et impression / PDF ;
- **3 rôles** : Administrateur, Gérant, Vendeur / Caissier, avec contrôle des droits côté serveur ;
- **traçabilité** : aucune vente, aucun approvisionnement, aucun remboursement n'est supprimé ; annulation motivée par l'Administrateur uniquement, journal des actions.

L'interface reprend le design system de la maquette validée : palette bleue, typographies **Sora** et **Plus Jakarta Sans** (fichiers `woff2` locaux), logo « mboté gestion », cartes à angles réduits, responsive PC / tablette / smartphone.

---

## 2. Technologies

| Couche | Technologies | Détail |
|---|---|---|
| Interface | HTML5, CSS3, JavaScript ES6 (vanilla) | Design system de la maquette (`app.css`, `app-ext.css`), Bootstrap 5.3.3 local (CSS + bundle JS), feuille `print.css` (ticket 80 mm et rapport A4) |
| Graphiques | SVG générés en PHP et en JavaScript | Aucune bibliothèque (courbe, barres, donut, jauges) |
| Icônes | Sprite SVG maison | 58 icônes (`app/Views/partials/icons.php`) |
| Back-end | PHP 8.5.13 (compatible PHP ≥ 8.1) | Architecture MVC maison sans framework ni Composer : `public/index.php` (contrôleur frontal), `app/Core`, `app/Models`, `app/Controllers`, `app/Views` |
| Base de données | MariaDB 10.11.19 (XAMPP) / MySQL 8 | 14 tables InnoDB, `utf8mb4_unicode_ci`, PDO + requêtes préparées + transactions |
| Outils | XAMPP, phpMyAdmin, Git | Aucun CDN, aucune dépendance externe |

**Choix technologiques** : la seule bibliothèque tierce est **Bootstrap 5.3.3** (explicitement autorisé par le sujet, copié dans `public/assets/vendor/bootstrap/`). Tout le reste a été écrit pour le projet.

---

## 3. Prérequis

- **XAMPP** (Apache + MySQL/MariaDB + PHP ≥ 8.1) ou équivalent (WAMP, Laragon) ;
- un navigateur récent (Chrome, Edge, Firefox, Safari) ;
- un écran d'ordinateur pour la caisse, l'application étant utilisable sur tablette et smartphone.

---

## 4. Installation

### 4.1. Déposer le projet

Le dossier `mbote-gestion` doit se trouver dans le répertoire web de XAMPP :

```
C:\xampp\htdocs\mbote-gestion\
```

### 4.2. Démarrer les services

Ouvrir **XAMPP Control Panel** puis **Start** sur **Apache** et **Start** sur **MySQL**.

### 4.3. Créer la base de données

La base s'appelle `mbote_gestion`. Deux méthodes équivalentes :

**A. Par phpMyAdmin** (http://localhost/phpmyadmin) :

1. onglet **Importer** → choisir `database/schema.sql` → **Importer** (crée la base et les 14 tables) ;
2. onglet **Importer** → choisir `database/seed.sql` → **Importer** (jeu de démonstration : 41 produits, 10 clients, 179 ventes…).

**B. En ligne de commande** (PowerShell) :

```powershell
cd C:\xampp\htdocs\mbote-gestion
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source database/schema.sql"
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source database/seed.sql"
```

> `schema.sql` crée la base `mbote_gestion` si elle n'existe pas. `seed.sql` vide puis recharge les données de démonstration (il peut être réimporté à volonté).

### 4.4. Configurer l'accès à la base

Le fichier `config/config.php` est fourni prêt pour une installation XAMPP par défaut (hôte `127.0.0.1`, utilisateur `root`, mot de passe vide, base `mbote_gestion`). Si votre configuration diffère, copiez `config/config.example.php` vers `config/config.php` et adaptez les identifiants.

Le paramétrage de la boutique (nom, adresse, téléphone, message du reçu, objectif mensuel) se fait dans l'application : **Paramètres boutique** (Administrateur), stocké dans `config/boutique.json`.

### 4.5. Droits d'écriture

Le dossier `public/uploads/produits/` (photos de produits téléversées) doit pouvoir être créé/écrit par Apache ; sur Windows avec XAMPP, aucun réglage n'est nécessaire. `config/boutique.json` doit être modifiable par Apache.

### 4.6. Ouvrir l'application

👉 **http://localhost/mbote-gestion/** (redirige vers `public/index.php`)

ou directement **http://localhost/mbote-gestion/public/**

> Ne pas ouvrir les fichiers par double-clic (`file://`) : PHP doit être exécuté par Apache.

**Alternative sans Apache** (MySQL démarré) :

```powershell
C:\xampp\php\php.exe -S localhost:8080 -t C:\xampp\htdocs\mbote-gestion\public
```

puis http://localhost:8080/index.php

### 4.7. Régénérer le jeu de démonstration à la date du jour

Le jeu de démonstration fourni couvre **35 jours glissants** autour de la date de génération. Pour avoir des ventes « d'aujourd'hui » à la date où vous présentez le projet :

```powershell
cd C:\xampp\htdocs\mbote-gestion
C:\xampp\php\php.exe database\seed.php
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source database\seed.sql"
```

`seed.php` régénère `database/seed.sql` (mêmes produits, clients, fournisseurs ; ventes, remboursements et dépenses recalculés avec des dates relatives à aujourd'hui ; hashes des mots de passe générés par `password_hash`).

---

## 5. Comptes de test

| Rôle | Identifiant | Mot de passe | Nom affiché | Accès principal |
|---|---|---|---|---|
| **Administrateur** | `admin` | `admin123` | Pavel Ndinga | Tout, + utilisateurs, paramètres boutique, journal des actions, annulations |
| **Gérant** | `gerant` | `gerant123` | Mireille Bakala | Produits, catégories, fournisseurs, appros, clients, ventes, remboursements, dépenses, stock, rapports |
| **Vendeur / Caissier** | `vendeur` | `vendeur123` | Prince Samba | Caisse (ventes comptant / crédit), remboursements, consultation stock, clients |

Les mots de passe sont stockés **hachés** (`password_hash`, bcrypt `$2y$12$`) dans `utilisateurs.mot_de_passe_hash` ; la vérification utilise `password_verify`. Les identifiants de démonstration sont pré-remplissables en un clic sur l'écran de connexion.

Après une connexion :
- l'**Administrateur** et le **Gérant** arrivent sur le **tableau de bord** ;
- le **Vendeur** arrive directement sur la **caisse** (il est redirigé vers la caisse s'il tente d'ouvrir une page interdite, avec un message « Accès refusé »).

---

## 6. Fonctionnalités (9 modules)

| Module | Fonctionnalités | Captures (manuel) |
|---|---|---|
| **1. Authentification & utilisateurs** | Connexion / déconnexion, création et modification des comptes, attribution d'un rôle, réinitialisation du mot de passe par l'Administrateur, activation / désactivation, contrôle des droits côté serveur, journal des connexions (réussies et échouées). | `01`, `28` |
| **2. Produits & catégories** | CRUD des catégories ; CRUD des produits (code, désignation, catégorie, unité, prix d'achat, prix de vente, seuil d'alerte, photo, actif) ; recherche par nom / code / code-barres, filtres catégorie / statut / alerte, tri, pagination ; marge affichée ; désactivation d'un produit (aucune suppression) ; stock initial tracé. | `14`, `15`, `16` |
| **3. Fournisseurs & approvisionnements** | CRUD des fournisseurs ; création d'un approvisionnement multi-lignes (produit, quantité, prix d'achat unitaire pré-rempli), calcul du total, validation → mise à jour du stock et du prix d'achat, mouvement d'entrée motivé, annulation par l'Administrateur (si stock suffisant). | `17`, `21`, `22` |
| **4. Stocks** | Historique de tous les mouvements (entrée, sortie, ajustement) avec motif, auteur et date ; filtres (produit, type, période, recherche) ; valeur totale du stock (au prix d'achat) et valeur potentielle ; alerte visuelle des produits au seuil ou en dessous (badge, cloche, compteur) ; ajustements motivés (inventaire, casse, perte) avec aperçu de l'écart. | `23` |
| **5. Ventes** | Caisse multi-produits (grille de 41 produits avec photos, catégories, recherche, scan code-barres), panier modifiable, calcul automatique ; modes **espèces**, **Mobile Money**, **crédit** (client obligatoire, acompte possible) ; refus serveur si quantité > stock ou plafond dépassé ; page de détail avec reçu imprimable (ticket 80 mm) ; historique filtrable (date, vendeur, client, mode, statut) et paginé ; export CSV ; annulation par l'Administrateur avec motif. | `05`–`13` |
| **6. Clients & crédits** | CRUD des clients (nom, téléphone, quartier, plafond de crédit) ; fiche client : situation, dette, plafond, crédit utilisé, historique des ventes à crédit, remboursements reçus, crédits en cours ; liste des débiteurs triée par montant dû ou ancienneté ; rappel de dette WhatsApp / SMS. | `18`, `19` |
| **7. Remboursements** | Remboursement partiel ou complet d'une vente à crédit (montant, mode espèces / Mobile Money) ; contrôle RG8 ; mise à jour automatique du reste et passage au statut **soldée** ; reçu de remboursement imprimable ; annulation par l'Administrateur (la vente redevient « en cours » si elle était soldée). | `20` |
| **8. Dépenses** | Enregistrement des dépenses (libellé, catégorie parmi 8, montant, date) ; filtres période / catégorie / recherche ; totaux, répartition par catégorie, panier moyen ; modification et suppression réservée à l'Administrateur (journalisée). | `24` |
| **9. Marges, rapports & tableau de bord** | Tableau de bord : CA du jour et du mois, nombre de ventes, crédits en cours, produits en alerte, courbe du CA sur 7 jours, modes de règlement, objectif mensuel, dernières ventes, produits à réapprovisionner ; rapports : période libre ou raccourcis (7 jours, 30 jours, mois en cours), CA, marge brute, dépenses, **bénéfice net**, graphique CA / marge, top 5 produits, répartition des règlements, clients les plus endettés, dépenses par catégorie ; **export PDF** (impression navigateur → « Enregistrer au format PDF ») et **rapport A4 imprimable**. | `02`, `25`, `26` |

**Pages transverses** : journal des actions (`27`, Administrateur), utilisateurs & rôles (`28`, Administrateur), paramètres boutique (`29`, Administrateur).

Pour chaque rôle, les actions interdites sont masquées dans l'interface **et** refusées côté serveur (`requireRole`), même en forgeant une requête POST.

---

## 7. Règles de gestion (RG1 à RG11)

| Règle | Mise en œuvre | Où dans le code |
|---|---|---|
| **RG1** — montants en FCFA entiers, sans décimale | Colonnes `INT UNSIGNED` (aucun `DECIMAL`/`FLOAT`), validations entières, helpers `num()` et `fcfa()` ; `0 colonne décimale` vérifié par les tests. | `database/schema.sql`, `app/Core/helpers.php`, modèles |
| **RG2** — prix de vente ≥ prix d'achat | Contrôle applicatif à la création / modification d'un produit et à l'approvisionnement (prix d'achat unitaire ≤ prix de vente) + contrainte SQL `CHECK chk_produits_prix`. | `Produit::create/update`, `Approvisionnement::creer`, `schema.sql` |
| **RG3** — vente refusée si quantité > stock | Vérification dans la transaction, stock verrouillé par `SELECT … FOR UPDATE` ; aucune vente ni mouvement créé en cas de refus. | `Vente::creer` |
| **RG4** — toute vente diminue le stock, tout appro l'augmente, tout ajustement est motivé | Chaque variation crée une ligne dans `mouvements_stock` avec motif obligatoire (≥ 3 caractères pour un ajustement) ; ajustement = nouvelle quantité constatée, écart signé ; suppression impossible (pas d'écran, FK `RESTRICT`). | `Vente::creer`, `Approvisionnement::creer`, `Stock::ajuster` |
| **RG5** — vente à crédit rattachée à un client identifié | Contrôle dans `Vente::creer` : mode `credit` sans client ou client inexistant → refus ; forcé à `NULL` pour les ventes comptant. MariaDB 10.11 n'acceptant pas de `CHECK` sur une colonne FK, le contrôle est applicatif (et testé). | `Vente::creer`, côté caisse `app.js` + serveur |
| **RG6** — plafond de crédit respecté | Dans la transaction : `dette actuelle + reste de la nouvelle vente ≤ plafond` (le reste tient compte de l'acompte) ; refus explicite avec chiffres. | `Vente::creer` |
| **RG7** — reste = total − acompte − Σ remboursements valides | Le reste n'est jamais stocké : il est recalculé (`Vente::find`, `Client::dette`, `Rapport`). Statut `soldee` automatiquement dès que le reste vaut 0. | `Vente`, `Remboursement::creer`, `Client`, `Rapport` |
| **RG8** — remboursement ≤ reste | Contrôle dans la transaction (vente à crédit non annulée, non soldée, montant > 0 et ≤ reste). | `Remboursement::creer` |
| **RG9** — marge ligne = (PV − PA figé à la vente) × quantité | `lignes_vente` stocke `prix_vente`, `prix_achat` et `marge_ligne` au moment de la vente ; modifier le produit ensuite ne change pas la marge historique. | `Vente::creer`, `Rapport` |
| **RG10** — bénéfice net = Σ marges brutes − Σ dépenses | `Rapport::resume()` : CA et marge des ventes non annulées, dépenses de la période, `benefice = marge − depenses`. | `Rapport::resume` |
| **RG11** — aucune suppression ; annulation par l'Administrateur uniquement, avec trace | Ventes, appros, remboursements : statut `annulee`/`annule`, motif, auteur, date ; mouvement de stock compensateur motivé ; entrée au journal ; suppression SQL bloquée par les clés étrangères `ON DELETE RESTRICT` ; annulation d'une vente refusée si des remboursements valides existent ; annulation d'un appro refusée si le stock actuel est insuffisant. | `Vente::annuler`, `Approvisionnement::annuler`, `Remboursement::annuler`, `schema.sql` |

**Transactions** : ventes, remboursements, approvisionnements, ajustements de stock et annulations s'exécutent dans `Database::transaction()` (ROLLBACK automatique sur toute exception).

---

## 8. Sécurité et qualité

- **Mots de passe** : `password_hash(PASSWORD_DEFAULT)` (bcrypt), vérification `password_verify`, jamais affichés ni stockés en clair ; l'Administrateur peut réinitialiser le mot de passe d'un compte depuis l'écran **Utilisateurs & rôles**.
- **Sessions** : cookie `MBOTESESSID` `httponly`, `SameSite=Lax`, `session_regenerate_id(true)` à la connexion, destruction complète à la déconnexion.
- **CSRF** : jeton aléatoire (`random_bytes`) unique par session, champ `_csrf` dans chaque formulaire ; **tout POST** est vérifié par le contrôleur frontal avant exécution (rejet + message sinon).
- **XSS** : toutes les sorties HTML passent par `e()` (`htmlspecialchars` avec `ENT_QUOTES`, UTF-8) ; le JavaScript échappe chaque chaîne injectée (`esc()`), aucune injection de HTML brut.
- **Injections SQL** : 100 % PDO avec requêtes préparées (`ATTR_EMULATE_PREPARES = false`), `ERRMODE_EXCEPTION`.
- **Contrôle des droits côté serveur** : `requireLogin()` / `requireRole([...])` sur chaque action ; les vendeurs ne consultent que leurs propres ventes et reçus ; les pages d'administration (utilisateurs, paramètres, journal) sont réservées à l'Administrateur.
- **Validation double** : contrôles HTML5 + JavaScript côté client (caisse, formulaires, aperçu des écarts) **et** validation stricte côté serveur (types, longueurs, entiers, dates, règles RG).
- **Entêtes HTTP** : `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: same-origin`, `Cache-Control: no-store`.
- **Fichiers internes protégés** : `.htaccess` racine (`Options -Indexes`, `RedirectMatch 403` sur `app/`, `config/`, `database/`, `tests/`, `docs/`) ; la racine web réelle est `public/`.
- **Téléversement d'images** : type MIME contrôlé (JPG, PNG, WebP), taille ≤ 2 Mo, nom de fichier aléatoire, stockage dans `public/uploads/produits/`.
- **Erreurs** : pages 404 et 500 personnalisées ; en production (`debug = false`), aucun détail technique n'est affiché, l'erreur est écrite dans le journal PHP (`error_log`).
- **Performance** : listes paginées (`Paginator` : 12 lignes), index sur les colonnes de recherche et de jointure, requêtes agrégées pour le tableau de bord, aucune bibliothèque lourde (polices locales, SVG).
- **Qualité du code** : `declare(strict_types=1)`, architecture MVC, noms explicites en français, commentaires de classe et de méthode, modèles centralisant chaque règle de gestion, autoloader PSR-4 maison, échappement systématique dans les vues.

---

## 9. Bonus réalisés

| Bonus du sujet | Réalisation |
|---|---|
| Rappel des dettes par SMS / WhatsApp | Boutons **Rappel WhatsApp** (`https://wa.me/…?text=…`) et **Rappel SMS** (`sms:+…?body=…`) sur la fiche client et la liste des clients, message pré-rempli avec le nom, le solde en FCFA et la boutique. |
| Export Excel | **Export CSV** de l'historique des ventes (`;` + BOM UTF-8, compatible Excel) et impression / export PDF des rapports. |
| Lecture de codes-barres | Champ de recherche caisse + bouton **Scanner** : un lecteur de code-barres (douchette USB) saisit le code puis Entrée et ajoute le produit au panier (ex. `PRD-002`). |
| Historique des actions | **Journal des actions** (`journal_actions`) : connexions, ventes, remboursements, appros, ajustements, dépenses, annulations, modifications sensibles — filtrable par utilisateur, action, entité et texte. |

---

## 10. Structure du projet

```
mbote-gestion/
├── index.php                  → redirection racine vers public/index.php
├── .htaccess                  → Options -Indexes + 403 sur app/, config/, database/, tests/, docs/
├── README.md                  → ce fichier
├── app/
│   ├── bootstrap.php          → amorçage (constantes, autoloader, config, session, erreurs)
│   ├── Core/                  → Autoloader, Config, Database, Auth, Csrf, Flash, View,
│   │                            Paginator, Controller, Audit, helpers.php
│   ├── Models/                → Utilisateur, Categorie, Produit, Fournisseur, Client, Vente,
│   │                            Remboursement, Stock, Approvisionnement, Depense, Rapport, Journal
│   ├── Controllers/           → Auth, Dashboard, Vente, Client, Remboursement, Produit,
│   │                            Categorie, Fournisseur, Approvisionnement, Stock, Depense,
│   │                            Rapport, Utilisateur, Parametre, Journal
│   └── Views/
│       ├── layouts/           → app.php (application), auth.php (connexion), print.php (impression)
│       ├── partials/icons.php → sprite SVG (58 icônes)
│       ├── auth/, dashboard/, ventes/, clients/, remboursements/, produits/, categories/,
│       │   fournisseurs/, approvisionnements/, stock/, depenses/, rapports/, utilisateurs/,
│       │   parametres/, journal/, errors/
├── config/
│   ├── config.php             → configuration active (XAMPP par défaut)
│   ├── config.example.php     → modèle documenté
│   └── boutique.json          → paramètres boutique (modifiables depuis l'application)
├── database/
│   ├── schema.sql             → création de la base et des 14 tables
│   ├── seed.php               → générateur du jeu de démonstration (dates relatives au jour de génération)
│   └── seed.sql               → jeu de démonstration prêt à importer
├── public/
│   ├── index.php              → contrôleur frontal (routage, CSRF, erreurs, entêtes)
│   ├── favicon.svg
│   ├── assets/
│   │   ├── css/app.css, app-ext.css, print.css
│   │   ├── js/app.js          → caisse, crédit, formulaires, graphiques, confirmations
│   │   ├── fonts/             → Sora & Plus Jakarta Sans (woff2 locaux)
│   │   ├── img/produits/      → 41 photos de produits
│   │   ├── logo/              → logos et symboles SVG
│   │   └── vendor/bootstrap/  → Bootstrap 5.3.3 (CSS + JS) local
│   └── uploads/produits/      → photos téléversées (créé à la volée)
├── tests/
│   ├── test_rg.php            → 160 tests : RG1 à RG11, cohérence des données, helpers
│   └── test_http.php          → 119 tests HTTP : rôles, CSRF, RG côté serveur, export CSV…
└── docs/
    ├── L1_Analyse_et_conception.md   → contexte, acteurs, cas d'utilisation, dictionnaire, MCD, MLD, maquettes
    ├── L3_Jeu_de_donnees.md          → description de la base et du jeu de démonstration
    ├── L4_Manuel_utilisation.md      → manuel utilisateur illustré (29 captures)
    ├── L5_Soutenance.md              → plan de présentation et scénario de démonstration
    ├── CREDITS_IMAGES.md             → crédits des photos de produits
    └── captures/                     → captures d'écran du manuel
```

**Routage** : `index.php?page=<page>&action=<action>[&id=…]` (liste blanche dans `public/index.php`). Exemples : `?page=ventes&action=index` (caisse), `?page=produits&action=create`, `?page=rapports&action=imprimer`.

---

## 11. Base de données et jeu de démonstration

- **14 tables InnoDB** : `roles`, `utilisateurs`, `categories`, `produits`, `fournisseurs`, `clients`, `approvisionnements`, `lignes_appro`, `ventes`, `lignes_vente`, `mouvements_stock`, `remboursements`, `depenses`, `journal_actions` (voir `database/schema.sql` et le dossier de conception `docs/L1_Analyse_et_conception.md`).
- Contraintes clés : `UNIQUE` sur `login`, `code`, `numero`, contrainte `CHECK chk_produits_prix (prix_vente >= prix_achat)` et `chk_ventes_acompte (acompte <= montant_total)`, clés étrangères `ON DELETE RESTRICT` (sauf journal : `SET NULL`).
- **Jeu de démonstration** (`database/seed.sql`, régénérable par `database/seed.php`) :
  - 3 rôles, 3 utilisateurs (admin, gérant, vendeur), 5 catégories, **41 produits** avec photos, 5 fournisseurs, **10 clients** ;
  - **179 ventes** sur 35 jours (dont 44 à crédit), 31 remboursements valides + 1 annulé, 5 approvisionnements, 437 mouvements de stock, 17 dépenses, 289 actions de journal ;
  - 7 produits volontairement en alerte de seuil pour illustrer les alertes ;
  - le détail (volumes exacts, chiffres clés) figure dans `docs/L3_Jeu_de_donnees.md`.

---

## 12. Tests automatisés

Deux scripts autonomes (sans PHPUnit ni dépendance), à lancer en ligne de commande depuis la racine du projet.

| Script | Ce qu'il vérifie | Dernier résultat |
|---|---|---|
| `php tests/test_rg.php` | **160 tests** : schéma (14 tables InnoDB utf8mb4), comptes de test, helpers (XSS, CSRF, pagination, FCFA), RG1 à RG11 (refus et cas limites), cohérence complète du jeu de données (stock = Σ mouvements, restes, marges, statuts, séries de rapports). | **160 réussis, 0 échec** |
| `php tests/test_http.php` | **119 tests HTTP** (cURL) : accès anonyme, 404, CSRF, fichiers internes interdits, connexion des 3 rôles, contrôle des droits côté serveur (vendeur, gérant, admin), RG3/RG5/RG6/RG8 contournant le JavaScript, création de vente, annulation par l'admin, journal, export CSV. | **119 réussis, 0 échec** |

```powershell
cd C:\xampp\htdocs\mbote-gestion
C:\xampp\php\php.exe tests\test_rg.php
C:\xampp\php\php.exe tests\test_http.php   # Apache doit être démarré
```

> ⚠️ **Ces tests créent et annulent des données dans la base.** Après leur exécution, réimportez le jeu de démonstration :
> ```powershell
> C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source database\seed.sql"
> ```

Les tests affichent `OK` ou `FAIL` pour chaque point, un bilan final et un code de sortie (0 = succès, 1 = échec). `test_http.php` accepte une URL de base en argument (par défaut `http://localhost/mbote-gestion/public/index.php`), par exemple pour `php -S` :

```powershell
C:\xampp\php\php.exe tests\test_http.php "http://localhost:8080/index.php"
```

---

## 13. Documentation et livrables

| Livrable | Fichier / emplacement |
|---|---|
| **L1** — Dossier d'analyse et de conception | `docs/L1_Analyse_et_conception.md` (contexte, acteurs, cas d'utilisation, dictionnaire de données, MCD, MLD, maquettes) |
| **L2** — Code source + README | dépôt GitHub : <https://github.com/milandouTFOW/mbote-gestion> (branche `main`), `README.md` |
| **L3** — Script SQL + jeu de données | `database/schema.sql`, `database/seed.sql`, `database/seed.php`, décrit dans `docs/L3_Jeu_de_donnees.md` |
| **L4** — Manuel d'utilisation illustré | `docs/L4_Manuel_utilisation.md` + `docs/captures/` (29 captures) |
| **L5** — Soutenance | `docs/L5_Soutenance.md` (plan de présentation 15 min, scénario de démonstration, questions/réponses) |
| **Archive de remise** | `D:\projet-site\livrables\PW2_Groupe1_MboteGestion.zip` (également jointe à la release GitHub `v1.0`) |

> ℹ️ **Numéro de groupe** : le numéro définitif du groupe n'était pas connu lors de la préparation de l'archive ; le nom générique `PW2_Groupe1_MboteGestion.zip` doit être renommé `PW2_Groupe<N°>_MboteGestion.zip` avant la remise. Le dépôt GitHub est public : le lien peut être communiqué directement à l'enseignant.

---

## 14. Crédits des images

Les **41 photos de produits** de `public/assets/img/produits/` proviennent de banques d'images libres et de bases ouvertes :

- **Open Food Facts** (https://openfoodfacts.org) — photos de produits alimentaires, d'hygiène et d'entretien, sous licence Open Database License / Creative Commons ;
- **Openverse** (https://openverse.org) — photos sous licences Creative Commons ;
- **Wikimedia Commons** (https://commons.wikimedia.org) — photos sous licence Creative Commons ou domaine public.

Elles sont utilisées uniquement comme illustrations des produits de démonstration. Le détail par produit est donné dans `docs/CREDITS_IMAGES.md`. Les logos, le sprite d'icônes et les graphiques ont été créés pour le projet. Les polices **Sora** et **Plus Jakarta Sans** sont distribuées sous licence SIL Open Font License. **Bootstrap 5.3.3** est distribué sous licence MIT.

---

## 15. Dépannage

| Symptôme | Cause probable | Solution |
|---|---|---|
| « Impossible de se connecter à la base de données » (page 503) | MySQL arrêté ou base absente | Démarrer MySQL dans XAMPP ; importer `database/schema.sql` puis `database/seed.sql`. |
| Le site ne s'affiche pas sur `http://localhost/mbote-gestion/` | Apache arrêté ou dossier mal placé | Démarrer Apache ; vérifier que le dossier est bien `C:\xampp\htdocs\mbote-gestion`. |
| Erreur 404 sur toutes les pages | URL sans `index.php` | Utiliser `http://localhost/mbote-gestion/` ou `http://localhost/mbote-gestion/public/index.php`. |
| « Session expirée ou jeton de sécurité invalide » | Page restée ouverte trop longtemps / cookies bloqués | Recharger la page et recommencer. |
| Accès refusé (403) sur `config/config.php` | Protection volontaire du `.htaccess` | Normal : ces dossiers ne sont pas accessibles depuis le navigateur. |
| Les photos de produits ne s'affichent pas | Dossier `public/assets/img/produits/` incomplet | Vérifier que les 41 fichiers `.jpg` sont présents (l'archive les contient). |
| Les statistiques du tableau de bord semblent figées | Jeu de démonstration généré il y a plusieurs jours | Régénérer et réimporter le seed (voir § 4.7). |
| Les tests échouent après une démonstration | Base modifiée (ventes de démo, essais) | Réimporter `database/seed.sql` puis relancer les tests. |
| Bouton d'impression sans effet | Navigateur sans aperçu d'impression | Autoriser les fenêtres d'impression ou utiliser Ctrl+P. |

---

*Projet pédagogique — IBanT, Licence 2 Développement Web, UE Programmation Web 2 (PW2), 2026-2027.*
