# Livrable L4 — Manuel d'utilisation illustré

## Mboté Gestion — guide de l'utilisateur

**Public** : propriétaire (Administrateur), gérant, vendeur / caissier d'une boutique de quartier.
**Version** : 1.0 — décembre 2026.
**Accès** : <http://localhost/mbote-gestion/> (voir le README pour l'installation).

> **À propos des captures** : elles ont été réalisées sur l'application avec le jeu de démonstration (boutique « Chez Maman Nzaba », 41 produits, 10 clients). Les montants et les numéros de vente varient avec la date et l'activité ; les écrans, boutons et libellés sont identiques. Toutes les captures sont dans le dossier `captures/` (29 images).

---

## Sommaire

1. [Premiers pas](#1-premiers-pas)
2. [Se repérer dans l'application](#2-se-repérer-dans-lapplication)
3. [Espace Vendeur / Caissier](#3-espace-vendeur--caissier)
4. [Clients & crédits](#4-clients--crédits)
5. [Remboursements](#5-remboursements)
6. [Produits & catégories](#6-produits--catégories)
7. [Fournisseurs & approvisionnements](#7-fournisseurs--approvisionnements)
8. [Mouvements de stock](#8-mouvements-de-stock)
9. [Dépenses](#9-dépenses)
10. [Tableau de bord et rapports](#10-tableau-de-bord-et-rapports)
11. [Administration](#11-administration)
12. [Sur smartphone et tablette](#12-sur-smartphone-et-tablette)
13. [Messages fréquents et que faire ?](#13-messages-fréquents-et-que-faire-)
14. [Aide-mémoire par rôle](#14-aide-mémoire-par-rôle)

---

## 1. Premiers pas

### 1.1. Se connecter

1. Ouvrir un navigateur (Chrome, Edge, Firefox, Safari) et aller à l'adresse **http://localhost/mbote-gestion/**.
2. L'écran de connexion s'affiche :

![Écran de connexion](captures/01-connexion.png)

3. Saisir son **identifiant** et son **mot de passe**, puis cliquer sur **Se connecter**.
   - L'icône en forme d'œil à droite du mot de passe permet de l'afficher pour vérifier la saisie.
   - Pour une démonstration, cliquer sur l'un des trois profils proposés (**Administrateur**, **Gérant**, **Vendeur / Caissier**) : l'identifiant et le mot de passe se remplissent automatiquement, il ne reste qu'à cliquer sur **Se connecter**.

### 1.2. Comptes de démonstration

| Profil | Identifiant | Mot de passe | Arrive sur |
|---|---|---|---|
| Administrateur (Pavel Ndinga) | `admin` | `admin123` | Tableau de bord |
| Gérant (Mireille Bakala) | `gerant` | `gerant123` | Tableau de bord |
| Vendeur / Caissier (Prince Samba) | `vendeur` | `vendeur123` | Caisse (Nouvelle vente) |

> Chaque rôle ne voit dans le menu que les écrans auxquels il a droit. Toute tentative d'ouvrir une page interdite (par exemple en tapant son adresse) est refusée par le serveur avec le message **« Accès refusé »** et un retour à l'écran autorisé.

### 1.3. Se déconnecter

En bas de la barre latérale gauche, cliquer sur l'icône de sortie à droite de son nom (**Se déconnecter**). La session est entièrement fermée ; il faut se reconnecter pour revenir.

---

## 2. Se repérer dans l'application

Une fois connecté, l'écran est organisé en trois zones :

- **à gauche, la barre latérale** : le logo, le nom de la boutique, le menu par rubriques (Pilotage, Catalogue, Achats & gestion, Administration), la jauge **Objectif du mois** (pour l'administrateur et le gérant) et la carte utilisateur avec le bouton de déconnexion ;
- **en haut, la barre supérieure** : le fil d'Ariane, une recherche rapide de produit, la cloche des alertes de stock, la date du jour ;
- **au centre, la zone de travail** : la page en cours. Les messages de confirmation (vert), d'information (bleu) ou d'erreur (rouge) apparaissent en haut de cette zone et disparaissent seuls.

### 2.1. Le tableau de bord (Administrateur et Gérant)

![Tableau de bord](captures/02-tableau-de-bord.png)

De haut en bas :

| Zone | Ce qu'elle montre |
|---|---|
| **4 indicateurs** | Chiffre d'affaires du jour (et comparaison avec la veille), nombre de ventes du jour, crédits en cours (montant et nombre de débiteurs), produits en alerte de seuil (avec lien **Voir le stock**). |
| **Évolution du chiffre d'affaires** | Courbe des 7 derniers jours ; le point du jour est mis en évidence. En pied de carte : marge brute du jour et bénéfice net du jour (RG10). |
| **Modes de règlement** | Répartition du CA du jour entre espèces, Mobile Money et crédit client (anneau + montants). |
| **Dernières ventes** | Les 5 dernières ventes avec leur statut ; un clic sur l'œil ouvre le détail. |
| **À surveiller** | Deux blocs côte à côte : **Produits à réapprovisionner** (stock inférieur ou égal au seuil d'alerte, lien **Voir le stock**) et **Crédits clients** (clients débiteurs et montants dus, lien vers Clients & crédits). |

L'**objectif mensuel** n'occupe pas de carte sur le tableau de bord : il reste visible en permanence dans la barre latérale sous forme de jauge **Objectif du mois** (CA du mois, pourcentage atteint et reste à réaliser).

Les boutons **Voir les rapports** et **Nouvelle vente** permettent d'accéder directement aux rapports ou à la caisse.

### 2.2. La cloche et les badges

- La **cloche** de la barre supérieure et le badge rouge du menu **Mouvements de stock** indiquent le nombre de produits en alerte de seuil. Un clic sur la cloche ouvre l'écran Stock.
- Le badge orange du menu **Clients & crédits** indique le nombre de crédits en cours (ventes à crédit non soldées).

---

## 3. Espace Vendeur / Caissier

### 3.1. Ouvrir la caisse

Le vendeur arrive directement sur la caisse après sa connexion (menu **Ventes · Caisse**, écran intitulé **Nouvelle vente**). Pour y revenir depuis n'importe où : menu **Ventes · Caisse**.

![Caisse — grille de produits](captures/05-caisse.png)

L'écran comporte deux grandes zones :

- **à gauche, le catalogue** : un champ de recherche, le bouton **Scanner**, les onglets de catégories (Tous les produits, Alimentation, Boissons, Entretien, Hygiène, Quincaillerie) et la grille des produits avec photo, stock restant, désignation, code, prix de vente et bouton **+** ;
- **à droite, le panier** : mode de règlement, lignes du panier, nombre d'articles, total et bouton de validation.

### 3.2. Ajouter des produits au panier

Trois méthodes, cumulables :

1. **Clic sur un produit** (ou sur son bouton **+**) : le produit est ajouté au panier avec une quantité de 1.
2. **Recherche** : taper le nom, le code ou le code-barres dans le champ « Rechercher un produit ou scanner un code-barres… ». La grille se filtre pendant la saisie ; un clic sur **+** ajoute le produit. Exemple : `coca`, `PRD-002` ou `riz`.
3. **Code-barres (douchette USB ou champ de recherche)** : cliquer sur le bouton **Scanner** (ou dans le champ de recherche), passer le code-barres du produit ; le lecteur saisit le code puis valide : le produit correspondant est ajouté au panier. Avec le jeu de démonstration, les codes produits (`PRD-001` à `PRD-041`) servent de codes-barres.

Dans le panier :

- les boutons **−** et **+** ajustent la quantité (la quantité ne peut pas dépasser le stock disponible) ;
- la croix supprime la ligne ;
- **Vider** vide le panier.

![Caisse — panier avant validation](captures/06-caisse-panier.png)

Le **Total à payer** se met à jour automatiquement. Le bouton bleu **Valider la vente — … FCFA** enregistre l'opération.

### 3.3. Vendre au comptant (espèces ou Mobile Money)

1. Ajouter les produits au panier.
2. Laisser le mode **Espèces** (ou choisir **Mobile Money**).
3. Cliquer sur **Valider la vente — … FCFA**.
4. La page de détail de la vente s'affiche avec un message vert de confirmation :

![Détail d'une vente au comptant](captures/11-vente-comptant.png)

5. Cliquer sur **Imprimer le reçu** : le ticket au format 80 mm s'ouvre dans un nouvel onglet. Dans cet onglet, cliquer sur le bouton **Imprimer le reçu** pour ouvrir la fenêtre d'impression du navigateur, puis choisir l'imprimante ou **Enregistrer au format PDF**. Le bouton **Retour à la vente** referme l'onglet de l'aperçu.

> **Ce qui se passe côté serveur** : le stock de chaque produit est vérifié (refus si la quantité demandée dépasse le stock — RG3), diminué, et un mouvement de stock « sortie » motivé est créé (RG4). La vente, ses lignes (avec le prix d'achat figé) et ses mouvements sont enregistrés dans une même transaction.

### 3.4. Vendre à crédit

1. Ajouter les produits au panier, puis choisir le mode **Crédit**.
2. **Sélectionner le client** dans la liste déroulante « Client — vente à crédit obligatoire » : le client est obligatoire (RG5). La liste affiche pour chaque client sa dette actuelle et son plafond.
3. Dès qu'un client est choisi, l'application calcule :

![Caisse — vente à crédit avec client et acompte](captures/07-caisse-credit.png)

   - la **dette actuelle** / le **plafond** et le **crédit disponible** (plafond − dette) ;
   - le **crédit autorisé** pour cette vente : `min(disponible, total du panier)` ; si un acompte est saisi, le reste à crédit est recalculé ;
   - le bandeau indique le **disponible restant après la vente**.
4. Saisir éventuellement un **acompte versé** (montant en FCFA, inférieur ou égal au total). Le **reste à crédit** s'affiche à côté (total − acompte).
5. Cliquer sur **Valider la vente — … FCFA**. La vente est créée avec le statut **Crédit en cours** (ou **Soldée** si l'acompte couvre tout le total).

![Détail d'une vente à crédit](captures/12-vente-credit.png)

La page de détail montre le client, l'acompte, le total remboursé, le **reste dû** et la situation du crédit (RG7). Le bouton **Rembourser** ouvre l'écran de remboursement pré-rempli pour cette vente.

### 3.5. Plafond de crédit dépassé

Si le reste à crédit dépasse le disponible du client, l'application refuse **avant** l'envoi :

![Plafond de crédit dépassé](captures/08-caisse-plafond-depasse.png)

- un bandeau rouge affiche le **reste à crédit**, le **disponible** du client et le dépassement ;
- le bouton **Valider la vente** est désactivé.

Même si l'on contourne ce contrôle (par exemple en modifiant la page), le serveur recalcule la dette et refuse la vente avec un message explicite (RG6). Il faut alors réduire le panier, augmenter l'acompte, ou encaisser d'abord un remboursement.

### 3.6. Retrouver ses ventes

Le menu **Mes ventes** (pour le vendeur) ou **Historique des ventes** (pour l'administrateur et le gérant) affiche la liste paginée (12 ventes par page) :

![Historique des ventes](captures/13-historique-ventes.png)

- **filtres** : recherche (n° de vente ou nom du client), période (Du / Au), vendeur, client, mode de règlement, statut ; bouton **Filtrer**, croix pour réinitialiser ;
- **colonnes** : vente (numéro et date), client, vendeur, nombre d'articles, mode, montant, reste dû, statut, actions ;
- **actions** : l'œil ouvre le détail ; l'imprimante ouvre le reçu ; l'icône de remboursement (sur les crédits en cours) ouvre l'encaissement d'un remboursement.

> **Vendeur** : il ne voit que **ses propres** ventes (le filtre « Vendeur » n'apparaît pas et le serveur impose le vendeur connecté). Le bouton d'export CSV est réservé à l'administrateur et au gérant.

Les statuts affichés sont :

| Badge | Signification |
|---|---|
| **Encaissée** | Vente au comptant (espèces ou Mobile Money) validée. |
| **Crédit en cours** | Vente à crédit dont le reste dû est supérieur à 0. |
| **Soldée** | Vente à crédit entièrement remboursée (reste = 0). |
| **Annulée** | Vente annulée par l'administrateur avec motif ; elle reste consultable mais ne compte plus dans le chiffre d'affaires. |

### 3.7. Annuler une vente (Administrateur uniquement)

1. Ouvrir la vente (historique → œil) puis, dans la colonne de droite, la carte **Annuler la vente**.
2. Saisir un **motif** (3 caractères minimum) et cliquer sur **Annuler cette vente**, puis confirmer.
3. La vente passe au statut **Annulée** ; elle n'est pas supprimée (RG11). Le stock de chaque produit est restitué par un mouvement d'ajustement motivé, et l'opération est inscrite au journal des actions.

> Si la vente à crédit comporte des remboursements valides, l'annulation est refusée : il faut d'abord annuler les remboursements concernés (voir § 5.4). Les boutons d'annulation ne sont visibles que pour l'administrateur ; un gérant ou un vendeur qui tenterait l'action est refusé par le serveur.

### 3.8. Exporter l'historique (Administrateur et Gérant)

Sur l'écran **Historique des ventes**, le bouton **Exporter en CSV (Excel)** télécharge un fichier `ventes_mbote_AAAA-MM-JJ_HHMMSS.csv` contenant les ventes correspondant aux filtres en cours (séparateur `;`, encodage UTF-8 avec BOM, ouvrable directement dans Excel). L'export est tracé dans le journal.

---

## 4. Clients & crédits

### 4.1. Consulter les clients

Menu **Clients & crédits** :

![Clients & crédits](captures/18-clients.png)

- la liste présente chaque client avec ses initiales, son téléphone, son quartier, son plafond, sa **dette actuelle**, son crédit disponible et son statut (Endetté / À jour) ;
- les filtres permettent de rechercher par nom ou téléphone, de filtrer par statut (endettés / à jour) ou par quartier ;
- les boutons **Rappel WhatsApp** et **Rappel SMS** ouvrent un message pré-rempli à destination du client (voir § 4.4) ;
- les actions par ligne : fiche (œil), modifier (crayon), rembourser (si dette > 0).

Les liens **Débiteurs** et **Tous les clients** permettent de trier la liste par dette décroissante ou par nom.

### 4.2. Fiche client

Un clic sur l'œil (ou sur le nom) ouvre la fiche :

![Fiche client](captures/19-client-fiche.png)

On y trouve :

- l'identité (nom, téléphone, quartier, date d'inscription) et les actions **Modifier la fiche**, **Rappel WhatsApp**, **Rappel SMS** ;
- la **situation du crédit** : plafond, dette actuelle, crédit disponible, jauge d'utilisation ;
- les indicateurs : nombre de ventes, total acheté, total remboursé, dernière vente ;
- l'historique des **ventes à crédit** avec pour chacune le montant, l'acompte, le remboursé, le reste et les actions (voir la vente, rembourser) ;
- l'historique des **remboursements** reçus.

### 4.3. Créer ou modifier un client

1. Bouton **Nouveau client** (ou crayon sur la fiche / dans la liste).
2. Renseigner : **nom** (obligatoire), **téléphone** (format international de préférence, ex. `+242 06 412 10 10`), **quartier**, **plafond de crédit** en FCFA.
3. Enregistrer. Le plafond peut être modifié à tout moment ; il ne peut pas être inférieur à la dette actuelle (sinon le client serait immédiatement en dépassement).

> Un client ayant des ventes ne peut pas être supprimé (il n'existe d'ailleurs pas de bouton de suppression) : il reste rattaché à son historique.

### 4.4. Rappels de dette (bonus)

Sur la liste des clients, la fiche client, le tableau de bord et les rapports, l'icône verte (WhatsApp) ou bleue (SMS) prépare un message contenant le nom du client, le montant de sa dette, le nom de la boutique et son téléphone :

- **Rappel WhatsApp** ouvre `https://wa.me/<numéro>?text=<message>` dans un nouvel onglet (WhatsApp Web ou l'application) ;
- **Rappel SMS** ouvre `sms:<numéro>?body=<message>` (l'application Messages du téléphone ou du PC).

Le message est pré-rempli mais c'est l'utilisateur qui l'envoie depuis WhatsApp ou sa messagerie : aucun envoi automatique n'est effectué. Le numéro doit être au format international (indicatif +242…).

---

## 5. Remboursements

### 5.1. Encaisser un remboursement

Menu **Remboursements** :

![Remboursements](captures/20-remboursements.png)

1. Dans la carte **Encaisser un remboursement** (à gauche), sélectionner la vente à crédit :
   - soit en cliquant sur un crédit dans la liste **Crédits en cours** (en bas à gauche ; un champ permet de filtrer par client, téléphone ou n° de vente) ;
   - soit en arrivant depuis une vente (**Rembourser**) ou depuis un reçu.
2. La vente sélectionnée s'affiche : client, n° de vente, total, acompte, déjà remboursé et **reste dû**.
3. Saisir le **montant reçu** (entier, strictement positif, inférieur ou égal au reste — RG8). Des raccourcis sont proposés : **Solder le crédit**, **Moitié**, **10 000 FCFA**, **5 000 FCFA**.
4. Choisir le **mode de remboursement** : Espèces ou Mobile Money.
5. Vérifier l'aperçu (**Reste dû actuel**, **Montant encaissé**, **Nouveau reste**), puis cliquer sur **Encaisser le remboursement**.
6. L'application ouvre directement le **reçu de remboursement** (ticket 80 mm) : il indique le montant encaissé, le mode, l'agent et le **reste dû sur la vente** après l'opération. Cliquer sur le bouton **Imprimer le reçu** de l'onglet pour imprimer ou enregistrer en PDF, puis revenir à la liste des remboursements.

Le remboursement reçoit un numéro `R-xxxx`. Le reste dû est recalculé et la vente passe automatiquement au statut **Soldée** lorsque le reste atteint 0 (RG7). Le reçu reste accessible à tout moment par l'icône imprimante de l'historique.

### 5.2. Historique des remboursements

À droite, l'historique paginé liste tous les remboursements : reçu, vente / client, mode, agent, montant, statut. Filtres disponibles : recherche (n° de reçu, vente ou client), statut (Validé / Annulé), période (Du / Au). L'icône imprimante ouvre le reçu de remboursement.

### 5.3. Reçu de remboursement

Le reçu (format ticket 80 mm) porte le nom, l'adresse et le téléphone de la boutique, le titre **REÇU DE REMBOURSEMENT**, le numéro `R-xxxx`, la date, le client, la vente concernée, le montant remboursé, le mode, l'agent, le total déjà remboursé et le **reste dû sur la vente** après l'opération (ou la mention de vente soldée).

### 5.4. Annuler un remboursement (Administrateur uniquement)

1. Dans l'historique des remboursements (ou dans la carte Remboursements de la vente), cliquer sur la croix de la ligne concernée.
2. Saisir le **motif** (obligatoire) et confirmer.

Le remboursement passe au statut **Annulé** et reste visible (barré) dans l'historique ; il ne compte plus dans le total remboursé. Si la vente était **Soldée**, elle redevient **Crédit en cours** avec un reste égal au montant annulé. L'annulation est tracée dans le journal.

---

## 6. Produits & catégories

### 6.1. Consulter le catalogue

Menu **Produits** :

![Produits & catégories](captures/14-produits.png)

- **indicateurs** en haut : nombre de produits, valeur du stock au prix d'achat (et au prix de vente), produits en alerte, ruptures ;
- **filtres** : recherche (nom, code-barres, code produit), catégorie, statut (actifs / inactifs / tous), alerte de stock, tri (nom A→Z, stock croissant / décroissant, valeur du stock, plus récents) ;
- **tableau** : photo, désignation, code et unité, catégorie, prix d'achat, prix de vente, **marge** (pourcentage et montant), stock avec seuil et jauge, statut (En stock / Critique / Rupture / Inactif), actions.

**Actions par ligne** :

- **crayon** : modifier la fiche produit ;
- **croix / coche** : désactiver ou réactiver le produit. Un produit désactivé n'apparaît plus dans la caisse mais reste dans l'historique ;
- **flèches** : ouvrir les mouvements de stock filtrés sur ce produit (accès à l'ajustement).

> Un vendeur peut consulter le catalogue, mais les boutons de création, de modification et de désactivation ne sont pas affichés pour lui (et sont refusés côté serveur).

### 6.2. Créer ou modifier un produit

Bouton **Nouveau produit** (ou crayon sur une ligne) :

![Formulaire produit](captures/15-produit-formulaire.png)

| Champ | Règle |
|---|---|
| **Code produit / code-barres** | Obligatoire, unique (ex. `PRD-042`). Peut être un code-barres réel. |
| **Désignation** | Obligatoire (2 à 120 caractères). |
| **Catégorie** | Obligatoire. |
| **Unité** | pièce, paquet, sac, bouteille, sachet… |
| **Prix d'achat (FCFA)** | Entier ≥ 0. |
| **Prix de vente (FCFA)** | Entier, **obligatoirement supérieur ou égal au prix d'achat** (RG2). |
| **Seuil d'alerte** | Quantité à partir de laquelle le produit déclenche une alerte (stock ≤ seuil). |
| **Stock initial** | À la **création** uniquement : quantité en stock au moment de la mise en catalogue. Un mouvement d'entrée « Stock initial » est créé (RG4). Ensuite, le stock ne se modifie que par les ventes, les approvisionnements ou un ajustement motivé. |
| **Photo** | Facultatif : JPG, PNG ou WebP, 2 Mo maximum. Sans photo, une vignette avec l'initiale du produit est affichée. |
| **Actif** | Coché par défaut : le produit est proposé à la caisse. |

La marge est calculée automatiquement à partir des deux prix. À l'enregistrement, les contrôles HTML5 **et** serveur s'appliquent ; les erreurs s'affichent en rouge sous le champ ou dans un message en haut du formulaire.

### 6.3. Gérer les catégories

Bouton **Gérer les catégories** (sur l'écran Produits) ou menu **Catégories** :

![Catégories](captures/16-categories.png)

- créer une catégorie (nom + description facultative) ;
- modifier son nom ou sa description (bouton crayon) ;
- supprimer une catégorie **uniquement si aucun produit ne s'y rattache**. Le message « Impossible de supprimer cette catégorie : des produits y sont encore rattachés » s'affiche sinon.

---

## 7. Fournisseurs & approvisionnements

### 7.1. Fournisseurs

Menu **Fournisseurs** :

![Fournisseurs](captures/17-fournisseurs.png)

- liste des fournisseurs avec téléphone, adresse et colonne **Achats** (montant total acheté et nombre d'approvisionnements, cliquable pour filtrer l'historique sur ce fournisseur) ;
- bouton **Nouveau fournisseur** ; actions : modifier, supprimer (refusée si le fournisseur a des approvisionnements) ;
- recherche par nom, téléphone ou adresse.

### 7.2. Enregistrer un approvisionnement

Menu **Approvisionnements** → **Nouvel approvisionnement** (ou bouton **Approvisionner** depuis l'écran Produits) :

![Approvisionnements](captures/21-approvisionnements.png)

1. Choisir le **fournisseur** et la **date** (par défaut aujourd'hui).
2. Ajouter les lignes avec le bouton **Ajouter une ligne** : pour chaque ligne, choisir le **produit**, saisir la **quantité** et le **prix d'achat unitaire** (pré-rempli avec le prix d'achat actuel du produit).
3. Le **total** se calcule automatiquement (Σ quantité × prix d'achat) et s'affiche en bas.
4. Cliquer sur **Enregistrer l'approvisionnement**. Le serveur contrôle : fournisseur existant, au moins une ligne, quantités > 0, prix d'achat unitaire ≤ prix de vente du produit (RG2).
5. En cas de succès : l'approvisionnement numéroté `A-xxxx` est créé, le stock de chaque produit augmente, le prix d'achat du produit est mis à jour, un mouvement d'entrée motivé est créé pour chaque ligne, et l'action est journalisée.

### 7.3. Consulter et annuler un approvisionnement

Un clic sur **Détail** (ou sur le numéro) ouvre la fiche :

![Détail d'un approvisionnement](captures/22-appro-detail.png)

On y voit le fournisseur, la date, l'agent, le total, les lignes (produit, quantité, prix unitaire, sous-total) et le statut.

**Annuler** (Administrateur uniquement, carte en bas de la fiche) : saisir un motif obligatoire. L'approvisionnement passe au statut **Annulé**, reste consultable, et le stock de chaque ligne est diminué en sens inverse (mouvement d'ajustement motivé). L'annulation est **refusée si le stock actuel d'un produit est inférieur à la quantité entrée** (pour éviter un stock négatif) avec le message « Annulation impossible : le stock actuel de “…” (n) est inférieur à la quantité entrée (m). Des produits ont déjà été vendus. » Il faut alors régulariser par un approvisionnement ou un ajustement.

---

## 8. Mouvements de stock

Menu **Mouvements de stock** :

![Mouvements de stock](captures/23-stock.png)

- **indicateurs** : valeur totale du stock au prix d'achat, valeur de vente potentielle au prix de vente, produits en alerte, ruptures de stock ;
- **filtres** : recherche (produit ou motif), type de mouvement (entrée / sortie / ajustement), période (Du / Au) ;
- **tableau** : date, produit, type, quantité signée (+ entrée, − sortie, ± ajustement), motif, auteur. Les lignes d'ajustement sont mises en évidence ;
- **pagination** (12 mouvements par page).

Chaque variation de stock est **toujours** accompagnée d'un mouvement motivé (RG4) : vente (sortie « Vente V-xxxx »), approvisionnement (entrée « Approvisionnement A-xxxx »), stock initial (entrée), annulation de vente (ajustement « Annulation vente V-xxxx »). Aucun mouvement ne peut être supprimé ni modifié.

### 8.1. Ajuster le stock (Administrateur et Gérant)

1. Cliquer sur **Ajuster le stock** (ou sur l'icône flèches d'un produit dans la liste Produits).
2. Dans le formulaire, choisir le **produit** (si ce n'est pas déjà fait), saisir la **nouvelle quantité constatée** et le **motif** (obligatoire, 3 caractères minimum : « Inventaire du 31/12 », « Casse constatée », « Perte », « Don »…).
3. L'aperçu affiche l'ancienne quantité, la nouvelle et l'**écart** (positif ou négatif).
4. Valider : le stock est mis à la nouvelle valeur et un mouvement `ajustement` avec l'écart signé, le motif, l'auteur et la date est créé.

> Le stock affiché dans le catalogue est un cache : il est toujours égal à la somme des mouvements du produit. Les tests automatisés le vérifient pour les 41 produits.

---

## 9. Dépenses

Menu **Dépenses** (Administrateur et Gérant) :

![Dépenses](captures/24-depenses.png)

- **indicateurs** : total des dépenses sur la période filtrée, nombre de dépenses, dépense moyenne, catégorie la plus utilisée ;
- **formulaire à gauche** : **Enregistrer une dépense** — libellé, catégorie (Loyer, Salaires, Transport, Électricité & eau, Fournitures, Entretien, Télécommunications, Autres), montant en FCFA (entier > 0), date ;
- **filtres** : recherche, catégorie, période (Du / Au) ;
- **tableau** : date, libellé, catégorie, montant, agent, actions ;
- **panneau de répartition par catégorie** : montants et parts de chaque catégorie sur la période.

**Actions** :

- **crayon** : charge la dépense dans le formulaire pour modification (le bouton devient **Enregistrer les modifications**) ;
- **corbeille** : suppression, **réservée à l'Administrateur** (une confirmation est demandée, l'opération est inscrite au journal).

Toute dépense de la période est automatiquement déduite dans le calcul du bénéfice net (RG10 : bénéfice net = Σ marges brutes − Σ dépenses).

---

## 10. Tableau de bord et rapports

### 10.1. Rapports

Menu **Rapports** :

![Rapports & statistiques](captures/25-rapports.png)

1. Choisir la **période** : dates **Du** / **Au** ou raccourcis **7 derniers jours**, **30 derniers jours**, **Mois en cours**, puis cliquer sur **Analyser la période**.
2. Lire les indicateurs : **Chiffre d'affaires**, **Marge brute**, **Dépenses**, **Bénéfice net** (marge − dépenses, RG10).
3. Explorer les graphiques et classements :
   - **Chiffre d'affaires & marge brute** : évolution sur la période ;
   - **Top 5 des produits vendus** (par quantité et par marge) ;
   - **Répartition des règlements** (espèces, Mobile Money, crédit) ;
   - **Dépenses par catégorie** ;
   - **Clients les plus endettés**, avec boutons de rappel WhatsApp et accès à la fiche client ;
   - **Synthèse de la période** et **Du chiffre d'affaires au bénéfice net** (marge brute − dépenses).
4. **Exporter en PDF** ou **Imprimer le rapport** : le rapport s'ouvre dans un nouvel onglet en version imprimable A4. Dans cet onglet, cliquer sur **Imprimer / Enregistrer en PDF** puis, dans la boîte d'impression du navigateur, choisir l'imprimante ou « Enregistrer au format PDF ».

> Les ventes annulées sont exclues du chiffre d'affaires, des marges et des classements. Les remboursements annulés ne sont pas comptés dans les remboursements.

### 10.2. Rapport imprimable

![Rapport imprimable A4](captures/26-rapport-impression.png)

Le rapport A4 reprend l'en-tête de la boutique, la période, les indicateurs, le détail par produit et par catégorie, les clients endettés et les dépenses. Il est optimisé pour l'impression (noir et blanc lisible, sans barre latérale ni boutons) par la feuille `print.css`.

### 10.3. Reçus (ticket 80 mm)

Le bouton **Imprimer le reçu** d'une vente ouvre le reçu dans un nouvel onglet au format **ticket de caisse 80 mm** : nom, adresse et téléphone de la boutique, numéro, date, client, lignes (ou montant remboursé), total, acompte/reste pour un crédit, message de remerciement (modifiable dans les paramètres). Dans cet onglet, le bouton **Imprimer le reçu** lance la boîte d'impression du navigateur (« Enregistrer au format PDF » pour exporter).

---

## 11. Administration

Ces trois écrans sont réservés à l'**Administrateur**.

### 11.1. Journal des actions

Menu **Journal des actions** :

![Journal des actions](captures/27-journal.png)

- liste horodatée de toutes les actions sensibles : connexions, ventes, remboursements, approvisionnements, ajustements, dépenses, créations, modifications, suppressions, annulations, exports ;
- colonnes : date, utilisateur (avatar et rôle), action (badge coloré), entité, détails ;
- filtres : utilisateur, action, entité, période (Du / Au), recherche plein texte ;
- pagination.

Le journal est en lecture seule : aucune action ne permet de le modifier ou de le supprimer.

### 11.2. Utilisateurs & rôles

Menu **Utilisateurs & rôles** :

![Utilisateurs & rôles](captures/28-utilisateurs.png)

- **cartes des rôles** : rappel des droits de chaque rôle (administrateur, gérant, vendeur) ;
- **créer un utilisateur** : nom complet, identifiant de connexion (3 à 30 caractères : lettres minuscules, chiffres, point, tiret, underscore), rôle, état du compte (actif / désactivé), mot de passe (6 caractères minimum, stocké haché par `password_hash`) ;
- **comptes utilisateurs** : liste avec rôle, nombre de ventes, dernière connexion, statut et action **modifier** (crayon) ;
- dans la fenêtre de modification : changer le nom, le rôle, l'état, et **réinitialiser le mot de passe** en saisissant un nouveau mot de passe (laisser vide pour ne pas le changer).

**Protections** : impossible de désactiver son propre compte, de se retirer le rôle administrateur, ou de désactiver / rétrograder le dernier administrateur actif.

### 11.3. Paramètres boutique

Menu **Paramètres boutique** :

![Paramètres boutique](captures/29-parametres.png)

| Paramètre | Utilisation |
|---|---|
| **Nom de la boutique** | En-tête des reçus et rapports, barre latérale. |
| **Adresse / quartier** | En-tête des reçus et rapports. |
| **Téléphone** | Reçus et message de rappel WhatsApp / SMS. |
| **Message affiché sur les reçus** | Message de remerciement en bas du ticket (200 caractères max ; laisser vide pour le message par défaut). |
| **Objectif mensuel de chiffre d'affaires** | Jauge « Objectif du mois » du tableau de bord et de la barre latérale (0 désactive l'objectif). |

Le panneau de droite montre un **aperçu du reçu** (ticket 80 mm) et la jauge de l'objectif. Les paramètres sont enregistrés dans `config/boutique.json` et chaque modification est inscrite au journal. Les reçus déjà imprimés conservent les informations de l'époque ; les prochains utilisent les nouvelles valeurs.

---

## 12. Sur smartphone et tablette

L'application est **responsive** : elle s'adapte à la taille de l'écran, sans installation.

| Tableau de bord mobile | Menu mobile (tiroir) | Caisse mobile |
|---|---|---|
| ![Tableau de bord mobile](captures/03-tableau-de-bord-mobile.png) | ![Menu mobile](captures/04-menu-mobile.png) | ![Caisse mobile](captures/09-caisse-mobile.png) |

- **Menu** : sur mobile et tablette, la barre latérale est masquée. Le bouton ☰ en haut à gauche ouvre un **tiroir** contenant le même menu ; un clic à côté le referme.
- **Caisse** : sur petit écran, le **panier passe au-dessus** du catalogue pour rester visible pendant que l'on choisit les produits ; la grille passe à 2 colonnes.
- **Tablettes** : la caisse affiche le catalogue et le panier côte à côte.

![Caisse sur tablette](captures/10-caisse-tablette.png)

- Les tableaux larges défilent horizontalement sans casser la page ; les filtres se replient en blocs.
- L'application fonctionne dans le navigateur d'un téléphone connecté au même réseau que le poste XAMPP (adresse `http://<IP-du-poste>/mbote-gestion/`).

---

## 13. Messages fréquents et que faire ?

| Message affiché | Cause | Que faire |
|---|---|---|
| **Identifiant ou mot de passe incorrect, ou compte désactivé.** | Saisie erronée ou compte désactivé. | Vérifier la casse du mot de passe ; contacter l'administrateur (compte désactivé ou mot de passe à réinitialiser). |
| **Veuillez vous connecter pour accéder à cette page.** | Session expirée ou page ouverte sans connexion. | Se reconnecter. |
| **Session expirée ou jeton de sécurité invalide. Veuillez réessayer.** | Page restée ouverte trop longtemps, ou formulaire renvoyé après déconnexion. | Recharger la page et recommencer l'action. |
| **Accès refusé : votre rôle (…) ne permet pas d'utiliser cette fonction.** | Tentative d'accès à un écran ou une action réservée à un autre rôle. | Utiliser uniquement les écrans de son rôle (voir § 14). |
| **Stock insuffisant pour « … » : n en stock, m demandé(s). Vente refusée (RG3).** | Quantité demandée supérieure au stock (RG3). | Réduire la quantité ou réapprovisionner le produit. |
| **Une vente à crédit doit obligatoirement être rattachée à un client (RG5).** | Mode Crédit sans client sélectionné. | Choisir un client dans la liste. |
| **Plafond de crédit dépassé pour … (RG6) : dette actuelle … + nouveau crédit … > plafond …** | La dette du client plus le reste de la vente dépassent son plafond (RG6). | Augmenter l'acompte, réduire le panier, ou encaisser un remboursement. |
| **Remboursement refusé (RG8) : … dépasse le reste dû de … pour la vente V-xxxx.** | Montant supérieur au reste de la vente. | Saisir au maximum le reste affiché (bouton « Solder le crédit »). |
| **Cette vente à crédit comporte des remboursements valides : annulez d'abord les remboursements concernés.** | Tentative d'annulation d'une vente déjà partiellement remboursée (RG11). | Annuler d'abord les remboursements valides de cette vente, puis la vente. |
| **Annulation impossible : le stock actuel de « … » (n) est inférieur à la quantité entrée (m). Des produits ont déjà été vendus.** | Une partie des produits entrés a déjà été vendue. | Régulariser le stock ou ne pas annuler. |
| **Impossible de supprimer cette catégorie : des produits y sont encore rattachés.** | La catégorie n'est pas vide. | Déplacer ou désactiver les produits concernés, ou conserver la catégorie. |
| **Le prix de vente (…) ne peut pas être inférieur au prix d'achat (…) - RG2.** | Incohérence des prix. | Corriger le prix de vente ou le prix d'achat. |
| **Le motif de l'ajustement est obligatoire (3 caractères minimum) - RG4.** (ou motif d'annulation - RG11) | Annulation ou ajustement sans motif. | Saisir un motif explicite. |
| **Le nouveau plafond (…) ne peut pas être inférieur à la dette actuelle du client (…).** | Le plafond saisi est inférieur à ce que le client doit déjà. | Saisir un plafond au moins égal à la dette actuelle. |
| **Le stock de « … » est déjà de n : aucun ajustement nécessaire.** | Ajustement saisi avec la quantité déjà en stock. | Laisser le stock tel quel ou saisir une quantité différente. |

---

## 14. Aide-mémoire par rôle

### 14.1. Vendeur / Caissier

| Peut faire | Ne peut pas faire |
|---|---|
| Vendre au comptant (espèces, Mobile Money) et à crédit | Accéder au tableau de bord, aux rapports, aux dépenses, aux fournisseurs, aux approvisionnements, aux catégories, aux utilisateurs, aux paramètres, au journal |
| Encaisser des remboursements et imprimer les reçus | Voir les ventes des autres vendeurs |
| Consulter le catalogue, le stock, les clients et leur situation | Créer / modifier / désactiver un produit, ajuster le stock |
| Utiliser les rappels WhatsApp / SMS depuis la fiche client | Exporter l'historique en CSV |
| | Annuler une vente, un remboursement ou un approvisionnement |

### 14.2. Gérant

| Peut faire | Ne peut pas faire |
|---|---|
| Tout ce que fait le vendeur | Gérer les utilisateurs et les rôles |
| Gérer produits, catégories, fournisseurs, approvisionnements | Modifier les paramètres de la boutique |
| Ajuster le stock, enregistrer et modifier les dépenses | Consulter le journal des actions |
| Gérer les clients et leur plafond | Annuler une vente, un approvisionnement ou un remboursement |
| Consulter le tableau de bord, les rapports, le rapport A4 et exporter en PDF | Supprimer une dépense |
| Exporter l'historique des ventes en CSV | |

### 14.3. Administrateur

L'administrateur peut **tout** faire : les actions du gérant et du vendeur, plus la gestion des utilisateurs et des rôles, les paramètres de la boutique, le journal des actions, la suppression des dépenses (tracée) et les annulations motivées (vente, remboursement, approvisionnement). Il ne peut pas désactiver son propre compte ni retirer le dernier administrateur actif.

---

### Scénario de prise en main en 5 minutes

1. Se connecter avec `vendeur` / `vendeur123` → ajouter 2 produits au panier → valider en espèces → ouvrir le reçu.
2. Choisir le mode **Crédit**, sélectionner **Mme Sylvie Ondongo**, saisir 200 FCFA d'acompte, valider.
3. Aller dans **Remboursements**, choisir le crédit créé, encaisser 300 FCFA, imprimer le reçu.
4. Se déconnecter, se connecter avec `gerant` / `gerant123` → **Tableau de bord**, **Rapports** (mois en cours), **Produits**, **Stock**.
5. Se déconnecter, se connecter avec `admin` / `admin123` → **Journal des actions** pour retrouver toutes les opérations du scénario, **Paramètres boutique**, **Utilisateurs & rôles**.

---

*Document rédigé dans le cadre du projet PW2 — Mboté Gestion, IBanT, 2026-2027.*
