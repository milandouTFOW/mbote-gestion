# Livrable L1 — Dossier d'analyse et de conception

## Mboté Gestion

**Institut Bantu de Technologie (IBanT)** — Licence 2 Génie Informatique / Développement Web
**UE** : Programmation Web 2 (PW2) — Année académique 2026 – 2027
**Projet** : Conception et développement d'une application web de gestion commerciale, de suivi des stocks et des crédits clients destinée aux petits commerces au Congo-Brazzaville.

---

## Sommaire

1. [Contexte et problématique](#1-contexte-et-problématique)
2. [Objectifs et périmètre](#2-objectifs-et-périmètre)
3. [Acteurs du système](#3-acteurs-du-système)
4. [Cas d'utilisation (UML)](#4-cas-dutilisation-uml)
5. [Dictionnaire de données](#5-dictionnaire-de-données)
6. [Modèle conceptuel de données (MCD)](#6-modèle-conceptuel-de-données-mcd)
7. [Modèle logique de données (MLD)](#7-modèle-logique-de-données-mld)
8. [Architecture de l'application](#8-architecture-de-lapplication)
9. [Maquettes des principaux écrans](#9-maquettes-des-principaux-écrans)
10. [Choix de conception](#10-choix-de-conception)
11. [Traçabilité des exigences](#11-traçabilité-des-exigences)

---

## 1. Contexte et problématique

Au Congo-Brazzaville, les petits commerces de quartier (boutiques, alimentations, quincailleries, dépôts de boissons…) constituent un maillon essentiel de l'économie locale. Leur gestion repose encore très largement sur des **cahiers manuscrits** : ventes notées à la main, stocks évalués « à l'œil », crédits accordés aux clients fidèles consignés dans un carnet souvent incomplet.

Cette organisation entraîne :

| Problème constaté | Conséquence | Réponse apportée par Mboté Gestion |
|---|---|---|
| Ruptures de stock non anticipées, surstockage | Perte de ventes, trésorerie immobilisée | Seuil d'alerte par produit, état du stock en temps réel, valeur du stock, liste des produits à réapprovisionner |
| Oubli ou contestation des dettes clients | Perte financière, conflits | Ventes à crédit rattachées à un client, plafond de crédit, reste recalculé, historique des remboursements, reçus, rappel WhatsApp / SMS |
| Méconnaissance du bénéfice réel | Décisions à l'aveugle | Marge figée à la vente, dépenses par catégorie, bénéfice net = marges − dépenses |
| Absence d'indicateurs | Aucune anticipation | Tableau de bord, rapports journaliers / mensuels, top produits, clients les plus endettés, graphiques |

L'application web **Mboté Gestion** (« mboté » = bonjour en lingala) répond à ces difficultés par une interface simple en français, pensée pour des utilisateurs peu familiers de l'informatique, accessible sur ordinateur, tablette et smartphone.

---

## 2. Objectifs et périmètre

### 2.1. Objectif général

Faciliter la gestion commerciale des petits commerces en informatisant le suivi des produits, des stocks, des ventes, des dépenses et des crédits clients.

### 2.2. Objectifs spécifiques

| Réf. | Objectif | Module(s) |
|---|---|---|
| OS1 | Gérer les produits et les catégories | 2 |
| OS2 | Enregistrer les fournisseurs et les approvisionnements | 3 |
| OS3 | Suivre les entrées et sorties de stocks | 4 |
| OS4 | Enregistrer les ventes au comptant et à crédit | 5 |
| OS5 | Gérer les clients et leurs dettes | 6 |
| OS6 | Enregistrer les remboursements partiels et complets | 7 |
| OS7 | Calculer les marges commerciales et suivre les dépenses | 8, 9 |
| OS8 | Produire des rapports et statistiques de gestion | 9 |

### 2.3. Périmètre

**Dans le périmètre** : les 9 modules du sujet, les 11 règles de gestion, les exigences non fonctionnelles (français, responsive, sécurité, fiabilité, performance, qualité du code) et les bonus faciles (rappels SMS / WhatsApp, export CSV, lecture de codes-barres, journal des actions).

**Hors périmètre** : gestion multi-boutiques, mode sombre, paiement en ligne réel, application mobile native, comptabilité générale (plan comptable, TVA), gestion des lots et dates de péremption.

---

## 3. Acteurs du système

| Acteur | Mission | Droits |
|---|---|---|
| **Administrateur** (propriétaire) | Responsable de la boutique et du système d'information | Accès complet : **en plus** des fonctions du gérant, gère les **utilisateurs et rôles**, les **paramètres de la boutique**, le **journal des actions**, et **annule** ventes, approvisionnements et remboursements avec motif. Supprime également les dépenses. |
| **Gérant** | Responsable des opérations commerciales | Gère produits et catégories, fournisseurs et approvisionnements, clients et crédits, ventes, remboursements, dépenses ; ajuste le stock ; consulte le tableau de bord, les rapports et le journal. N'annule pas les ventes (réservé à l'administrateur). |
| **Vendeur / Caissier** | Opérateur de caisse | Enregistre les ventes (comptant et crédit) et les remboursements ; consulte le stock, les produits, les clients et leur situation ; imprime les reçus. Ne consulte que **ses propres** ventes. Pas d'accès au tableau de bord, aux rapports, aux dépenses, aux produits (gestion), aux fournisseurs, aux appros, aux catégories, aux utilisateurs, aux paramètres ni au journal. |

> **Héritage des droits** : Administrateur ⊃ Gérant ⊃ (consultation) ; le Vendeur est un acteur à part entière tourné vers la caisse. Les droits sont contrôlés **côté serveur** pour chaque action (`requireLogin`, `requireRole`).

---

## 4. Cas d'utilisation (UML)

### 4.1. Diagramme des cas d'utilisation

```
                         S Y S T È M E   M B O T É   G E S T I O N
                 ┌───────────────────────────────────────────────────────────────┐
                 │                                                               │
 (Administrateur)│  ┌──────────────────────────────┐                             │
       │        ├───►│ Gérer les utilisateurs/rôles │                             │
       │        ├───►│ Paramétrer la boutique       │                             │
       │        ├───►│ Consulter le journal         │                             │
       │        ├───►│ Annuler une vente / un appro │                             │
       │        ├───►│ Annuler un remboursement     │                             │
       │        │    │ Supprimer une dépense        │                             │
       │        │    └──────────────────────────────┘                             │
       │        │                                                                  │
 (Gérant)         │  ┌──────────────────────────────┐                             │
       │        ├───►│ Gérer produits & catégories  │◄──────────┐                 │
       │        ├───►│ Gérer fournisseurs & appros  │           │                 │
       │        ├───►│ Ajuster le stock             │           │                 │
       │        ├───►│ Gérer clients & crédits      │           │ (consultation)  │
       │        ├───►│ Gérer les dépenses           │           │                 │
       │        ├───►│ Consulter tableau de bord    │           │                 │
       │        ├───►│ Consulter / imprimer rapports│           │                 │
       │        │    └──────────────────────────────┘           │                 │
       │        │                                                │                 │
 (Vendeur / Caissier)│ ┌──────────────────────────────┐         │                 │
       │        ├───►│ Enregistrer une vente        │─────────┘                 │
       │        ├───►│ Enregistrer un remboursement │                           │
       │        ├───►│ Consulter stock & situation  │                           │
       │        └───►│ Imprimer un reçu             │                           │
       │             └──────────────────────────────┘                           │
       │   Cas communs à tous les acteurs connectés :                             │
       └───► | Se connecter | Se déconnecter |                                   │
             └───────────────────────────────────────────────────────────────┘
```

L'acteur **Administrateur** possède en outre tous les cas d'utilisation du **Gérant** et du **Vendeur** (généralisation). Le **Gérant** possède les cas du **Vendeur** (il peut vendre et encaisser des remboursements).

### 4.2. Liste des cas d'utilisation

| Réf. | Cas d'utilisation | Acteurs principaux | Module | Règles |
|---|---|---|---|---|
| UC-01 | Se connecter | Tous | 1 | — |
| UC-02 | Se déconnecter | Tous | 1 | — |
| UC-03 | Réinitialiser le mot de passe d'un utilisateur | Administrateur | 1 | — |
| UC-04 | Gérer les utilisateurs (créer, modifier, activer/désactiver) | Administrateur | 1 | — |
| UC-05 | Gérer les catégories (créer, modifier, supprimer si aucun produit rattaché) | Administrateur, Gérant | 2 | — |
| UC-06 | Gérer les produits (créer, modifier, désactiver, téléverser une photo, rechercher) | Administrateur, Gérant | 2 | RG1, RG2, RG4 |
| UC-07 | Consulter le catalogue et le stock | Tous | 2, 4 | — |
| UC-08 | Gérer les fournisseurs (CRUD) | Administrateur, Gérant | 3 | — |
| UC-09 | Enregistrer un approvisionnement | Administrateur, Gérant | 3 | RG1, RG2, RG4 |
| UC-10 | Annuler un approvisionnement | Administrateur | 3 | RG4, RG11 |
| UC-11 | Consulter les mouvements et la valeur du stock | Tous | 4 | — |
| UC-12 | Ajuster le stock (motif obligatoire) | Administrateur, Gérant | 4 | RG4 |
| UC-13 | Enregistrer une vente (comptant ou crédit) | Vendeur, Gérant, Administrateur | 5 | RG1, RG3, RG4, RG5, RG6, RG9 |
| UC-14 | Imprimer le reçu / la facture d'une vente | Tous (ses ventes pour le vendeur) | 5 | — |
| UC-15 | Consulter l'historique des ventes et l'exporter | Vendeur (les siennes), Gérant, Administrateur | 5 | — |
| UC-16 | Annuler une vente | Administrateur | 5 | RG4, RG11 |
| UC-17 | Gérer les clients (CRUD, plafond) | Administrateur, Gérant | 6 | RG6 |
| UC-18 | Consulter la fiche d'un client et les débiteurs | Tous | 6 | — |
| UC-19 | Rappeler une dette (WhatsApp / SMS) | Administrateur, Gérant | 6 | Bonus |
| UC-20 | Enregistrer un remboursement | Tous | 7 | RG7, RG8 |
| UC-21 | Imprimer un reçu de remboursement | Tous | 7 | — |
| UC-22 | Annuler un remboursement | Administrateur | 7 | RG7, RG11 |
| UC-23 | Gérer les dépenses (créer, modifier ; supprimer pour l'admin) | Administrateur, Gérant | 8 | RG1, RG10 |
| UC-24 | Consulter le tableau de bord | Administrateur, Gérant | 9 | RG10 |
| UC-25 | Consulter les rapports, graphiques et le rapport imprimable | Administrateur, Gérant | 9 | RG9, RG10 |
| UC-26 | Consulter le journal des actions | Administrateur | Bonus | — |
| UC-27 | Paramétrer la boutique (nom, adresse, téléphone, message, objectif) | Administrateur | 1 | — |

### 4.3. Descriptions détaillées des cas clés

#### UC-13 — Enregistrer une vente

| Élément | Description |
|---|---|
| **Acteurs** | Vendeur / Caissier (ou Gérant, Administrateur) |
| **Préconditions** | Utilisateur connecté ; caisse ouverte ; au moins un produit actif en stock. |
| **Postconditions** | Vente enregistrée (`validee` ou `soldee`), lignes créées avec prix et marge figés, stock décrémenté, mouvements `sortie` créés, journal alimenté. |
| **Scénario nominal** | 1. Le caissier choisit les produits (clic sur la grille, recherche nom/code, ou scan code-barres). 2. Il ajuste les quantités dans le panier. 3. Il choisit le mode de règlement : Espèces, Mobile Money ou Crédit. 4. Pour un crédit, il sélectionne le client et saisit éventuellement un acompte. 5. Il valide : le serveur recharge les prix, vérifie le stock, calcule le total, enregistre la vente. 6. La page de détail s'affiche avec le message de succès et le bouton d'impression du reçu. |
| **Exceptions** | Panier vide → refus. Produit désactivé → refus. Quantité > stock → refus **RG3**. Crédit sans client → refus **RG5**. Dette du client + reste > plafond → refus **RG6** avec montants affichés. Acompte négatif ou > total → refus. Mode invalide → refus. |
| **Règles** | RG1, RG3, RG4, RG5, RG6, RG7, RG9. |

#### UC-20 — Enregistrer un remboursement

| Élément | Description |
|---|---|
| **Acteurs** | Vendeur, Gérant, Administrateur |
| **Préconditions** | Vente à crédit non annulée et non soldée (reste > 0). |
| **Postconditions** | Remboursement `valide` créé (numéro `R-xxxx`), reste recalculé, vente passée en `soldee` si le reste est nul, journal alimenté, reçu proposé. |
| **Scénario nominal** | 1. L'agent ouvre l'écran Remboursements, choisit la vente à crédit (ou part de la fiche client / de la vente). 2. Saisit le montant (≤ reste), le mode (espèces ou Mobile Money). 3. Valide : le serveur recalcule le reste, enregistre, met à jour le statut. 4. Le reçu de remboursement est affiché et imprimable. |
| **Exceptions** | Montant ≤ 0 → refus. Montant > reste → refus **RG8**. Mode « crédit » → refus. Vente au comptant ou annulée → refus. Vente déjà soldée → refus. |
| **Règles** | RG1, RG7, RG8. |

#### UC-09 — Enregistrer un approvisionnement

| Élément | Description |
|---|---|
| **Acteurs** | Administrateur, Gérant |
| **Préconditions** | Au moins un fournisseur et un produit actif. |
| **Postconditions** | Appro enregistré (`valide`, numéro `A-xxxx`), lignes créées, stock augmenté, prix d'achat des produits mis à jour, mouvements `entree` motivés, journal alimenté. |
| **Scénario nominal** | 1. L'agent choisit le fournisseur, la date (par défaut aujourd'hui). 2. Ajoute des lignes : produit, quantité, prix d'achat unitaire (pré-rempli depuis la fiche produit). 3. Le total se calcule automatiquement. 4. Valide : le serveur contrôle (quantités > 0, prix ≤ prix de vente **RG2**), crée l'appro et les mouvements dans une transaction. |
| **Exceptions** | Fournisseur inexistant, panier vide, quantité ≤ 0, prix d'achat > prix de vente → refus. |
| **Règles** | RG1, RG2, RG4. |

#### UC-16 — Annuler une vente

| Élément | Description |
|---|---|
| **Acteurs** | Administrateur uniquement |
| **Préconditions** | Vente existante non annulée, sans remboursement valide. |
| **Postconditions** | Vente `annulee` avec motif, auteur et date ; stock restitué via un mouvement `ajustement` motivé ; ligne au journal ; la vente et ses lignes restent consultables. |
| **Scénario nominal** | 1. L'administrateur ouvre la vente et clique sur « Annuler la vente ». 2. Saisit un motif (≥ 3 caractères) dans la confirmation. 3. Le serveur vérifie les droits, l'absence de remboursements valides, passe le statut, réintègre le stock produit par produit, journalise. |
| **Exceptions** | Motif vide ou trop court, vente déjà annulée, vente inexistante, remboursements valides existants → refus. Rôle non administrateur → « Accès refusé ». |
| **Règles** | RG4, RG11. |

---

## 5. Dictionnaire de données

Conventions : `PK` clé primaire, `FK` clé étrangère, `UQ` contrainte d'unicité, `NN` non nul. Tous les montants sont des entiers en **FCFA** (RG1).

### 5.1. `roles` — profils d'accès (3 lignes)

| Attribut | Type | Contraintes | Description |
|---|---|---|---|
| `id` | TINYINT UNSIGNED | PK, AUTO_INCREMENT | Identifiant du rôle |
| `libelle` | VARCHAR(30) | NN, UQ | Clé technique du rôle : `administrateur`, `gerant`, `vendeur` |
| `description` | VARCHAR(255) | NULL | Libellé long affiché (« Administrateur », « Gérant », « Vendeur / Caissier ») |

### 5.2. `utilisateurs` — comptes d'accès

| Attribut | Type | Contraintes | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `nom` | VARCHAR(80) | NN | Nom complet (prénom + nom) |
| `login` | VARCHAR(30) | NN, UQ | Identifiant de connexion |
| `mot_de_passe_hash` | VARCHAR(255) | NN | Empreinte bcrypt (`password_hash`) |
| `role_id` | TINYINT UNSIGNED | NN, FK → `roles.id` | Rôle de l'utilisateur |
| `actif` | TINYINT(1) | NN, défaut 1 | Compte activé (1) ou désactivé (0) |
| `derniere_connexion` | DATETIME | NULL | Date et heure de la dernière connexion réussie |
| `date_creation` | DATETIME | NN, défaut NOW | Date de création du compte |

### 5.3. `categories` — familles de produits

| Attribut | Type | Contraintes | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `nom` | VARCHAR(60) | NN, UQ | Nom (Boissons, Alimentation, Hygiène, Entretien, Quincaillerie) |
| `description` | VARCHAR(255) | NULL | Description de la famille |

### 5.4. `produits` — catalogue

| Attribut | Type | Contraintes | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `code` | VARCHAR(30) | NN, UQ | Code produit / code-barres (ex. `PRD-002`) |
| `designation` | VARCHAR(120) | NN | Nom du produit |
| `categorie_id` | INT UNSIGNED | NN, FK → `categories.id` | Catégorie |
| `unite` | VARCHAR(20) | NN, défaut `pièce` | Unité : pièce, paquet, sac, bouteille, sachet… |
| `prix_achat` | INT UNSIGNED | NN | Prix d'achat unitaire en FCFA |
| `prix_vente` | INT UNSIGNED | NN | Prix de vente unitaire en FCFA ; `CHECK (prix_vente >= prix_achat)` (RG2) |
| `seuil_alerte` | INT UNSIGNED | NN, défaut 5 | Quantité à partir de laquelle le produit est en alerte |
| `stock` | INT UNSIGNED | NN, défaut 0 | Stock disponible (cache maintenu avec `mouvements_stock`) |
| `image` | VARCHAR(255) | NULL | Nom du fichier photo dans `public/assets/img/produits/` ou `public/uploads/produits/` |
| `actif` | TINYINT(1) | NN, défaut 1 | Produit proposé à la vente (0 = désactivé) |
| `date_creation` | DATETIME | NN, défaut NOW | Date de création |
| `updated_at` | DATETIME | NN, ON UPDATE NOW | Dernière modification |

### 5.5. `fournisseurs`

| Attribut | Type | Contraintes | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `nom` | VARCHAR(100) | NN | Raison sociale |
| `telephone` | VARCHAR(30) | NULL | Téléphone |
| `adresse` | VARCHAR(255) | NULL | Adresse / localisation |

### 5.6. `clients`

| Attribut | Type | Contraintes | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `nom` | VARCHAR(100) | NN | Nom du client |
| `telephone` | VARCHAR(30) | NULL | Téléphone (format international pour WhatsApp / SMS) |
| `quartier` | VARCHAR(80) | NULL | Quartier de résidence |
| `plafond_credit` | INT UNSIGNED | NN, défaut 0 | Montant maximal de dette autorisé (RG6) |
| `date_creation` | DATETIME | NN, défaut NOW | Date d'enregistrement |

> La dette n'est **pas** stockée : elle est recalculée à partir des ventes à crédit et des remboursements valides (RG7).

### 5.7. `approvisionnements` — en-tête d'entrée de stock

| Attribut | Type | Contraintes | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `numero` | VARCHAR(20) | NN, UQ | Numéro lisible `A-0001` |
| `fournisseur_id` | INT UNSIGNED | NN, FK → `fournisseurs.id` | Fournisseur |
| `utilisateur_id` | INT UNSIGNED | NN, FK → `utilisateurs.id` | Agent qui a saisi l'appro |
| `date_appro` | DATETIME | NN | Date de l'approvisionnement |
| `montant_total` | INT UNSIGNED | NN, défaut 0 | Total = Σ quantité × prix d'achat unitaire |
| `statut` | ENUM(`valide`,`annule`) | NN, défaut `valide` | Statut (RG11) |
| `motif_annulation` | VARCHAR(255) | NULL | Motif d'annulation |
| `annule_par` | INT UNSIGNED | NULL, FK → `utilisateurs.id` | Administrateur ayant annulé |
| `date_annulation` | DATETIME | NULL | Date et heure d'annulation |

### 5.8. `lignes_appro` — détail d'un approvisionnement

| Attribut | Type | Contraintes | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `appro_id` | INT UNSIGNED | NN, FK → `approvisionnements.id` (RESTRICT) | Appro parent |
| `produit_id` | INT UNSIGNED | NN, FK → `produits.id` | Produit concerné |
| `quantite` | INT UNSIGNED | NN | Quantité entrée |
| `prix_achat_unitaire` | INT UNSIGNED | NN | Prix d'achat unitaire de la ligne (≤ prix de vente, RG2) |

### 5.9. `ventes` — en-tête de vente

| Attribut | Type | Contraintes | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `numero` | VARCHAR(20) | NN, UQ | Numéro lisible `V-0001` |
| `client_id` | INT UNSIGNED | NULL, FK → `clients.id` | Client (obligatoire pour un crédit — RG5 ; NULL pour les ventes comptant) |
| `utilisateur_id` | INT UNSIGNED | NN, FK → `utilisateurs.id` | Vendeur / caissier |
| `date_vente` | DATETIME | NN | Date et heure de la vente |
| `mode` | ENUM(`especes`,`mobile`,`credit`) | NN | Mode de règlement |
| `montant_total` | INT UNSIGNED | NN | Total de la vente = Σ lignes |
| `acompte` | INT UNSIGNED | NN, défaut 0 | Acompte versé (crédit) ; `CHECK (acompte <= montant_total)` |
| `statut` | ENUM(`validee`,`soldee`,`annulee`) | NN, défaut `validee` | `validee` = en cours ou comptant ; `soldee` = crédit entièrement payé ; `annulee` (RG11) |
| `motif_annulation` | VARCHAR(255) | NULL | Motif d'annulation |
| `annule_par` | INT UNSIGNED | NULL, FK → `utilisateurs.id` | Administrateur ayant annulé |
| `date_annulation` | DATETIME | NULL | Date et heure d'annulation |

### 5.10. `lignes_vente` — produits vendus (prix et marge figés)

| Attribut | Type | Contraintes | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `vente_id` | INT UNSIGNED | NN, FK → `ventes.id` (RESTRICT) | Vente parente |
| `produit_id` | INT UNSIGNED | NN, FK → `produits.id` | Produit vendu |
| `quantite` | INT UNSIGNED | NN | Quantité vendue |
| `prix_vente` | INT UNSIGNED | NN | Prix de vente unitaire appliqué (figé) |
| `prix_achat` | INT UNSIGNED | NN | Prix d'achat unitaire en vigueur à la vente (figé — RG9) |
| `marge_ligne` | INT (signé) | NN | `(prix_vente − prix_achat) × quantite` (RG9) |

### 5.11. `mouvements_stock` — historique de toute variation (RG4)

| Attribut | Type | Contraintes | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `produit_id` | INT UNSIGNED | NN, FK → `produits.id` | Produit concerné |
| `type` | ENUM(`entree`,`sortie`,`ajustement`) | NN | Nature du mouvement |
| `quantite` | INT (signé) | NN | Quantité **signée** : + entrée, − sortie, ± ajustement |
| `motif` | VARCHAR(255) | NN | Motif obligatoire (« Vente V-0179 », « Approvisionnement A-0005 », « Casse constatée »…) |
| `utilisateur_id` | INT UNSIGNED | NN, FK → `utilisateurs.id` | Auteur du mouvement |
| `date_mouvement` | DATETIME | NN | Date et heure |

### 5.12. `remboursements` — règlements des ventes à crédit

| Attribut | Type | Contraintes | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `numero` | VARCHAR(20) | NN, UQ | Numéro lisible `R-0001` |
| `vente_id` | INT UNSIGNED | NN, FK → `ventes.id` (RESTRICT) | Vente à crédit concernée |
| `utilisateur_id` | INT UNSIGNED | NN, FK → `utilisateurs.id` | Agent encaisseur |
| `date_remb` | DATETIME | NN | Date et heure du remboursement |
| `montant` | INT UNSIGNED | NN | Montant remboursé (≤ reste dû — RG8) |
| `mode` | ENUM(`especes`,`mobile`) | NN, défaut `especes` | Mode de paiement |
| `statut` | ENUM(`valide`,`annule`) | NN, défaut `valide` | Statut (RG11) |
| `motif_annulation` | VARCHAR(255) | NULL | Motif d'annulation |
| `annule_par` | INT UNSIGNED | NULL, FK → `utilisateurs.id` | Administrateur ayant annulé |
| `date_annulation` | DATETIME | NULL | Date et heure d'annulation |

### 5.13. `depenses` — charges d'exploitation

| Attribut | Type | Contraintes | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `libelle` | VARCHAR(120) | NN | Libellé (« Loyer boutique — décembre ») |
| `categorie` | VARCHAR(40) | NN | Loyer, Salaires, Transport, Électricité & eau, Fournitures, Entretien, Télécommunications, Autres |
| `montant` | INT UNSIGNED | NN | Montant en FCFA (> 0) |
| `date_depense` | DATETIME | NN | Date de la dépense |
| `utilisateur_id` | INT UNSIGNED | NN, FK → `utilisateurs.id` | Agent ayant saisi la dépense |

### 5.14. `journal_actions` — traçabilité (bonus)

| Attribut | Type | Contraintes | Description |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | Identifiant |
| `utilisateur_id` | INT UNSIGNED | NULL, FK → `utilisateurs.id` (ON DELETE SET NULL) | Auteur (NULL si tentative anonyme) |
| `action` | VARCHAR(50) | NN | `connexion`, `connexion_echouee`, `deconnexion`, `vente`, `remboursement`, `annulation`, `approvisionnement`, `ajustement`, `depense`, `suppression`, `creation`, `modification`, `export`… |
| `entite` | VARCHAR(50) | NN | Table concernée (`ventes`, `produits`, `clients`, `utilisateurs`…) |
| `entite_id` | INT UNSIGNED | NULL | Identifiant de l'enregistrement (non contraint : entité polymorphe) |
| `details` | VARCHAR(500) | NULL | Description lisible, motif d'annulation, valeurs modifiées |
| `date_action` | DATETIME | NN | Date et heure |

---

## 6. Modèle conceptuel de données (MCD)

### 6.1. Entités et identifiants

| Entité | Identifiant | Autres attributs |
|---|---|---|
| **ROLE** | `id` | libelle, description |
| **UTILISATEUR** | `id` | nom, login, mot_de_passe_hash, actif, derniere_connexion, date_creation |
| **CATEGORIE** | `id` | nom, description |
| **PRODUIT** | `id` | code, designation, unite, prix_achat, prix_vente, seuil_alerte, stock, image, actif, date_creation, updated_at |
| **FOURNISSEUR** | `id` | nom, telephone, adresse |
| **CLIENT** | `id` | nom, telephone, quartier, plafond_credit, date_creation |
| **APPROVISIONNEMENT** | `id` | numero, date_appro, montant_total, statut, motif_annulation, date_annulation |
| **VENTE** | `id` | numero, date_vente, mode, montant_total, acompte, statut, motif_annulation, date_annulation |
| **MOUVEMENT_STOCK** | `id` | type, quantite, motif, date_mouvement |
| **REMBOURSEMENT** | `id` | numero, date_remb, montant, mode, statut, motif_annulation, date_annulation |
| **DEPENSE** | `id` | libelle, categorie, montant, date_depense |
| **JOURNAL_ACTION** | `id` | action, entite, entite_id, details, date_action |

> Les associations porteuses **LIGNE_APPRO** (APPROVISIONNEMENT × PRODUIT) et **LIGNE_VENTE** (VENTE × PRODUIT) portent des attributs propres et deviennent des tables dans le MLD.

### 6.2. Associations et cardinalités

| Association | Entités reliées | Cardinalités | Attributs portés | Traduction MLD |
|---|---|---|---|---|
| **A pour rôle** | UTILISATEUR — ROLE | Utilisateur (1,1) — Role (0,n) | — | `utilisateurs.role_id` |
| **Classe** | PRODUIT — CATEGORIE | Produit (1,1) — Categorie (0,n) | — | `produits.categorie_id` |
| **Fournit** | APPROVISIONNEMENT — FOURNISSEUR | Appro (1,1) — Fournisseur (0,n) | — | `approvisionnements.fournisseur_id` |
| **Enregistre (appro)** | APPROVISIONNEMENT — UTILISATEUR | Appro (1,1) — Utilisateur (0,n) | — | `approvisionnements.utilisateur_id` |
| **Annule (appro)** | APPROVISIONNEMENT — UTILISATEUR | Appro (0,1) — Utilisateur (0,n) | — | `approvisionnements.annule_par` |
| **Ligne d'appro** | APPROVISIONNEMENT — PRODUIT | Appro (1,n) — Produit (0,n) | quantite, prix_achat_unitaire | table `lignes_appro` |
| **Passe** | VENTE — CLIENT | Vente (0,1) — Client (0,n) | — | `ventes.client_id` (NULL si comptant) |
| **Encaisse (vente)** | VENTE — UTILISATEUR | Vente (1,1) — Utilisateur (0,n) | — | `ventes.utilisateur_id` |
| **Annule (vente)** | VENTE — UTILISATEUR | Vente (0,1) — Utilisateur (0,n) | — | `ventes.annule_par` |
| **Ligne de vente** | VENTE — PRODUIT | Vente (1,n) — Produit (0,n) | quantite, prix_vente, prix_achat, marge_ligne | table `lignes_vente` |
| **Concerne (mouvement)** | MOUVEMENT_STOCK — PRODUIT | Mouvement (1,1) — Produit (0,n) | — | `mouvements_stock.produit_id` |
| **Effectue (mouvement)** | MOUVEMENT_STOCK — UTILISATEUR | Mouvement (1,1) — Utilisateur (0,n) | — | `mouvements_stock.utilisateur_id` |
| **Règle** | REMBOURSEMENT — VENTE | Remboursement (1,1) — Vente (0,n) | — | `remboursements.vente_id` |
| **Encaisse (remb.)** | REMBOURSEMENT — UTILISATEUR | Remboursement (1,1) — Utilisateur (0,n) | — | `remboursements.utilisateur_id` |
| **Annule (remb.)** | REMBOURSEMENT — UTILISATEUR | Remboursement (0,1) — Utilisateur (0,n) | — | `remboursements.annule_par` |
| **Engage** | DEPENSE — UTILISATEUR | Depense (1,1) — Utilisateur (0,n) | — | `depenses.utilisateur_id` |
| **Réalise (journal)** | JOURNAL_ACTION — UTILISATEUR | Journal (0,1) — Utilisateur (0,n) | — | `journal_actions.utilisateur_id` |

**Contraintes inter-associations** (règles de gestion) :
- RG5 : une VENTE de mode `credit` participe obligatoirement à l'association *Passe* (cardinalité (1,1) côté client dans ce cas) — contrainte applicative.
- RG6 : pour un client, Σ reste à payer des ventes à crédit non annulées ≤ `plafond_credit`.
- RG7 : reste = `montant_total − acompte − Σ remboursements valides`.
- RG8 : montant d'un remboursement ≤ reste de la vente.
- RG11 : aucune suppression physique ; les associations *Annule* ne sont renseignées que par un UTILISATEUR de rôle `administrateur`.

### 6.3. Schéma général (vue simplifiée)

```
   ROLE (0,n) ──────< (1,1) UTILISATEUR (0,n) ──────< (1,1) VENTE (0,n) ── porte ──> (1,n) LIGNE_VENTE
                                   │                          │ (0,1)                     │ (1,1)
                                   │                          │                           ▼
                                   │                          ▼                     (0,n) PRODUIT (1,1) ── classe ──> (0,n) CATEGORIE
                                   │                     (0,n) REMBOURSEMENT              ▲  │
                                   │                                                     │  └──── (0,n) MOUVEMENT_STOCK (1,1) ── effectue ──> UTILISATEUR
                                   ├──────< (1,1) APPROVISIONNEMENT (1,n) ── porte ──> (1,n) LIGNE_APPRO ── (1,1) PRODUIT
                                   │                 │ (1,1)                                        (0,n)
                                   │                 ▼                                          (1,1) FOURNISSEUR
                                   ├──────< (1,1) DEPENSE
                                   └──────< (0,1) JOURNAL_ACTION

   CLIENT (0,n) ── passe ── (0,1) VENTE          REMBOURSEMENT (0,n) ── règle ── (1,1) VENTE
```

---

## 7. Modèle logique de données (MLD)

Convention : **clé primaire soulignée** (notée `PK`), `#` = clé étrangère.

```
roles (id PK, libelle, description)

utilisateurs (id PK, nom, login, mot_de_passe_hash, role_id #roles.id, actif, derniere_connexion, date_creation)

categories (id PK, nom, description)

produits (id PK, code, designation, categorie_id #categories.id, unite, prix_achat, prix_vente,
          seuil_alerte, stock, image, actif, date_creation, updated_at)
          CHECK (prix_vente >= prix_achat)

fournisseurs (id PK, nom, telephone, adresse)

clients (id PK, nom, telephone, quartier, plafond_credit, date_creation)

approvisionnements (id PK, numero, fournisseur_id #fournisseurs.id, utilisateur_id #utilisateurs.id,
                    date_appro, montant_total, statut, motif_annulation, annule_par #utilisateurs.id, date_annulation)

lignes_appro (id PK, appro_id #approvisionnements.id, produit_id #produits.id, quantite, prix_achat_unitaire)

ventes (id PK, numero, client_id #clients.id [NULL], utilisateur_id #utilisateurs.id, date_vente, mode,
        montant_total, acompte, statut, motif_annulation, annule_par #utilisateurs.id, date_annulation)
        CHECK (acompte <= montant_total)

lignes_vente (id PK, vente_id #ventes.id, produit_id #produits.id, quantite, prix_vente, prix_achat, marge_ligne)

mouvements_stock (id PK, produit_id #produits.id, type, quantite, motif, utilisateur_id #utilisateurs.id, date_mouvement)

remboursements (id PK, numero, vente_id #ventes.id, utilisateur_id #utilisateurs.id, date_remb, montant, mode,
                statut, motif_annulation, annule_par #utilisateurs.id, date_annulation)

depenses (id PK, libelle, categorie, montant, date_depense, utilisateur_id #utilisateurs.id)

journal_actions (id PK, utilisateur_id #utilisateurs.id [NULL], action, entite, entite_id, details, date_action)
```

### 7.1. Règles de passage MCD → MLD

1. Chaque entité devient une table ; son identifiant devient la clé primaire.
2. Association (1,n) : la clé de l'entité côté (1,1) devient clé étrangère dans la table côté (0,n)/(1,n).
3. Association porteuse (Ligne d'appro, Ligne de vente) : devient une table dont la clé primaire est un identifiant propre (`id`), avec deux clés étrangères (`appro_id`/`produit_id`, `vente_id`/`produit_id`) et les attributs portés.
4. Association (0,1) : clé étrangère nullable (`client_id`, `annule_par`).
5. Les colonnes ajoutées pour la traçabilité et l'audit (statut, motif_annulation, annule_par, date_annulation, `journal_actions`, `image`, `actif`, `updated_at`) ne modifient pas les cardinalités : elles qualifient les entités existantes.

### 7.2. Index et contraintes

- **Unicité** : `utilisateurs.login`, `produits.code`, `ventes.numero`, `approvisionnements.numero`, `remboursements.numero`, `roles.libelle`, `categories.nom`.
- **Index de performance** : `produits(actif, stock)`, `produits(designation)`, `ventes(date_vente)`, `ventes(mode, statut)`, `ventes(client_id)`, `ventes(utilisateur_id)`, `lignes_vente(vente_id)`, `mouvements_stock(produit_id, date_mouvement)`, `remboursements(vente_id)`, `depenses(date_depense)`, `depenses(categorie)`, `journal_actions(date_action)`, etc.
- **Intégrité référentielle** : toutes les clés étrangères sont en `ON UPDATE CASCADE ON DELETE RESTRICT` (sauf `journal_actions.utilisateur_id` en `ON DELETE SET NULL`). `RESTRICT` interdit toute suppression en cascade d'une vente, d'un approvisionnement ou d'un remboursement (RG11), y compris via SQL direct.
- **CHECKS** : `chk_produits_prix (prix_vente >= prix_achat)` (RG2), `chk_ventes_acompte (acompte <= montant_total)`. RG5 (crédit ⇒ client) est contrôlé par l'application car MariaDB 10.11 refuse une contrainte `CHECK` portant sur une colonne participant à une clé étrangère.
- **Champs dérivés maîtrisés** : `produits.stock` est un cache maintenu dans la même transaction que `mouvements_stock` (contrôlé par le test « stock = Σ mouvements ») ; `ventes.montant_total`, `lignes_vente.marge_ligne` et `lignes_vente.prix_achat` sont figés pour l'historique (RG9) ; `ventes.statut` reflète le reste dû (RG7).

### 7.3. Volumétrie et types

| Table | Volume de démonstration | Remarque |
|---|---|---|
| `roles` | 3 | administrateur, gerant, vendeur |
| `utilisateurs` | 3 | 1 par rôle |
| `categories` | 5 | Boissons, Alimentation, Hygiène, Entretien, Quincaillerie |
| `produits` | 41 | 7 en alerte de seuil |
| `fournisseurs` | 5 | |
| `clients` | 10 | 9 débiteurs, 1 soldé |
| `approvisionnements` / `lignes_appro` | 5 / 44 | 5 derniers appros valides |
| `ventes` / `lignes_vente` | 179 / 345 | 35 jours, 3 modes de règlement, 2 ventes annulées |
| `remboursements` | 32 | 31 valides + 1 annulé |
| `mouvements_stock` | 437 | 85 entrées, 345 sorties, 7 ajustements |
| `depenses` | 17 | 2 mois d'exploitation |
| `journal_actions` | 289 | ventes, créations, remboursements, dépenses, annulations… |

Le détail exact est dans `database/seed.sql` et `docs/L3_Jeu_de_donnees.md`.

---

## 8. Architecture de l'application

### 8.1. Vue d'ensemble (MVC)

```
   Navigateur (HTML5/CSS3/JS, Bootstrap local)
        │  HTTP  index.php?page=…&action=…  (GET / POST + jeton _csrf)
        ▼
   public/index.php  ── contrôleur frontal ────────────────────────────────────────
        │  1. amorçage (bootstrap, autoloader, config, session durcie)
        │  2. en-têtes de sécurité
        │  3. vérification CSRF sur tout POST
        │  4. routage (liste blanche page → contrôleur, action → méthode publique)
        │  5. gestion centralisée des erreurs (404, 503, 500)
        ▼
   app/Controllers/*Controller.php   ── validation des droits (requireLogin / requireRole)
        │        │
        │        ▼
        │   app/Models/*.php         ── règles de gestion (RG1…RG11), SQL préparé, transactions
        │        ▼
        │   app/Core/Database.php    ── PDO (ERRMODE_EXCEPTION, EMULATE_PREPARES=false, transaction())
        ▼
   app/Views/* + layouts            ── rendu HTML échappé (helper e())
```

### 8.2. Couches et responsabilités

| Couche | Éléments | Responsabilités |
|---|---|---|
| **Amorçage** | `app/bootstrap.php`, `App\Core\Autoloader`, `Config` | Constantes, autoload PSR-4 maison (`App\` → `app/`), chargement de `config/config.php`, fuseau horaire, session durcie, gestion des erreurs. |
| **Contrôleur frontal** | `public/index.php` | Point d'entrée unique, en-têtes de sécurité, CSRF global, table de routage, pages 404 / 500, journalisation des erreurs techniques. |
| **Contrôleurs** | 15 contrôleurs (`app/Controllers`) | Contrôle des droits (`requireLogin`, `requireRole`), lecture des entrées (`input`, `intInput`), orchestration des modèles, messages flash, redirections, rendu des vues. |
| **Modèles** | 12 modèles (`app/Models`) | Toute la logique métier et SQL : requêtes préparées, règles RG, transactions (`Vente::creer`, `Remboursement::creer`, `Approvisionnement::creer`, `Stock::ajuster`, annulations), journalisation (`Audit::log`). |
| **Services noyau** | `Database`, `Auth`, `Csrf`, `Flash`, `View`, `Paginator`, `Audit`, `helpers.php` | Connexion PDO unique, session et rôles, jeton CSRF, messages éphémères, rendu avec layouts, pagination, journal, 29 helpers (échappement `e()`, URLs, formatage FCFA, dates, badges, liens WhatsApp/SMS, composants de pagination…). |
| **Vues** | `app/Views/**` (27 vues métier + 3 layouts + sprite de 58 icônes, soit 31 fichiers) | HTML échappé, aucune requête SQL (sauf compteurs du layout pour les badges), formulaires avec `Csrf::field()`. |
| **Front-end** | `public/assets/css/*`, `public/assets/js/app.js` | Design system, responsive, Bootstrap local, caisse (panier, crédit, plafond), formulaires dynamiques (appro, ajustement stock, marge), confirmations, graphiques SVG, protection contre les doubles soumissions. |

### 8.3. Flux d'une requête POST (exemple : valider une vente)

1. Le formulaire `#posForm` soumet `POST index.php?page=ventes&action=store` avec `_csrf`, `mode`, `client_id`, `acompte`, `items` (JSON rempli par `app.js` au moment de l'envoi).
2. `public/index.php` vérifie le jeton CSRF (sinon flash + redirection, rien n'est exécuté).
3. `VenteController::store()` exige un utilisateur connecté puis appelle `Vente::creer()`.
4. `Vente::creer()` ouvre une transaction, verrouille les produits (`SELECT … FOR UPDATE`), contrôle RG3, RG5, RG6, insère la vente, les lignes (RG9), décrémente le stock, crée les mouvements `sortie` (RG4), journalise l'action, valide la transaction (ou `ROLLBACK` sur exception).
5. En cas de succès : flash de succès + redirection 302 vers `ventes&action=show&id=…&nouveau=1`. En cas de refus (DomainException) : flash d'erreur + redirection vers la caisse, aucun enregistrement.
6. La page de détail affiche la vente, le client, le reste (RG7) et le bouton d'impression du reçu (layout `print`, ticket 80 mm).

### 8.4. Conventions et organisation

- **Routes** : `index.php?page=<page>&action=<action>` ; la table `$routes` de `public/index.php` est une liste blanche ; les méthodes `private`, `static` ou préfixées `_` ne sont pas routables.
- **Vues** : `View::render($vue, $data, $layout)` avec layouts `app` (barre latérale + topbar), `auth` (connexion) et `print` (impression, sans application JS).
- **Sécurité** : `e()` pour toute sortie, `Csrf::field()` dans chaque formulaire POST, `requireRole()` en tête de chaque action sensible, requêtes préparées uniquement.
- **Erreurs métier** : `DomainException` avec message en français affiché à l'utilisateur (flash) ; les erreurs techniques sont journalisées et masquées en production.
- **Tests** : `tests/test_rg.php` (règles de gestion, modèles) et `tests/test_http.php` (intégration HTTP : rôles, CSRF, RG côté serveur).

---

## 9. Maquettes des principaux écrans

La maquette initiale a fait l'objet d'une **passe de sobriété** avant livraison : palette de gris neutres, un seul bleu d'action (`#0E4EB2`), couleurs vives réservées aux statuts, cartes plates sans ombre, typographie unique Plus Jakarta Sans (polices locales), **barre latérale bleu foncé (`#011F65`) conservée** comme repère de marque et logo « mboté gestion ». Les captures ci-dessous sont celles de l'application finale.

### 9.1. Connexion

![Écran de connexion](captures/01-connexion.png)

Panneau bleu de présentation à gauche, formulaire épuré à droite, comptes de démonstration cliquables, affichage œil du mot de passe, message d'erreur générique.

### 9.2. Tableau de bord (Administrateur / Gérant)

![Tableau de bord](captures/02-tableau-de-bord.png)

4 indicateurs (CA du jour, ventes du jour, crédits en cours, produits en alerte) ; courbe du CA sur 7 jours avec marge brute et bénéfice net du jour en pied de carte ; modes de règlement ; dernières ventes ; carte « À surveiller » regroupant les produits à réapprovisionner et les crédits clients. L'objectif mensuel est affiché dans la jauge « Objectif du mois » de la barre latérale.

### 9.3. Caisse (point de vente)

![Caisse — grille produits](captures/05-caisse.png)

Grille de produits avec photos réelles sur vignette neutre, prix de vente et stock restant affichés sous chaque produit, catégories, recherche nom / code / code-barres, bouton Scanner, mention « Caisse ouverte » et nombre de produits disponibles.

![Caisse — panier avec mode espèces](captures/06-caisse-panier.png)

Panier à droite : quantités, total, mode de règlement, validation.

![Caisse — vente à crédit avec client et acompte](captures/07-caisse-credit.png)

Mode Crédit : client obligatoire (RG5), dette / plafond / disponible, autorisation de crédit calculée (RG6), acompte et reste (RG7).

![Caisse — plafond de crédit dépassé](captures/08-caisse-plafond-depasse.png)

Refus visuel RG6 : message rouge avec reste à crédit et disponible, bouton de validation désactivé (le serveur refusera aussi).

### 9.4. Détail d'une vente et reçu

![Détail d'une vente au comptant](captures/11-vente-comptant.png)

![Détail d'une vente à crédit](captures/12-vente-credit.png)

### 9.5. Fiche client et remboursements

![Fiche client](captures/19-client-fiche.png)

![Remboursements](captures/20-remboursements.png)

### 9.6. Stock et rapports

![Mouvements de stock](captures/23-stock.png)

![Rapports & statistiques](captures/25-rapports.png)

![Rapport imprimable A4](captures/26-rapport-impression.png)

### 9.7. Responsive (tablette et smartphone)

| Mobile — connexion / tableau de bord | Mobile — menu | Mobile — caisse |
|---|---|---|
| ![Tableau de bord mobile](captures/03-tableau-de-bord-mobile.png) | ![Menu mobile](captures/04-menu-mobile.png) | ![Caisse mobile](captures/09-caisse-mobile.png) |

![Caisse sur tablette](captures/10-caisse-tablette.png)

Sur mobile et tablette, le panier passe **au-dessus** du catalogue pour rester visible sans défilement ; le menu latéral devient un tiroir.

> Toutes les captures (29) sont dans `docs/captures/` et commentées dans le manuel `docs/L4_Manuel_utilisation.md`.

---

## 10. Choix de conception

| Sujet | Décision | Justification |
|---|---|---|
| **Montants** | Entiers `INT UNSIGNED` en FCFA, aucun type décimal | RG1 : le franc CFA ne comporte pas de décimales ; évite les erreurs d'arrondi. |
| **Reste dû / dette** | Jamais stockés : recalculés | RG7 : une seule source de vérité (ventes + remboursements valides) ; pas de désynchronisation possible. |
| **Prix d'achat historique** | Copié dans `lignes_vente` à la vente (`prix_achat`, `prix_vente`, `marge_ligne`) | RG9 : la marge reste exacte même si le prix d'achat du produit change plus tard. |
| **Stock** | Cache `produits.stock` + historique exhaustif `mouvements_stock` (quantités signées) | Lecture rapide du stock + traçabilité complète (RG4) + audit « stock = Σ mouvements » testé. |
| **Concurrence** | Verrou `SELECT … FOR UPDATE` sur les produits dans la transaction de vente ; transactions pour ventes, remboursements, appros, ajustements, annulations | RG3/RG6 fiables même avec deux caissiers simultanés ; ROLLBACK automatique sur toute erreur. |
| **RG5 (crédit ⇒ client)** | Contrôle applicatif | MariaDB 10.11 refuse un `CHECK` sur une colonne participant à une clé étrangère ; RG5 est vérifié par `Vente::creer` et par les tests. |
| **RG11 (pas de suppression)** | Statuts `annulee`/`annule`, motif, auteur, date ; clés étrangères `ON DELETE RESTRICT` (y compris lignes de vente et d'appro) ; aucun écran de suppression pour ventes/appros/remboursements | Conservation de l'historique et du chiffre d'affaires annulé ; impossibilité de suppression même par SQL direct. |
| **Annulation d'une vente** | Refusée si des remboursements valides existent | Évite un stock de remboursements orphelins ; l'administrateur peut d'abord annuler les remboursements. |
| **Annulation d'un appro** | Refusée si le stock actuel est inférieur à la quantité entrée | Empêche un stock négatif. |
| **Annulation d'un remboursement** | La vente `soldee` redevient `validee` (reste recalculé) | Cohérence RG7. |
| **Produits** | Désactivation (`actif = 0`) au lieu de la suppression ; stock modifiable uniquement par ajustement motivé ; stock initial à la création tracé par un mouvement `entree` | Conserve l'historique des ventes et des mouvements. |
| **Catégories et produits** | Suppression d'une catégorie autorisée uniquement si aucun produit ne s'y rattache ; un produit n'est jamais supprimé, seulement désactivé (`actif = 0`) | Protège l'intégrité historique (les lignes de vente et mouvements référencent les produits). |
| **Dépenses** | Création / modification par admin ou gérant ; **suppression réservée à l'administrateur** et journalisée | Une dépense n'est pas un document commercial soumis à RG11, mais sa suppression reste tracée. Catégories fixes (8) pour la simplicité. |
| **Rôles** | `roles.libelle` en minuscules (`administrateur`, `gerant`, `vendeur`) | Clé technique stable ; le libellé affiché est dans `description` (`role_label()`). |
| **Paramètres boutique** | Fichier `config/boutique.json` éditable depuis l'application | Évite une 15e table non prévue au MLD validé (14 tables). |
| **Numérotation** | `V-0001`, `A-0001`, `R-0001` générée après insertion à partir de l'id | Numéros lisibles et uniques sans risque de collision. |
| **Code-barres** | Champ de recherche caisse + douchette USB (saisie + Entrée) | Aucune bibliothèque : compatible avec tout lecteur se comportant comme un clavier. |
| **Graphiques** | SVG générés en PHP (rapports, tableau de bord) et en JS | Zéro dépendance, impression nette, léger. |
| **Impression / PDF** | Feuille `print.css` + `window.print()` : ticket 80 mm (reçus), A4 (rapports) | « Export PDF » = impression navigateur vers PDF : aucune bibliothèque PDF nécessaire. |
| **Ventes à crédit soldées d'emblée** | Si acompte = total, la vente est créée avec statut `soldee` | Cohérence RG7 (reste 0 ⇔ soldée). |
| **Images produits** | 41 photos libres dans `public/assets/img/produits/` ; téléversement possible (JPG/PNG/WebP ≤ 2 Mo) ; vignette de repli avec initiale | Illustre la caisse de façon réaliste sans dépendance externe. |

---

## 11. Traçabilité des exigences

| Exigence du sujet | Réalisation | Vérification |
|---|---|---|
| Module 1 — Auth & utilisateurs | `AuthController`, `UtilisateurController`, `Auth`, `Utilisateur`, vue `utilisateurs/index` | `test_http.php` : connexion des 3 rôles, mauvais mot de passe, accès refusés |
| Module 2 — Produits & catégories | `ProduitController`, `CategorieController`, `Produit`, `Categorie`, vues `produits/*`, `categories/*` | `test_rg.php` : RG2, RG4 (stock initial), `test_http.php` |
| Module 3 — Fournisseurs & appros | `FournisseurController`, `ApprovisionnementController`, `Approvisionnement`, vues `fournisseurs/*`, `approvisionnements/*` | `test_rg.php` : RG11 appro, RG2 |
| Module 4 — Stocks | `StockController`, `Stock`, `mouvements_stock`, vue `stock/index` | `test_rg.php` : RG4, stock = Σ mouvements |
| Module 5 — Ventes | `VenteController`, `Vente`, vues `ventes/*`, `app.js` | `test_rg.php` : RG3, RG9 ; `test_http.php` : RG3, RG5, RG6 côté serveur, annulation, export |
| Module 6 — Clients & crédits | `ClientController`, `Client`, vues `clients/*` | `test_rg.php` : RG6, RG7, dette, débiteurs triés |
| Module 7 — Remboursements | `RemboursementController`, `Remboursement`, vues `remboursements/*` | `test_rg.php` : RG7, RG8, RG11 remboursement ; `test_http.php` : RG8 serveur |
| Module 8 — Dépenses | `DepenseController`, `Depense`, vue `depenses/index` | `test_rg.php` : RG10 |
| Module 9 — Marges, rapports, tableau de bord | `DashboardController`, `RapportController`, `Rapport`, vues `dashboard/index`, `rapports/index`, `rapports/imprimer` | `test_rg.php` : RG9, RG10, séries, top produits, modes, clients endettés |
| RG1 à RG11 | Voir § 7 du README | `test_rg.php` (160 tests) et `test_http.php` (119 tests) |
| Exigences non fonctionnelles | Français, responsive, sécurité, transactions, pagination, code commenté | Revue de code, tests HTTP, captures mobile / tablette |
| Bonus | Rappels WhatsApp/SMS, export CSV, code-barres, journal des actions | `test_rg.php` (BONUS-1 à 6), `test_http.php` (ADM-10 à 14) |

---

*Document rédigé dans le cadre du projet PW2 — Mboté Gestion, IBanT, 2026-2027.*
