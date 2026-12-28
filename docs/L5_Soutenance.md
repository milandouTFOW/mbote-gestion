# Livrable L5 — Dossier de soutenance

## Mboté Gestion — plan de présentation, scénario de démonstration et questions/réponses

**Épreuve** : soutenance orale du projet de Programmation Web 2 (PW2)
**Durée conseillée** : 15 minutes de présentation + 5 à 10 minutes de questions
**Support** : application en ligne sur `http://localhost/mbote-gestion/` + ce dossier + le dossier de conception L1

---

## Sommaire

1. [Préparer la soutenance](#1-préparer-la-soutenance)
2. [Plan de présentation (15 minutes)](#2-plan-de-présentation-15-minutes)
3. [Scénario de démonstration (pas à pas)](#3-scénario-de-démonstration-pas-à-pas)
4. [Répartition du travail (exemple pour un groupe)](#4-répartition-du-travail-exemple-pour-un-groupe)
5. [Questions/réponses : se préparer](#5-questionsréponses--se-préparer)
6. [Checklist des 10 minutes qui précèdent](#6-checklist-des-10-minutes-qui-précèdent)
7. [Plan B en cas d'incident technique](#7-plan-b-en-cas-dincident-technique)

---

## 1. Préparer la soutenance

### 1.1. Matériel et environnement

| Élément | Détail |
|---|---|
| Poste de démonstration | XAMPP (Apache + MySQL) démarrés ; projet dans `C:\xampp\htdocs\mbote-gestion` |
| Navigateur | Chrome ou Edge, zoom 100 %, un onglet pour l'application, un onglet pour phpMyAdmin |
| Comptes | `admin` / `admin123`, `gerant` / `gerant123`, `vendeur` / `vendeur123` |
| Base | `mbote_gestion` importée du `seed.sql` **du jour** (voir § 1.2) |
| Fichiers | `README.md`, `docs/L1_Analyse_et_conception.md`, `docs/L3_Jeu_de_donnees.md`, `docs/L4_Manuel_utilisation.md`, archive ZIP |
| Optionnel | Lecteur de code-barres USB (ou saisie manuelle d'un code `PRD-xxx`), smartphone pour montrer le responsive et les rappels |

### 1.2. Remettre la base et le jeu de données en état

Avant la soutenance, toujours :

```powershell
cd C:\xampp\htdocs\mbote-gestion
# 1) (optionnel) régénérer le seed à la date du jour
C:\xampp\php\php.exe database\seed.php
# 2) réimporter le jeu de démonstration
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source database\seed.sql"
# 3) vérifier
C:\xampp\mysql\bin\mysql.exe -u root mbote_gestion -e "SELECT COUNT(*) AS ventes FROM ventes; SELECT COUNT(*) AS produits FROM produits;"
```

Attendu : `ventes = 179`, `produits = 41`. Ouvrir ensuite <http://localhost/mbote-gestion/> et vérifier que l'écran de connexion s'affiche.

> ⚠️ Ne pas lancer `tests/test_rg.php` ou `tests/test_http.php` **juste avant** la démonstration sans réimporter `seed.sql` : ces tests créent des ventes et modifient le stock. Si vous voulez montrer les tests pendant la soutenance, faites-le **après** la démonstration fonctionnelle (ou réimportez le seed).

### 1.3. Ce qu'il faut savoir dire en une phrase

> **Mboté Gestion** est une application web de gestion commerciale pour les boutiques de quartier au Congo-Brazzaville : caisse tactile, stock temps réel, crédits clients, remboursements, dépenses, marges et bénéfice net, avec trois rôles sécurisés (Administrateur, Gérant, Vendeur). Elle est développée en **HTML5/CSS3/JS + PHP 8 (MVC maison, PDO) + MariaDB**, sans framework ni Composer, avec Bootstrap local, 14 tables, 11 règles de gestion et 279 tests automatisés.

---

## 2. Plan de présentation (15 minutes)

| Temps | Partie | Contenu | Support |
|---|---|---|---|
| **0:00 – 1:30** | 1. Accroche et contexte | Le cahier manuscrit des boutiques de quartier : pertes, dettes oubliées, bénéfice inconnu. La promesse de Mboté Gestion. Annonce du plan. | Diapo 1–2 |
| **1:30 – 3:00** | 2. Besoins et périmètre | Acteurs et droits (Administrateur, Gérant, Vendeur), 9 modules, 11 règles de gestion, exigences non fonctionnelles, bonus. | Diapo 3–4, `L1` § 3–4 |
| **3:00 – 5:00** | 3. Conception | MCD / MLD (14 tables), choix clés : reste recalculé (RG7), prix d'achat figé (RG9), stock = cache + mouvements (RG4), `ON DELETE RESTRICT` (RG11), transactions et verrou `FOR UPDATE` (RG3/RG6). Architecture MVC et flux d'une requête POST. | Diapo 5–7, `L1` § 5–8 |
| **5:00 – 6:00** | 4. Technologies et sécurité | PHP 8.5 / MariaDB 10.11 / Bootstrap local / JS vanilla / SVG ; PDO préparé, CSRF global, `password_hash`, échappement XSS, contrôle des droits serveur, `.htaccess`, upload contrôlé. | Diapo 8 |
| **6:00 – 11:30** | 5. **Démonstration en direct** | Scénario du § 3 : connexion vendeur → vente comptant → vente à crédit → plafond dépassé → remboursement → gérant (tableau de bord, rapports, stock, appro) → admin (journal, annulation, paramètres, utilisateurs) → mobile. | Application |
| **11:30 – 13:00** | 6. Qualité et tests | Jeu de données (41 produits, 10 clients, 179 ventes), 160 tests RG + 119 tests HTTP, ce que les tests ont permis de corriger (ex. FK `RESTRICT` sur les lignes, redirections 302 après refus). | `L3`, sortie des tests |
| **13:00 – 14:30** | 7. Bilan et perspectives | Ce qui fonctionne, les bonus (WhatsApp/SMS, CSV, code-barres, journal), les limites (pas de multi-boutique, pas de comptabilité générale, export PDF par impression navigateur), les évolutions possibles. | Diapo 10–11 |
| **14:30 – 15:00** | 8. Conclusion | Reformulation de la promesse, remerciements, disponibilité pour les questions. | Diapo 12 |

### 2.1. Contenu suggéré des diapositives

1. **Titre** — Mboté Gestion, PW2, IBanT, L2 Développement Web, 2026-2027, noms des membres, logo.
2. **Problème / solution** — 4 problèmes du cahier manuscrit → 4 réponses de l'application (tableau de 4 lignes).
3. **Acteurs et modules** — 3 acteurs avec droits résumés + schéma des 9 modules.
4. **Règles de gestion** — tableau RG1 à RG11 avec la réponse technique en une ligne chacun (voir README § 7).
5. **MCD / MLD** — schéma simplifié (12 entités, 2 associations porteuses → tables `lignes_vente` et `lignes_appro`) ; insister sur les contraintes d'intégrité.
6. **Architecture MVC** — schéma : navigateur → `public/index.php` → contrôleurs → modèles → PDO → MariaDB, et vues.
7. **Sécurité** — les 7 lignes de la section 8 du README (mots de passe, session, CSRF, XSS, SQL, droits, en-têtes).
8. **Choix techniques** — pourquoi pas de framework ni Composer ; pourquoi Bootstrap local ; pourquoi SVG et impression navigateur.
9. **Démonstration** — capture du tableau de bord ou de la caisse + questions à poser au jury (« que va-t-il se passer si… ? »).
10. **Tests** — chiffres : 160 tests RG, 119 tests HTTP, 14 tables, 41 produits, 179 ventes ; exemple d'un refus RG6 dans le navigateur.
11. **Limites et perspectives** — multi-boutiques, rôles personnalisables, comptabilité, application mobile (PWA), envoi réel de SMS/WhatsApp via API.
12. **Conclusion** — « Mboté Gestion tient sa promesse : une gestion simple, fiable et traçable pour les commerces de quartier. »

---

## 3. Scénario de démonstration (pas à pas)

Durée totale : **environ 5 minutes 30**. Répétez-le au moins deux fois avant la soutenance. Les numéros de vente et montants peuvent varier selon le seed.

### 3.1. Vendeur : vente au comptant (45 s)

1. Se connecter avec **`vendeur` / `vendeur123`**. → Arrivée sur **Nouvelle vente** (caisse).
2. Cliquer sur **Coca-Cola 1,5 L** × 2 (bouton **+** deux fois) puis sur **Pain de mie** × 1. Variante : taper `PRD-002` dans le champ de recherche puis cliquer sur **+** (ou appuyer sur Entrée avec une douchette).
3. Montrer le panier mis à jour, le **total** qui se calcule.
4. Laisser **Espèces** et cliquer sur **Valider la vente — … FCFA**.
5. La page de détail s'affiche avec le message vert ; montrer le numéro (`V-0180`…), le statut **Encaissée**.
6. Dire : « Le stock a été décrémenté et un mouvement de sortie motivé a été créé dans la même transaction. »

### 3.2. Vendeur : vente à crédit avec acompte (60 s)

1. Cliquer sur **Nouvelle vente**.
2. Ajouter **Biscuits secs 200 g** (750 FCFA).
3. Choisir le mode **Crédit** → sélectionner **Mme Sylvie Ondongo** (dette 900, plafond 50 000).
4. Montrer le bandeau **Crédit autorisé** et le **disponible** ; saisir un **acompte de 200 FCFA** → **reste à crédit 550 FCFA**.
5. Valider. Sur la page de détail : montrer **Acompte versé 200**, **Reste à crédit 550**, la carte **Situation du crédit** (RG7) et le bouton **Rembourser**.

### 3.3. Vendeur : refus RG6 (plafond dépassé) (30 s)

1. Cliquer sur **Nouvelle vente** → ajouter **Ciment 50 kg** (7 500 FCFA) × 4 = 30 000 FCFA.
2. Mode **Crédit** → choisir **Mme Léonie Kimbembé** (plafond 25 000, dette 9 500 → disponible 15 500).
3. Montrer le bandeau rouge : **crédit autorisé = 15 500**, **dépassement**, et le bouton **Valider la vente désactivé**.
4. Phrase : « Le contrôle est aussi fait côté serveur : même en modifiant la page, la vente serait refusée. »
5. Cliquer sur la corbeille du panier pour vider, ou quitter la page.

### 3.4. Vendeur : remboursement (45 s)

1. Menu **Remboursements** → dans **Crédits en cours**, cliquer sur la vente à crédit créée en 3.2 (celle de Mme Sylvie Ondongo).
2. Saisir **300 FCFA** (ou utiliser un raccourci), laisser **Espèces**, montrer l'aperçu **Nouveau reste = 250 FCFA**.
3. Cliquer sur **Encaisser le remboursement** → le reçu `R-xxxx` s'affiche (ticket 80 mm) avec le reste dû. Montrer le bouton **Imprimer le reçu**.
4. Revenir aux remboursements : la ligne apparaît dans l'historique. Si on rouvre la vente, le reste est 250 FCFA.

### 3.5. Vendeur : contrôle d'accès (15 s)

1. Taper dans la barre d'adresse : `http://localhost/mbote-gestion/public/index.php?page=rapports`.
2. Résultat : message **« Accès refusé : votre rôle (Vendeur / Caissier) ne permet pas d'utiliser cette fonction. »** et retour sur la caisse.
3. Aller sur **Mes ventes** : le vendeur ne voit que ses ventes (pas de filtre « Vendeur », pas de bouton d'export).

### 3.6. Gérant : tableau de bord et rapports (60 s)

1. Se déconnecter (icône en bas de la barre latérale), se connecter avec **`gerant` / `gerant123`**.
2. **Tableau de bord** : montrer les 4 KPI, la courbe des 7 jours, les modes de règlement, l'objectif mensuel, les produits à réapprovisionner. Noter que la vente et le remboursement du vendeur y figurent déjà.
3. **Rapports** : cliquer sur **Mois en cours**. Montrer CA, marge brute, dépenses, **bénéfice net = marge − dépenses**, le top 5, les clients endettés, les dépenses par catégorie.
4. Cliquer sur **Exporter en PDF** (nouvel onglet A4), montrer le rapport imprimable, puis revenir à l'application.

### 3.7. Gérant : stock et approvisionnement (45 s)

1. **Mouvements de stock** : montrer que les ventes de 3.1 et 3.2 ont créé des sorties motivées. Le remboursement de 3.4 est une opération financière : il ne crée pas de mouvement de stock, ce qui est normal.
2. Cliquer sur **Ajuster le stock** : choisir **Sel de cuisine 1 kg**, saisir la nouvelle quantité **12** (le seuil d'alerte est 10), motif « Inventaire de démonstration » → valider. Le produit n'est plus en alerte.
3. **Approvisionnements** → **Nouvel approvisionnement** : fournisseur **Éts Mavoungou & Fils**, ajouter une ligne **Thé 25 sachets** × 10 à 900 FCFA → total 9 000 FCFA → enregistrer. Montrer la fiche `A-0006` et le stock mis à jour. (Facultatif si le temps manque.)

### 3.8. Administrateur : journal, annulation, administration (60 s)

1. Se déconnecter, se connecter avec **`admin` / `admin123`**.
2. **Journal des actions** : filtrer sur l'action **Vente** ou **Annulation** ; montrer que toutes les opérations précédentes sont tracées avec l'auteur et l'heure.
3. Ouvrir la vente au comptant créée en 3.1 (Historique → œil) → carte **Annuler la vente** → motif « Démonstration de soutenance » → confirmer. Montrer le statut **Annulée**, le bandeau d'annulation et le stock restauré. (La vente annulée disparaît du CA.)
4. **Paramètres boutique** : montrer l'aperçu du reçu et la jauge de l'objectif.
5. **Utilisateurs & rôles** : montrer les 3 rôles, la création d'un utilisateur (sans nécessairement valider) et les protections (pas d'auto-désactivation, dernier admin protégé).
6. Option : **Historique des ventes** → **Exporter en CSV (Excel)** → ouvrir le fichier téléchargé.

### 3.9. Mobile (20 s, facultatif)

1. Ouvrir l'application sur un smartphone connecté au même réseau (ou réduire la largeur de la fenêtre).
2. Montrer le **tableau de bord mobile**, le **menu tiroir** (☰) et la **caisse mobile** avec le panier au-dessus du catalogue.

> **À la fin de la démonstration** : réimporter `seed.sql` si vous devez laisser la base propre (facultatif).

---

## 4. Répartition du travail (exemple pour un groupe)

À adapter selon la taille du groupe et les noms réels. Chaque membre doit pouvoir expliquer **n'importe quelle partie** du code, pas seulement la sienne.

| Membre | Périmètre principal | Fichiers / preuves |
|---|---|---|
| Membre 1 | Analyse & conception (L1), MCD/MLD, dictionnaire, documentation | `docs/L1_Analyse_et_conception.md`, `docs/L5_Soutenance.md` |
| Membre 2 | Socle MVC, sécurité (Auth, CSRF, contrôle des rôles, routeur), utilisateurs & paramètres | `app/Core/*`, `public/index.php`, `app/Controllers/AuthController.php`, `UtilisateurController.php`, `ParametreController.php` |
| Membre 3 | Catalogue, stock, approvisionnements, fournisseurs | `app/Models/Produit.php`, `Stock.php`, `Approvisionnement.php`, `Fournisseur.php`, vues associées |
| Membre 4 | Caisse, ventes, remboursements, clients & crédits | `app/Models/Vente.php`, `Remboursement.php`, `Client.php`, `public/assets/js/app.js` |
| Membre 5 | Rapports, dépenses, tableau de bord, tests, jeu de données | `app/Models/Rapport.php`, `Depense.php`, `database/seed.php`, `tests/*.php` |
| Tous | Relecture croisée, jeu de démonstration, répétition de la soutenance | `README.md`, `docs/L4_Manuel_utilisation.md` |

**Conseil** : lors de la préparation, chaque membre présente pendant 3 minutes la partie d'un **autre** membre. C'est le meilleur test pour repérer les zones floues.

---

## 5. Questions/réponses : se préparer

### 5.1. Questions sur les règles de gestion

**Q. Comment garantissez-vous qu'une vente à crédit est toujours rattachée à un client (RG5) ?**
R. C'est contrôlé dans `Vente::creer()` : si le mode vaut `credit` et que `client_id` est vide ou introuvable, une `DomainException` est levée et la transaction n'est pas ouverte. MariaDB 10.11 refuse une contrainte `CHECK` sur une colonne participant à une clé étrangère (erreur 1901), donc le contrôle est applicatif — et testé par `tests/test_rg.php` et `tests/test_http.php` (tentative de POST forgé sans client).

**Q. Où est stocké le reste dû ? Pourquoi ?**
R. Nulle part : il est toujours recalculé par `montant_total − acompte − Σ remboursements valides` (RG7). C'est une seule source de vérité : impossible d'avoir un reste incohérent après une annulation de remboursement ou une suppression directe en base. Le statut `soldee` est mis à jour dans la même transaction que le remboursement.

**Q. Que se passe-t-il si le prix d'achat d'un produit change après une vente ?**
R. La marge historique ne change pas : `lignes_vente` stocke `prix_achat`, `prix_vente` et `marge_ligne` au moment de la vente (RG9). Seules les ventes suivantes utilisent le nouveau prix.

**Q. Comment le stock reste-t-il cohérent avec les mouvements ?**
R. Chaque variation (vente, appro, ajustement, stock initial, annulation) met à jour `produits.stock` et insère un mouvement dans `mouvements_stock` **dans la même transaction**. Un test vérifie pour chaque produit que `stock = Σ mouvements` (RG4). Les lignes de vente et d'appro sont en `ON DELETE RESTRICT`, donc aucune suppression en cascade ne peut fausser l'historique (RG11).

**Q. Comment gérez-vous deux ventes simultanées sur le dernier article en stock ?**
R. La vente ouvre une transaction et verrouille les lignes produits avec `SELECT … FOR UPDATE` avant de contrôler le stock (RG3) et le plafond (RG6). La seconde transaction attend la fin de la première et voit le stock décrémenté : elle est refusée si le stock est insuffisant.

**Q. Pourquoi avoir mis `ON DELETE RESTRICT` au lieu de `CASCADE` sur `lignes_vente` ?**
R. Pour garantir RG11 même en SQL direct : supprimer une vente ne doit pas effacer ses lignes en cascade. Avec `RESTRICT`, la base refuse la suppression tant que des lignes existent. Les ventes ne sont jamais supprimées : elles sont annulées avec motif, auteur et date.

**Q. Comment est calculé le bénéfice net ?**
R. `Rapport::resume()` : CA et marge des ventes non annulées de la période, moins les dépenses de la période. Les remboursements annulés ne sont pas comptés. Le calcul est fait par des requêtes agrégées ; il n'est jamais stocké.

### 5.2. Questions sur la sécurité

**Q. Comment sont stockés les mots de passe ?**
R. `password_hash($mdp, PASSWORD_DEFAULT)` (bcrypt) dans `utilisateurs.mot_de_passe_hash`, vérifié par `password_verify`. Jamais en clair, jamais affiché. L'administrateur peut réinitialiser un mot de passe depuis l'écran Utilisateurs.

**Q. Qu'est-ce qui protège contre les injections SQL ?**
R. 100 % de PDO avec requêtes préparées (`prepare`/`execute`), `ATTR_EMULATE_PREPARES = false` et `ERRMODE_EXCEPTION`. Aucune concaténation de valeur utilisateur dans le SQL.

**Q. Et contre les failles XSS ?**
R. Toutes les sorties passent par `e()` (`htmlspecialchars` avec `ENT_QUOTES` et UTF-8). Côté JavaScript, `esc()` échappe les chaînes avant insertion dans le DOM (panier, listes dynamiques). Les en-têtes `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY` et `Referrer-Policy` sont envoyés sur chaque réponse.

**Q. Comment fonctionne la protection CSRF ?**
R. À la première requête, `Csrf::token()` génère un jeton aléatoire (`random_bytes(32)`) stocké en session ; chaque formulaire POST contient `Csrf::field()` (`_csrf`). `public/index.php` vérifie le jeton sur **toute** requête POST avant le routage : en cas d'échec, flash d'erreur et redirection sans rien exécuter. La comparaison utilise `hash_equals`.

**Q. Un vendeur peut-il voir les ventes d'un autre vendeur en modifiant l'URL ?**
R. Non. `VenteController::historique()` impose `$forceVendeur = user['id']` pour le rôle vendeur, et `VenteController::show()` vérifie que la vente appartient au vendeur avant d'afficher. Les tests HTTP `VEN-26`/`VEN-27` le vérifient avec une vente créée par l'admin.

**Q. Pourquoi les refus d'accès renvoient-ils une redirection 302 avec un message plutôt qu'une page 403 ?**
R. Pour l'ergonomie : l'utilisateur reste dans l'application et voit un message clair (« Accès refusé… ») puis revient sur son écran autorisé. Le contrôle est fait **avant** toute exécution de l'action. Les pages d'erreur 404/500 personnalisées restent utilisées pour les URL inconnues et les erreurs techniques.

### 5.3. Questions sur l'architecture et les choix

**Q. Pourquoi ne pas avoir utilisé un framework (Laravel, Symfony) ni Composer ?**
R. Le sujet impose PHP 8 + PDO sans dépendance non validée. Un MVC maison (autoloader PSR-4, routeur à liste blanche, classe `Database`, contrôleurs de base) démontre la maîtrise du langage et garde le projet léger, lisible et exécutable sur n'importe quel XAMPP sans installation.

**Q. Pourquoi Bootstrap en local plutôt qu'un CDN ?**
R. Pour fonctionner hors ligne en salle de démonstration et ne dépendre d'aucun service externe. Bootstrap 5.3.3 est explicitement autorisé par le sujet ; il est utilisé pour la grille et quelques utilitaires, le design system de la maquette étant dans `app.css` / `app-ext.css`.

**Q. Comment sont faits les graphiques ?**
R. En SVG : générés en PHP pour les rapports et le tableau de bord (courbe, barres, donut, jauges) et manipulés en JavaScript pour la caisse. Aucune bibliothèque, impression nette et fichier léger.

**Q. Comment fonctionne l'export PDF ?**
R. Par impression navigateur : une vue dédiée (`rapports/imprimer.php`, layout `print`) avec la feuille `print.css` au format A4 ; l'utilisateur clique sur « Imprimer / Enregistrer en PDF » et choisit « Enregistrer au format PDF ». Aucune bibliothèque PDF n'est nécessaire. Les reçus utilisent le même principe au format ticket 80 mm.

**Q. Comment est gérée la lecture de code-barres ?**
R. Un lecteur USB se comporte comme un clavier : il saisit le code puis Entrée. Le champ de recherche de la caisse (et le bouton **Scanner**) accepte le code produit (`PRD-xxx`) ou tout code-barres enregistré comme `code` du produit ; un appui sur Entrée ajoute le produit au panier. Aucune bibliothèque ni caméra n'est nécessaire.

**Q. Qu'est-ce qui se passe si deux formulaires sont soumis deux fois (double clic) ?**
R. Le JavaScript désactive le bouton à la première soumission (protection contre les doubles envois). Côté serveur, la transaction garantit l'atomicité ; il n'y a pas de contrainte d'idempotence, mais la désactivation du bouton et la redirection après POST évitent le cas courant.

**Q. Pourquoi les paramètres de la boutique ne sont-ils pas dans une table ?**
R. Le MLD validé comporte 14 tables ; ajouter une 15e table aurait modifié le modèle. Les paramètres (nom, adresse, téléphone, message de reçu, objectif) sont dans `config/boutique.json`, protégé par `.htaccess`, modifiable par l'administrateur et chaque modification est journalisée.

**Q. Comment ont été vérifiées les règles de gestion ?**
R. Deux harnais en ligne de commande sans PHPUnit : `tests/test_rg.php` (160 assertions : schéma, helpers, RG1 à RG11, cohérence complète du seed : stock = Σ mouvements, restes, marges, statuts) et `tests/test_http.php` (119 assertions via cURL : rôles, CSRF, RG contournant le JavaScript, export CSV). Les deux terminent avec 0 échec.

**Q. Quelles difficultés avez-vous rencontrées ?**
R. Exemples honnêtes et utiles :
- `CHECK` impossible sur la colonne FK `client_id` dans MariaDB → RG5 contrôlé dans le modèle et testé ;
- `ON DELETE CASCADE` sur `lignes_vente` contraire à RG11 → passé en `RESTRICT` (+ `ALTER TABLE` sur la base existante) ;
- redirections avec code 403/419 qui empêchaient le navigateur de suivre `Location` → `redirect_to()` force 302 et les refus passent par un flash + redirection ;
- tests HTTP dépendants de l'état de la base (vente créée par l'admin, compteurs de mouvements) → fixtures adaptées et rappel de réimporter le seed après les tests.

### 5.4. Questions pièges

**Q. Montrez-moi où se trouve exactement la règle RG8 dans le code.**
R. `app/Models/Remboursement.php`, méthode `creer()` : contrôle du mode, de la vente (crédit, non annulée, non soldée), du montant strictement positif puis `montant > reste` → `DomainException` avec les montants. Le test `RG8` vérifie le cas exact et le cas « ≤ reste ».

**Q. Que se passe-t-il si on supprime une vente en SQL ?**
R. La base refuse : `lignes_vente.vente_id` et `remboursements.vente_id` sont en `ON DELETE RESTRICT`, de même pour `mouvements_stock` et les autres références. Il faut d'abord supprimer les lignes, ce que l'application ne propose jamais. Un test vérifie qu'aucune FK n'est en `CASCADE`.

**Q. Un produit en alerte peut-il encore être vendu ?**
R. Oui, tant que son stock est supérieur à 0 : l'alerte est un signal de réapprovisionnement. À stock 0, la caisse refuse (RG3) et le produit apparaît en « Rupture ».

**Q. Le vendeur peut-il annuler une vente ?**
R. Non : `VenteController::annuler()` exige le rôle `administrateur`. Le bouton n'est pas affiché pour les autres rôles et le serveur refuse l'action (test HTTP dédié).

**Q. Pourquoi le bénéfice net sur 35 jours est-il négatif dans le jeu de démonstration ?**
R. Parce que les charges fixes du mois précédent (loyer 70 000, salaires 150 000, électricité, transport) sont enregistrées fin novembre, alors que les ventes ne commencent que le 24/11. Sur le mois de décembre, le bénéfice net est positif (+50 400 FCFA sur le seed livré). C'est une démonstration du calcul RG10 : l'application n'affiche pas un chiffre flatteur, elle affiche le calcul réel de la période filtrée.

**Q. Le code est-il commenté ? Montrez-moi.**
R. Chaque modèle, contrôleur et service possède un docblock de classe et des commentaires ciblés sur les règles (ex. `// RG6 : plafond de crédit - dette actuelle + nouveau crédit ≤ plafond` dans `Vente.php`), `declare(strict_types=1)` en tête de fichier, et les vues sont commentées par section.

---

## 6. Checklist des 10 minutes qui précèdent

- [ ] XAMPP : **Apache** et **MySQL** démarrés (voyants verts).
- [ ] `seed.sql` réimporté ; `SELECT COUNT(*) FROM ventes` = 179 ; `SELECT COUNT(*) FROM produits` = 41.
- [ ] <http://localhost/mbote-gestion/> affiche l'écran de connexion.
- [ ] Connexion testée avec `vendeur`, `gerant`, `admin` (puis déconnexion).
- [ ] Support de présentation ouvert (diapos ou ce document) ; `README.md` et `docs/` accessibles.
- [ ] Onglets préparés : application, phpMyAdmin, `docs/L1_Analyse_et_conception.md`.
- [ ] (Optionnel) lecteur de code-barres branché, smartphone connecté.
- [ ] Notifications coupées (mode avion pour le PC si possible), fond d'écran neutre.
- [ ] Chronomètre répété : la démonstration tient en 5 min 30.
- [ ] Un verre d'eau, et le plan de secours du § 7 en tête.

---

## 7. Plan B en cas d'incident technique

| Incident | Plan B |
|---|---|
| MySQL ne démarre pas | Vérifier le port 3306 occupé (arrêter l'autre service) ; redémarrer XAMPP en administrateur ; en dernier recours, `php -S localhost:8080 -t public` après avoir démarré MySQL. |
| Apache ne démarre pas (port 80 occupé) | Utiliser `C:\xampp\php\php.exe -S localhost:8080 -t C:\xampp\htdocs\mbote-gestion\public` puis <http://localhost:8080/index.php>. |
| La base est dans un état inattendu (tests lancés, démo ratée) | Réimporter `database/seed.sql` (moins de 5 secondes) puis reprendre la démonstration. |
| Le navigateur de démonstration plante | Captures prêtes dans `docs/captures/` et `docs/L4_Manuel_utilisation.md` ; décrire les écrans en s'appuyant sur elles. |
| Le lecteur de code-barres ne fonctionne pas | Saisir `PRD-002` dans le champ de recherche et appuyer sur Entrée : même parcours. |
| Le Wi-Fi / le réseau lâche pour le mobile | Montrer le responsive en réduisant la largeur de la fenêtre du navigateur (mode mobile des outils de développement). |
| Manque de temps | Sauter 3.7 (appro) et 3.9 (mobile) ; garder 3.1 à 3.5, 3.6 et 3.8 (journal + annulation). |

---

*Document rédigé dans le cadre du projet PW2 — Mboté Gestion, IBanT, 2026-2027.*
