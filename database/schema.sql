-- =====================================================================
--  Mboté Gestion — Script de création de la base de données
--  SGBD : MariaDB 10.11 / MySQL 8 (XAMPP) — moteur InnoDB — utf8mb4
--  14 tables conformes au MLD (dossier de conception, p. 9)
--
--  Import : phpMyAdmin > Importer > schema.sql
--           ou  mysql -u root < database/schema.sql
--  Puis   : database/seed.sql (jeu de données de démonstration)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS mbote_gestion
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mbote_gestion;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS journal_actions;
DROP TABLE IF EXISTS depenses;
DROP TABLE IF EXISTS remboursements;
DROP TABLE IF EXISTS mouvements_stock;
DROP TABLE IF EXISTS lignes_vente;
DROP TABLE IF EXISTS ventes;
DROP TABLE IF EXISTS lignes_appro;
DROP TABLE IF EXISTS approvisionnements;
DROP TABLE IF EXISTS fournisseurs;
DROP TABLE IF EXISTS clients;
DROP TABLE IF EXISTS produits;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS utilisateurs;
DROP TABLE IF EXISTS roles;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. roles : les trois profils de l'application
-- ---------------------------------------------------------------------
CREATE TABLE roles (
  id          TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle     VARCHAR(30)  NOT NULL,
  description VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_libelle (libelle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. utilisateurs : comptes d'accès (mot de passe haché avec password_hash)
-- ---------------------------------------------------------------------
CREATE TABLE utilisateurs (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom                VARCHAR(80)  NOT NULL,
  login              VARCHAR(30)  NOT NULL,
  mot_de_passe_hash  VARCHAR(255) NOT NULL,
  role_id            TINYINT UNSIGNED NOT NULL,
  actif              TINYINT(1)   NOT NULL DEFAULT 1,
  derniere_connexion DATETIME     NULL,
  date_creation      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_utilisateurs_login (login),
  KEY idx_utilisateurs_role (role_id),
  CONSTRAINT fk_utilisateurs_role FOREIGN KEY (role_id) REFERENCES roles (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. categories : familles de produits
-- ---------------------------------------------------------------------
CREATE TABLE categories (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom         VARCHAR(60)  NOT NULL,
  description VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. produits : catalogue, prix (FCFA entiers — RG1), stock, seuil d'alerte
--    RG2 : prix_vente >= prix_achat (contrôlé par l'application + CHECK)
-- ---------------------------------------------------------------------
CREATE TABLE produits (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code         VARCHAR(30)  NOT NULL,
  designation  VARCHAR(120) NOT NULL,
  categorie_id INT UNSIGNED NOT NULL,
  unite        VARCHAR(20)  NOT NULL DEFAULT 'pièce',
  prix_achat   INT UNSIGNED NOT NULL,
  prix_vente   INT UNSIGNED NOT NULL,
  seuil_alerte INT UNSIGNED NOT NULL DEFAULT 5,
  stock        INT UNSIGNED NOT NULL DEFAULT 0,
  image        VARCHAR(255) NULL,
  actif        TINYINT(1)   NOT NULL DEFAULT 1,
  date_creation DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_produits_code (code),
  KEY idx_produits_categorie (categorie_id),
  KEY idx_produits_designation (designation),
  KEY idx_produits_actif_stock (actif, stock),
  CONSTRAINT fk_produits_categorie FOREIGN KEY (categorie_id) REFERENCES categories (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_produits_prix CHECK (prix_vente >= prix_achat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. fournisseurs
-- ---------------------------------------------------------------------
CREATE TABLE fournisseurs (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom       VARCHAR(100) NOT NULL,
  telephone VARCHAR(30)  NULL,
  adresse   VARCHAR(255) NULL,
  PRIMARY KEY (id),
  KEY idx_fournisseurs_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. clients : plafond de crédit (RG6). La dette n'est pas stockée :
--    elle est recalculée (RG7).
-- ---------------------------------------------------------------------
CREATE TABLE clients (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom            VARCHAR(100) NOT NULL,
  telephone      VARCHAR(30)  NULL,
  quartier       VARCHAR(80)  NULL,
  plafond_credit INT UNSIGNED NOT NULL DEFAULT 0,
  date_creation  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_clients_nom (nom),
  KEY idx_clients_telephone (telephone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. approvisionnements : entrées de stock chez un fournisseur
--    RG11 : jamais supprimés, seulement annulés (statut = 'annule') avec trace
-- ---------------------------------------------------------------------
CREATE TABLE approvisionnements (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  numero           VARCHAR(20)  NOT NULL,
  fournisseur_id   INT UNSIGNED NOT NULL,
  utilisateur_id   INT UNSIGNED NOT NULL,
  date_appro       DATETIME     NOT NULL,
  montant_total    INT UNSIGNED NOT NULL DEFAULT 0,
  statut           ENUM('valide','annule') NOT NULL DEFAULT 'valide',
  motif_annulation VARCHAR(255) NULL,
  annule_par       INT UNSIGNED NULL,
  date_annulation  DATETIME     NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_appro_numero (numero),
  KEY idx_appro_fournisseur (fournisseur_id),
  KEY idx_appro_date (date_appro),
  KEY idx_appro_utilisateur (utilisateur_id),
  CONSTRAINT fk_appro_fournisseur FOREIGN KEY (fournisseur_id) REFERENCES fournisseurs (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_appro_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_appro_annule_par FOREIGN KEY (annule_par) REFERENCES utilisateurs (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. lignes_appro : détail d'un approvisionnement
-- ---------------------------------------------------------------------
CREATE TABLE lignes_appro (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  appro_id            INT UNSIGNED NOT NULL,
  produit_id          INT UNSIGNED NOT NULL,
  quantite            INT UNSIGNED NOT NULL,
  prix_achat_unitaire INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_lignes_appro_appro (appro_id),
  KEY idx_lignes_appro_produit (produit_id),
  -- RG11 : RESTRICT interdit aussi la suppression SQL en cascade d'un approvisionnement
  CONSTRAINT fk_lignes_appro_appro FOREIGN KEY (appro_id) REFERENCES approvisionnements (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_lignes_appro_produit FOREIGN KEY (produit_id) REFERENCES produits (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. ventes : en-tête de vente (comptant ou crédit)
--    RG5 : mode 'credit' impose un client ; RG7 : statut 'soldee' quand reste = 0
--    RG11 : jamais supprimée, seulement annulée par l'administrateur avec motif
-- ---------------------------------------------------------------------
CREATE TABLE ventes (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  numero           VARCHAR(20)  NOT NULL,
  client_id        INT UNSIGNED NULL,
  utilisateur_id   INT UNSIGNED NOT NULL,
  date_vente       DATETIME     NOT NULL,
  mode             ENUM('especes','mobile','credit') NOT NULL,
  montant_total    INT UNSIGNED NOT NULL,
  acompte          INT UNSIGNED NOT NULL DEFAULT 0,
  statut           ENUM('validee','soldee','annulee') NOT NULL DEFAULT 'validee',
  motif_annulation VARCHAR(255) NULL,
  annule_par       INT UNSIGNED NULL,
  date_annulation  DATETIME     NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ventes_numero (numero),
  KEY idx_ventes_client (client_id),
  KEY idx_ventes_utilisateur (utilisateur_id),
  KEY idx_ventes_date (date_vente),
  KEY idx_ventes_mode_statut (mode, statut),
  CONSTRAINT fk_ventes_client FOREIGN KEY (client_id) REFERENCES clients (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_ventes_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_ventes_annule_par FOREIGN KEY (annule_par) REFERENCES utilisateurs (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  -- RG5 (crédit ⇒ client obligatoire) est contrôlé par l'application : MariaDB interdit
  -- une contrainte CHECK sur une colonne participant à une clé étrangère (client_id).
  CONSTRAINT chk_ventes_acompte CHECK (acompte <= montant_total)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 10. lignes_vente : produits vendus
--     RG9 : marge_ligne = (prix_vente − prix_achat figé à la vente) × quantite
-- ---------------------------------------------------------------------
CREATE TABLE lignes_vente (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  vente_id    INT UNSIGNED NOT NULL,
  produit_id  INT UNSIGNED NOT NULL,
  quantite    INT UNSIGNED NOT NULL,
  prix_vente  INT UNSIGNED NOT NULL,
  prix_achat  INT UNSIGNED NOT NULL,
  marge_ligne INT NOT NULL,
  PRIMARY KEY (id),
  KEY idx_lignes_vente_vente (vente_id),
  KEY idx_lignes_vente_produit (produit_id),
  -- RG11 : RESTRICT interdit aussi la suppression SQL en cascade d'une vente
  CONSTRAINT fk_lignes_vente_vente FOREIGN KEY (vente_id) REFERENCES ventes (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_lignes_vente_produit FOREIGN KEY (produit_id) REFERENCES produits (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 11. mouvements_stock : historique de TOUTE variation de stock (RG4)
--     quantite signée : + entrée, − sortie, ± ajustement ; motif obligatoire
-- ---------------------------------------------------------------------
CREATE TABLE mouvements_stock (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  produit_id     INT UNSIGNED NOT NULL,
  type           ENUM('entree','sortie','ajustement') NOT NULL,
  quantite       INT NOT NULL,
  motif          VARCHAR(255) NOT NULL,
  utilisateur_id INT UNSIGNED NOT NULL,
  date_mouvement DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_mouvements_produit (produit_id, date_mouvement),
  KEY idx_mouvements_type (type),
  KEY idx_mouvements_date (date_mouvement),
  CONSTRAINT fk_mouvements_produit FOREIGN KEY (produit_id) REFERENCES produits (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_mouvements_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 12. remboursements : règlements (partiels ou complets) des ventes à crédit
--     RG8 : montant <= reste dû ; RG11 : annulation par l'administrateur uniquement
-- ---------------------------------------------------------------------
CREATE TABLE remboursements (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  numero           VARCHAR(20)  NOT NULL,
  vente_id         INT UNSIGNED NOT NULL,
  utilisateur_id   INT UNSIGNED NOT NULL,
  date_remb        DATETIME     NOT NULL,
  montant          INT UNSIGNED NOT NULL,
  mode             ENUM('especes','mobile') NOT NULL DEFAULT 'especes',
  statut           ENUM('valide','annule') NOT NULL DEFAULT 'valide',
  motif_annulation VARCHAR(255) NULL,
  annule_par       INT UNSIGNED NULL,
  date_annulation  DATETIME     NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_remboursements_numero (numero),
  KEY idx_remboursements_vente (vente_id),
  KEY idx_remboursements_date (date_remb),
  KEY idx_remboursements_utilisateur (utilisateur_id),
  CONSTRAINT fk_remboursements_vente FOREIGN KEY (vente_id) REFERENCES ventes (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_remboursements_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_remboursements_annule_par FOREIGN KEY (annule_par) REFERENCES utilisateurs (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 13. depenses : charges d'exploitation (RG10 : bénéfice net = marges − dépenses)
-- ---------------------------------------------------------------------
CREATE TABLE depenses (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle        VARCHAR(120) NOT NULL,
  categorie      VARCHAR(40)  NOT NULL,
  montant        INT UNSIGNED NOT NULL,
  date_depense   DATETIME     NOT NULL,
  utilisateur_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_depenses_date (date_depense),
  KEY idx_depenses_categorie (categorie),
  CONSTRAINT fk_depenses_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 14. journal_actions : traçabilité de toutes les opérations sensibles
-- ---------------------------------------------------------------------
CREATE TABLE journal_actions (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  utilisateur_id INT UNSIGNED NULL,
  action         VARCHAR(50)  NOT NULL,
  entite         VARCHAR(50)  NOT NULL,
  entite_id      INT UNSIGNED NULL,
  details        VARCHAR(500) NULL,
  date_action    DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY idx_journal_date (date_action),
  KEY idx_journal_utilisateur (utilisateur_id),
  KEY idx_journal_entite (entite),
  CONSTRAINT fk_journal_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
