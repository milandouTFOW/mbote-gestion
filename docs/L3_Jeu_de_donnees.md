# Livrable L3 — Base de données et jeu de démonstration

## Mboté Gestion — description du schéma et des données livrées

Ce document accompagne les trois fichiers du dossier `database/` :

| Fichier | Rôle |
|---|---|
| `database/schema.sql` | Création de la base `mbote_gestion` et des **14 tables** InnoDB (`utf8mb4_unicode_ci`), index, contraintes `CHECK`, clés étrangères. Script **idempotent** : il supprime puis recrée les tables. |
| `database/seed.sql` | Jeu de démonstration **prêt à importer** (données du 28/12/2026). |
| `database/seed.php` | Générateur du jeu de démonstration : recalcule `seed.sql` avec des dates **relatives au jour de génération** et de nouveaux mots de passe hachés. |

> Les chiffres de ce document sont ceux du fichier `database/seed.sql` **livré** (généré le 28/12/2026, période du 24/11/2026 au 28/12/2026). Si vous régénérez le seed avec `seed.php`, les volumes restent du même ordre mais les montants exacts et les dates changent : c'est normal.

---

## Sommaire

1. [Import de la base](#1-import-de-la-base)
2. [Régénération du jeu de données](#2-régénération-du-jeu-de-données)
3. [Vue d'ensemble des volumes](#3-vue-densemble-des-volumes)
4. [Comptes de démonstration](#4-comptes-de-démonstration)
5. [Catégories et produits](#5-catégories-et-produits)
6. [Fournisseurs et approvisionnements](#6-fournisseurs-et-approvisionnements)
7. [Clients et crédits](#7-clients-et-crédits)
8. [Ventes, remboursements et créances](#8-ventes-remboursements-et-créances)
9. [Dépenses, marges et bénéfice](#9-dépenses-marges-et-bénéfice)
10. [Stock et alertes](#10-stock-et-alertes)
11. [Journal des actions](#11-journal-des-actions)
12. [Indicateurs du tableau de bord](#12-indicateurs-du-tableau-de-bord)
13. [Requêtes de contrôle utiles](#13-requêtes-de-contrôle-utiles)

---

## 1. Import de la base

### 1.1. Par phpMyAdmin

1. Démarrer **Apache** et **MySQL** dans XAMPP.
2. Ouvrir <http://localhost/phpmyadmin>.
3. Onglet **Importer** → fichier `database/schema.sql` → **Importer** (crée la base `mbote_gestion` et les 14 tables vides).
4. Onglet **Importer** → fichier `database/seed.sql` → **Importer** (charge le jeu de démonstration ; le script vide d'abord les tables).

### 1.2. En ligne de commande (PowerShell)

```powershell
cd C:\xampp\htdocs\mbote-gestion
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source database/schema.sql"
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source database/seed.sql"
```

> `seed.sql` contient `SET FOREIGN_KEY_CHECKS = 0`, des `TRUNCATE` puis des `INSERT` : il peut être réimporté autant de fois que nécessaire sans repasser par `schema.sql`. **Réimportez-le après chaque exécution des tests** (`test_rg.php`, `test_http.php`).

### 1.3. Vérification rapide

```powershell
C:\xampp\mysql\bin\mysql.exe -u root mbote_gestion -e "SELECT COUNT(*) AS ventes FROM ventes; SELECT COUNT(*) AS produits FROM produits; SELECT COUNT(*) AS clients FROM clients;"
```

Résultat attendu sur le seed livré : `ventes = 179`, `produits = 41`, `clients = 10`.

---

## 2. Régénération du jeu de données

Pour présenter le projet à une autre date (les ventes « du jour » doivent correspondre à la date de démonstration) :

```powershell
cd C:\xampp\htdocs\mbote-gestion
C:\xampp\php\php.exe database\seed.php
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source database\seed.sql"
```

Ce que fait `seed.php` :

- **données fixes** : 3 rôles, 3 utilisateurs (mots de passe hachés par `password_hash`), 5 catégories, 41 produits avec prix, seuils, stock initial et photo, 5 fournisseurs, 10 clients avec plafonds ;
- **données datées** : 5 approvisionnements, 179 ventes réparties sur **35 jours glissants** (J−34 à aujourd'hui), 1 à 3 lignes par vente, remboursements, 2 ventes annulées, 1 remboursement annulé, ajustements de stock, 17 dépenses, journal des actions ;
- les dates d'aujourd'hui sont réparties entre l'ouverture et l'heure d'exécution (aucune vente dans le futur) ;
- les stocks, les statuts (`validee` / `soldee`), les restes dus et les numéros (`V-xxxx`, `R-xxxx`, `A-xxxx`) sont calculés par simulation des ventes et des remboursements ;
- le script réécrit entièrement `database/seed.sql`.

> `seed.php` n'utilise que PHP en ligne de commande et PDO vers **aucune** base : il produit un fichier SQL autonome, sans dépendance à MySQL pour le générer. Les montants et numéros peuvent différer d'une génération à l'autre ; les volumes (41 produits, 10 clients, 179 ventes, 5 appros, 17 dépenses) sont conservés.

---

## 3. Vue d'ensemble des volumes

| Table | Lignes (seed livré) | Contenu |
|---|---:|---|
| `roles` | 3 | administrateur, gerant, vendeur |
| `utilisateurs` | 3 | 1 compte par rôle |
| `categories` | 5 | Boissons, Alimentation, Hygiène, Entretien, Quincaillerie |
| `produits` | 41 | dont 7 sous le seuil d'alerte |
| `fournisseurs` | 5 | |
| `clients` | 10 | dont 9 avec une dette en cours |
| `approvisionnements` | 5 | A-0001 à A-0005, tous `valide` |
| `lignes_appro` | 44 | 5 à 12 lignes par appro |
| `ventes` | 179 | 177 valides (89 espèces, 44 mobile, 44 crédit) + 2 annulées |
| `lignes_vente` | 345 | prix d'achat, prix de vente et marge figés |
| `mouvements_stock` | 437 | 85 entrées, 345 sorties, 7 ajustements |
| `remboursements` | 32 | 31 valides (19 espèces, 12 mobile) + 1 annulé |
| `depenses` | 17 | sur 2 mois (novembre et décembre 2026) |
| `journal_actions` | 289 | traçabilité des opérations |
| **Total** | **1 024** | |

---

## 4. Comptes de démonstration

| Id | Nom | Identifiant | Mot de passe | Rôle | Mot de passe en base |
|---:|---|---|---|---|---|
| 1 | Pavel Ndinga | `admin` | `admin123` | Administrateur | hash bcrypt (`$2y$…`) |
| 2 | Mireille Bakala | `gerant` | `gerant123` | Gérant | hash bcrypt |
| 3 | Prince Samba | `vendeur` | `vendeur123` | Vendeur / Caissier | hash bcrypt |

Les mots de passe ne figurent **jamais en clair** dans `seed.sql` : seuls les hashes générés par `password_hash('…', PASSWORD_DEFAULT)` y sont écrits. La vérification se fait par `password_verify`.

---

## 5. Catégories et produits

### 5.1. Catégories

| Id | Nom | Description |
|---:|---|---|
| 1 | Boissons | Bières, sodas, eaux minérales et jus. |
| 2 | Alimentation | Produits de première nécessité et épicerie. |
| 3 | Hygiène | Soins du corps, hygiène bucco-dentaire et papier. |
| 4 | Entretien | Détergents, désinfectants et produits ménagers. |
| 5 | Quincaillerie | Matériaux de construction, éclairage et petites fournitures. |

### 5.2. Produits (41)

Tous les montants sont en **FCFA entiers** (RG1). La colonne « Marge » est `prix_vente − prix_achat` (RG2 : elle est toujours positive ou nulle). « Alerte » = `stock ≤ seuil_alerte`.

| Code | Désignation | Catégorie | Unité | Prix achat | Prix vente | Marge | Stock | Seuil | Alerte |
|---|---|---|---|---:|---:|---:|---:|---:|---|
| PRD-001 | Bière Mutzig 33 cl | Boissons | pièce | 550 | 700 | 150 | 115 | 12 | |
| PRD-002 | Coca-Cola 1,5 L | Boissons | pièce | 900 | 1 200 | 300 | 72 | 8 | |
| PRD-003 | Fanta Orange 1,5 L | Boissons | pièce | 900 | 1 200 | 300 | 62 | 8 | |
| PRD-004 | Jus d'orange 1 L | Boissons | bouteille | 1 100 | 1 500 | 400 | 41 | 6 | |
| PRD-005 | Eau minérale Mayi 1,5 L | Boissons | pièce | 350 | 500 | 150 | 131 | 12 | |
| PRD-006 | Bière Primus 66 cl | Boissons | pièce | 650 | 850 | 200 | 119 | 12 | |
| PRD-007 | Boisson énergétique 250 ml | Boissons | canette | 700 | 1 000 | 300 | 57 | 8 | |
| PRD-008 | Biscuits secs 200 g | Alimentation | paquet | 500 | 750 | 250 | 65 | 8 | |
| PRD-009 | Café soluble 50 g | Alimentation | pot | 1 500 | 2 000 | 500 | 40 | 6 | |
| PRD-010 | Farine de blé 1 kg | Alimentation | paquet | 800 | 1 100 | 300 | 66 | 8 | |
| PRD-011 | Haricots rouges 1 kg | Alimentation | paquet | 1 300 | 1 800 | 500 | 38 | 6 | |
| PRD-012 | Huile de palme 1 L | Alimentation | bouteille | 1 500 | 2 000 | 500 | 67 | 8 | |
| PRD-013 | Huile végétale 1 L | Alimentation | bouteille | 1 700 | 2 200 | 500 | 93 | 8 | |
| PRD-014 | Lait Candia 1 L | Alimentation | brique | 800 | 1 050 | 250 | 100 | 8 | |
| PRD-015 | Lait en poudre 400 g | Alimentation | boîte | 2 500 | 3 200 | 700 | 38 | 6 | |
| PRD-016 | Pain de mie | Alimentation | paquet | 900 | 1 300 | 400 | 19 | 6 | |
| PRD-017 | Riz local 1 kg | Alimentation | sac | 700 | 1 000 | 300 | 150 | 12 | |
| PRD-018 | Riz parfumé 5 kg | Alimentation | sac | 5 500 | 7 000 | 1 500 | 42 | 5 | |
| PRD-019 | Sardines 125 g | Alimentation | boîte | 650 | 900 | 250 | 66 | 8 | |
| PRD-020 | Sel de cuisine 1 kg | Alimentation | paquet | 250 | 400 | 150 | 2 | 10 | **oui** |
| PRD-021 | Spaghetti 500 g | Alimentation | paquet | 450 | 650 | 200 | 100 | 10 | |
| PRD-022 | Sucre en poudre 1 kg | Alimentation | paquet | 750 | 1 000 | 250 | 140 | 10 | |
| PRD-023 | Thé 25 sachets | Alimentation | boîte | 900 | 1 300 | 400 | 2 | 8 | **oui** |
| PRD-024 | Tomate concentrée 70 g | Alimentation | boîte | 200 | 300 | 100 | 88 | 12 | |
| PRD-025 | Crème Nivea 150 ml | Hygiène | pot | 2 500 | 3 300 | 800 | 35 | 5 | |
| PRD-026 | Dentifrice 75 ml | Hygiène | tube | 900 | 1 300 | 400 | 58 | 8 | |
| PRD-027 | Gel douche 250 ml | Hygiène | flacon | 1 200 | 1 800 | 600 | 41 | 6 | |
| PRD-028 | Papier hygiénique x4 | Hygiène | paquet | 1 300 | 1 900 | 600 | 30 | 6 | |
| PRD-029 | Savon de toilette 150 g | Hygiène | pièce | 400 | 600 | 200 | 132 | 12 | |
| PRD-030 | Shampoing 400 ml | Hygiène | flacon | 2 200 | 3 000 | 800 | 42 | 5 | |
| PRD-031 | Détergent Omo 500 g | Entretien | paquet | 1 300 | 1 800 | 500 | 77 | 8 | |
| PRD-032 | Insecticide 400 ml | Entretien | bombe | 2 000 | 2 800 | 800 | 44 | 6 | |
| PRD-033 | Eau de Javel 1 L | Entretien | bouteille | 500 | 800 | 300 | 73 | 10 | |
| PRD-034 | Liquide vaisselle 500 ml | Entretien | flacon | 1 000 | 1 500 | 500 | 41 | 8 | |
| PRD-035 | Savon de ménage | Entretien | pièce | 300 | 500 | 200 | 2 | 10 | **oui** |
| PRD-036 | Allumettes (paquet de 10 boîtes) | Quincaillerie | paquet | 50 | 100 | 50 | 4 | 15 | **oui** |
| PRD-037 | Ampoule LED 9 W | Quincaillerie | pièce | 1 000 | 1 500 | 500 | 2 | 8 | **oui** |
| PRD-038 | Bougie | Quincaillerie | pièce | 150 | 250 | 100 | 2 | 12 | **oui** |
| PRD-039 | Ciment 50 kg | Quincaillerie | sac | 6 500 | 7 500 | 1 000 | 33 | 6 | |
| PRD-040 | Clous 5 cm (sachet) | Quincaillerie | sachet | 300 | 500 | 200 | 64 | 10 | |
| PRD-041 | Piles LR6 (lot de 4) | Quincaillerie | blister | 900 | 1 400 | 500 | 2 | 6 | **oui** |

**Photos** : chaque produit possède une photo réelle dans `public/assets/img/produits/` (41 fichiers `.jpg`, un par produit, ex. `coca-cola-1l5.jpg`). Voir `docs/CREDITS_IMAGES.md`.

---

## 6. Fournisseurs et approvisionnements

### 6.1. Fournisseurs

| Id | Nom | Téléphone | Adresse |
|---:|---|---|---|
| 1 | La Congolaise de Distribution (LCD) | +242 06 555 01 01 | Avenue de la Paix, Bacongo |
| 2 | Éts Mavoungou & Fils | +242 06 555 02 02 | Marché Total, Bacongo |
| 3 | Brasseries du Congo (Bralico) | +242 06 555 03 03 | Route de l'OUA, Brazzaville |
| 4 | SOTEXCO Import | +242 06 555 04 04 | Zone portuaire, Brazzaville |
| 5 | Quincaillerie du Marché | +242 06 555 05 05 | Avenue Matsoua, Moungali |

### 6.2. Approvisionnements

| Numéro | Date | Montant total (FCFA) | Statut | Lignes |
|---|---|---:|---|---:|
| A-0001 | 26/11/2026 | 185 400 | valide | 10 |
| A-0002 | 03/12/2026 | 612 000 | valide | 12 |
| A-0003 | 10/12/2026 | 343 800 | valide | 10 |
| A-0004 | 17/12/2026 | 75 800 | valide | 5 |
| A-0005 | 24/12/2026 | 225 000 | valide | 7 |
| **Total** | | **1 442 000** | | **44** |

Chaque ligne d'approvisionnement (`lignes_appro`) porte le produit, la quantité et le prix d'achat unitaire ; la validation a créé un mouvement `entree` par ligne et mis à jour le stock et le prix d'achat du produit.

---

## 7. Clients et crédits

| Id | Client | Téléphone | Quartier | Plafond (FCFA) | Dette au 28/12 (FCFA) | Crédit disponible |
|---:|---|---|---|---:|---:|---:|
| 1 | Mme Sylvie Ondongo | +242 06 412 01 01 | Bacongo | 50 000 | 900 | 49 100 |
| 2 | M. Jean-Claude Moukoko | +242 06 412 02 02 | Bacongo | 80 000 | 7 600 | 72 400 |
| 3 | Mme Antoinette Loubaki | +242 06 412 03 03 | Moungali | 40 000 | 0 | 40 000 |
| 4 | M. Destin Okemba | +242 06 412 04 04 | Poto-Poto | 60 000 | 7 200 | 52 800 |
| 5 | Mme Grâce Nkounkou | +242 06 412 05 05 | Makélékélé | 30 000 | 1 100 | 28 900 |
| 6 | M. Pascal Bantsimba | +242 06 412 06 06 | Bacongo | 100 000 | 6 600 | 93 400 |
| 7 | Mme Chantal Mavoungou | +242 06 412 07 07 | Moungali | 45 000 | 11 450 | 33 550 |
| 8 | M. Rodrigue Ibara | +242 06 412 08 08 | Talangaï | 35 000 | 700 | 34 300 |
| 9 | Mme Léonie Kimbembé | +242 06 412 09 09 | Poto-Poto | 25 000 | 9 500 | 15 500 |
| 10 | M. Franck Malonga | +242 06 412 10 10 | Ouenzé | 70 000 | 17 000 | 53 000 |
| | **Total** | | | **535 000** | **62 050** | **472 950** |

- **9 clients sur 10** ont une dette en cours ; **Mme Antoinette Loubaki** a tout remboursé (dette 0).
- La dette n'est **pas stockée** en base : c'est la somme, pour chaque vente à crédit non annulée, de `montant_total − acompte − Σ remboursements valides` (RG7). Elle est donc toujours cohérente.
- Les numéros de téléphone au format international (+242…) permettent les liens `wa.me` (WhatsApp) et `sms:` des rappels de dette.

---

## 8. Ventes, remboursements et créances

### 8.1. Ventes par statut et par mode

| Statut | Mode | Nombre | Montant total (FCFA) | Acomptes (FCFA) |
|---|---|---:|---:|---:|
| `validee` | espèces | 89 | 593 850 | 0 |
| `validee` | mobile | 44 | 256 950 | 0 |
| `validee` | crédit (en cours) | 17 | 92 050 | 13 700 |
| `soldee` | crédit (soldé) | 27 | 169 750 | 73 000 |
| `annulee` | espèces | 1 | 5 300 | 0 |
| `annulee` | mobile | 1 | 18 000 | 0 |
| **Total** | | **179** | **1 135 900** | **86 700** |

**Chiffre d'affaires retenu (ventes non annulées)** : 1 112 600 FCFA sur **177 ventes**, soit un panier moyen de **6 286 FCFA**.
Répartition : espèces 593 850 (53,4 %), Mobile Money 256 950 (23,1 %), crédit 261 800 (23,5 %).

### 8.2. Ventes à crédit

| Indicateur | Montant (FCFA) |
|---|---:|
| Montant total des 44 ventes à crédit non annulées | 261 800 |
| Acomptes versés à la vente | 86 700 |
| Crédit initial accordé (total − acompte) | 175 100 |
| Remboursements valides encaissés | 113 050 |
| **Créances en cours (reste dû)** | **62 050** |
| Nombre de ventes à crédit encore ouvertes | 17 |
| Nombre de ventes à crédit soldées | 27 |

### 8.3. Remboursements

| Statut | Mode | Nombre | Montant (FCFA) |
|---|---|---:|---:|
| `valide` | espèces | 19 | 71 700 |
| `valide` | mobile | 12 | 41 350 |
| `annule` | espèces | 1 | 1 000 |
| **Total** | | **32** | **114 050** |

Le remboursement annulé porte le numéro **R-0032** (1 000 FCFA, motif « Erreur de saisie du montant », annulé par l'administrateur Pavel Ndinga) : il ne compte ni dans les remboursements valides ni dans la dette du client (RG7, RG11).

### 8.4. Annulations de ventes (RG11)

| Numéro | Date | Mode | Montant (FCFA) | Motif d'annulation | Annulée par |
|---|---|---|---:|---|---|
| V-0036 | 30/11/2026 | espèces | 5 300 | Erreur de saisie sur le mode de règlement | Pavel Ndinga (admin) |
| V-0099 | 13/12/2026 | mobile | 18 000 | Le client a annulé avant la remise du ticket | Pavel Ndinga (admin) |

Ces deux ventes restent consultables dans l'historique avec le statut **Annulée** ; leur stock a été restitué par un mouvement d'ajustement motivé ; elles sont exclues du chiffre d'affaires, des marges et des rapports.

### 8.5. Ventes par catégorie (ventes non annulées)

| Catégorie | Quantité vendue | CA (FCFA) | Marge (FCFA) | Taux de marge |
|---|---:|---:|---:|---:|
| Alimentation | 305 | 443 650 | 116 150 | 26,2 % |
| Boissons | 264 | 225 050 | 58 050 | 25,8 % |
| Quincaillerie | 109 | 176 900 | 35 500 | 20,1 % |
| Hygiène | 100 | 139 700 | 43 000 | 30,8 % |
| Entretien | 87 | 127 300 | 39 500 | 31,0 % |
| **Total** | **865** | **1 112 600** | **292 200** | **26,3 %** |

### 8.6. Top 5 produits

**Par quantité vendue**

| Code | Produit | Quantité | Marge (FCFA) |
|---|---|---:|---:|
| PRD-005 | Eau minérale Mayi 1,5 L | 85 | 12 750 |
| PRD-002 | Coca-Cola 1,5 L | 48 | 14 400 |
| PRD-017 | Riz local 1 kg | 46 | 13 800 |
| PRD-001 | Bière Mutzig 33 cl | 44 | 6 600 |
| PRD-006 | Bière Primus 66 cl | 37 | 7 400 |

**Par marge dégagée**

| Code | Produit | Quantité | Marge (FCFA) |
|---|---|---:|---:|
| PRD-018 | Riz parfumé 5 kg | 14 | 21 000 |
| PRD-039 | Ciment 50 kg | 17 | 17 000 |
| PRD-002 | Coca-Cola 1,5 L | 48 | 14 400 |
| PRD-028 | Papier hygiénique x4 | 24 | 14 400 |
| PRD-016 | Pain de mie | 35 | 14 000 |

### 8.7. Ventes par vendeur

Toutes les ventes du seed ont été enregistrées par **Prince Samba** (`vendeur`, id 3) : 177 ventes valides, 1 112 600 FCFA. L'écran « Mes ventes » du vendeur affiche donc tout l'historique, tandis que l'administrateur ou le gérant qui crée une vente y voit aussi la sienne.

---

## 9. Dépenses, marges et bénéfice

### 9.1. Dépenses par catégorie

| Catégorie | Nombre | Montant (FCFA) |
|---|---:|---:|
| Salaires | 3 | 200 000 |
| Loyer | 2 | 130 000 |
| Électricité & eau | 2 | 42 000 |
| Transport | 3 | 25 000 |
| Fournitures | 2 | 13 000 |
| Télécommunications | 2 | 13 000 |
| Entretien | 2 | 10 000 |
| Autres | 1 | 6 000 |
| **Total** | **17** | **439 000** |

### 9.2. Détail des 17 dépenses

| # | Date | Libellé | Catégorie | Montant (FCFA) | Saisie par |
|---:|---|---|---|---:|---|
| 1 | 25/11/2026 | Loyer de la boutique — mois précédent | Loyer | 70 000 | admin |
| 2 | 26/11/2026 | Salaires du personnel — mois précédent | Salaires | 150 000 | admin |
| 3 | 29/11/2026 | Facture d'électricité et d'eau — mois précédent | Électricité & eau | 24 000 | gerant |
| 4 | 30/11/2026 | Transport de marchandises — mois précédent | Transport | 12 000 | gerant |
| 5 | 06/12/2026 | Loyer de la boutique — mois en cours | Loyer | 60 000 | admin |
| 6 | 07/12/2026 | Avance sur salaire — caissier | Salaires | 25 000 | admin |
| 7 | 08/12/2026 | Facture d'électricité et d'eau | Électricité & eau | 18 000 | gerant |
| 8 | 10/12/2026 | Carburant pour livraison de marchandises | Transport | 8 000 | gerant |
| 9 | 12/12/2026 | Cartons, sachets et rouleaux de caisse | Fournitures | 9 000 | gerant |
| 10 | 14/12/2026 | Produits d'entretien pour la boutique | Entretien | 6 000 | gerant |
| 11 | 16/12/2026 | Crédit de communication et forfait internet | Télécommunications | 8 000 | gerant |
| 12 | 18/12/2026 | Avance sur salaire — gérant | Salaires | 25 000 | admin |
| 13 | 19/12/2026 | Taxe municipale d'occupation du local | Autres | 6 000 | admin |
| 14 | 21/12/2026 | Frais de déplacement fournisseur | Transport | 5 000 | gerant |
| 15 | 23/12/2026 | Rechargement forfait data | Télécommunications | 5 000 | gerant |
| 16 | 25/12/2026 | Fournitures de bureau (cahier de caisse) | Fournitures | 4 000 | gerant |
| 17 | 27/12/2026 | Réparation d'une étagère | Entretien | 4 000 | gerant |

### 9.3. Marge et bénéfice net (RG9, RG10)

| Période | Marge brute (Σ `marge_ligne`) | Dépenses | Bénéfice net = marge − dépenses | Ventes | CA |
|---|---:|---:|---:|---:|---:|
| **35 jours du seed** (24/11 → 28/12) | 292 200 | 439 000 | **−146 800** | 177 | 1 112 600 |
| **Mois en cours** (01/12 → 28/12) | 233 400 | 183 000 | **+50 400** | 142 | 890 450 |

**Comment lire le bénéfice négatif sur 35 jours ?** Le seed démarre le 24/11, mais les charges du mois précédent (loyer 70 000, salaires 150 000, électricité 24 000, transport 12 000) sont enregistrées fin novembre : les 7 premiers jours de ventes ne peuvent pas les couvrir. L'application affiche donc honnêtement une perte sur cette fenêtre, et un bénéfice positif sur le mois de décembre. C'est aussi une démonstration du calcul **RG10** : le bénéfice n'est jamais saisi, il est toujours recalculé comme `Σ marges − Σ dépenses` de la période filtrée.

Les rapports permettent de choisir n'importe quelle période (raccourcis 7 jours, 30 jours, mois en cours).

---

## 10. Stock et alertes

| Indicateur | Valeur |
|---|---:|
| Unités en stock (41 produits actifs) | 2 395 |
| Valeur du stock au prix d'achat | 2 463 550 FCFA |
| Valeur potentielle au prix de vente | 3 320 100 FCFA |
| Marge potentielle (si tout est vendu) | 856 550 FCFA |
| Produits en alerte (`stock ≤ seuil`) | 7 |

### 10.1. Mouvements de stock (RG4)

| Type | Nombre | Somme des quantités signées |
|---|---:|---:|
| `entree` | 85 | +3 259 |
| `sortie` | 345 | −875 |
| `ajustement` | 7 | +11 |
| **Total** | **437** | |

Chaque ligne de vente a créé une sortie (345 lignes = 345 sorties), chaque ligne d'appro une entrée, et des ajustements motivés (inventaire, casse…) complètent l'historique. Pour chaque produit : `stock initial + Σ entrées + Σ ajustements − Σ sorties = stock actuel` (vérifié par `tests/test_rg.php`).

### 10.2. Produits en alerte de seuil

| Code | Produit | Stock | Seuil |
|---|---|---:|---:|
| PRD-020 | Sel de cuisine 1 kg | 2 | 10 |
| PRD-023 | Thé 25 sachets | 2 | 8 |
| PRD-035 | Savon de ménage | 2 | 10 |
| PRD-037 | Ampoule LED 9 W | 2 | 8 |
| PRD-038 | Bougie | 2 | 12 |
| PRD-041 | Piles LR6 (lot de 4) | 2 | 6 |
| PRD-036 | Allumettes (paquet de 10 boîtes) | 4 | 15 |

Ces produits déclenchent la cloche et le badge rouge de la barre latérale (« Mouvements de stock ») ainsi que le bloc « Produits à réapprovisionner » de la carte « À surveiller » du tableau de bord.

---

## 11. Journal des actions

| Action | Nombre | Exemple |
|---|---:|---|
| `vente` | 179 | « Vente V-0179 — 8 500 FCFA (espèces) » |
| `creation` | 51 | Création de produits, clients, fournisseurs, dépenses… |
| `remboursement` | 31 | « Remboursement R-0031 sur V-0118 — 5 000 FCFA » |
| `depense` | 17 | Saisie d'une dépense |
| `approvisionnement` | 5 | « Approvisionnement A-0005 — 225 000 FCFA » |
| `annulation` | 3 | V-0036, V-0099, R-0032 |
| `ajustement` | 2 | Ajustements de stock motivés |
| `modification` | 1 | Modification d'une fiche |
| **Total** | **289** | |

À l'usage, le journal enregistre en plus les **connexions** (`connexion`), les **connexions échouées** (`connexion_echouee`), les **déconnexions** (`deconnexion`), les **suppressions** (`suppression`, ex. dépense ou catégorie supprimée par l'admin) et les **exports** (`export`). Le seed ne contient pas ces événements de session.

Le journal est consultable uniquement par l'**Administrateur** (écran « Journal des actions »), avec filtres par utilisateur, action, entité, période et recherche plein texte.

---

## 12. Indicateurs du tableau de bord

Ces valeurs correspondent à l'affichage du tableau de bord et des rapports sur le seed livré, à la date du **lundi 28 décembre 2026**.

### 12.1. Aujourd'hui (28/12/2026)

| Indicateur | Valeur |
|---|---:|
| Ventes du jour | 8 |
| Chiffre d'affaires du jour | 48 500 FCFA |
| Ventes à crédit du jour | 0 FCFA |

### 12.2. Mois en cours (décembre 2026, du 1er au 28)

| Indicateur | Valeur |
|---|---:|
| Ventes | 142 |
| Chiffre d'affaires | 890 450 FCFA |
| Acomptes reçus | 67 700 FCFA |
| Marge brute | 233 400 FCFA |
| Dépenses | 183 000 FCFA |
| **Bénéfice net** | **+50 400 FCFA** |
| Créances en cours (tous crédits ouverts) | 62 050 FCFA |
| Produits en alerte | 7 |

### 12.3. Sept derniers jours (courbe du tableau de bord)

| Jour | Ventes | CA (FCFA) |
|---|---:|---:|
| 22/12/2026 | 5 | 45 850 |
| 23/12/2026 | 4 | 18 500 |
| 24/12/2026 | 6 | 49 300 |
| 25/12/2026 | 5 | 18 300 |
| 26/12/2026 | 4 | 32 100 |
| 27/12/2026 | 6 | 45 100 |
| 28/12/2026 | 8 | 48 500 |

### 12.4. Autres repères

- **Objectif mensuel** (paramètre boutique `objectif_mensuel`, fichier `config/boutique.json`) : 3 000 000 FCFA. Avec 890 450 FCFA réalisés, la jauge de l'objectif est à **30 %** (arrondi), reste 2 109 550 FCFA. L'objectif se modifie dans « Paramètres boutique ».
- **Clients les plus endettés** : M. Franck Malonga (17 000), Mme Chantal Mavoungou (11 450), Mme Léonie Kimbembé (9 500), M. Jean-Claude Moukoko (7 600), M. Destin Okemba (7 200).
- **Modes de règlement (35 jours)** : espèces 53,4 %, Mobile Money 23,1 %, crédit 23,5 % du CA.

---

## 13. Requêtes de contrôle utiles

À exécuter dans phpMyAdmin (onglet SQL) ou en ligne de commande.

**a) Cohérence stock = somme des mouvements** (doit renvoyer 0 ligne) :

```sql
SELECT p.code, p.designation, p.stock, COALESCE(SUM(m.quantite), 0) AS stock_mouvements
FROM produits p
LEFT JOIN mouvements_stock m ON m.produit_id = p.id
GROUP BY p.id
HAVING p.stock <> COALESCE(SUM(m.quantite), 0);
```

**b) Créances par client (RG7)** :

```sql
SELECT c.nom, c.plafond_credit,
       COALESCE(SUM(v.montant_total - v.acompte
           - COALESCE((SELECT SUM(r.montant) FROM remboursements r
                       WHERE r.vente_id = v.id AND r.statut = 'valide'), 0)), 0) AS dette
FROM clients c
LEFT JOIN ventes v ON v.client_id = c.id AND v.mode = 'credit' AND v.statut <> 'annulee'
GROUP BY c.id
ORDER BY dette DESC;
```

**c) Marge et bénéfice net du mois en cours (RG9, RG10)** :

```sql
SELECT
  (SELECT COALESCE(SUM(lv.marge_ligne), 0)
     FROM lignes_vente lv JOIN ventes v ON v.id = lv.vente_id
    WHERE v.statut <> 'annulee' AND YEAR(v.date_vente) = YEAR(CURDATE()) AND MONTH(v.date_vente) = MONTH(CURDATE())) AS marge,
  (SELECT COALESCE(SUM(montant), 0) FROM depenses
    WHERE YEAR(date_depense) = YEAR(CURDATE()) AND MONTH(date_depense) = MONTH(CURDATE())) AS depenses;
```

**d) Ventes dont le reste dû est incohérent avec le statut** (doit renvoyer 0 ligne) :

```sql
SELECT v.numero, v.statut
FROM ventes v
WHERE v.mode = 'credit' AND v.statut <> 'annulee'
  AND v.statut <> IF(v.montant_total - v.acompte
        - COALESCE((SELECT SUM(r.montant) FROM remboursements r
                    WHERE r.vente_id = v.id AND r.statut = 'valide'), 0) = 0, 'soldee', 'validee');
```

**e) Ventes d'aujourd'hui** :

```sql
SELECT numero, mode, montant_total, acompte, statut
FROM ventes WHERE DATE(date_vente) = CURDATE() ORDER BY date_vente;
```

---

*Document rédigé dans le cadre du projet PW2 — Mboté Gestion, IBanT, 2026-2027.*
