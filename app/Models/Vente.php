<?php
/**
 * Modèle Vente : caisse multi-produits, règles RG2, RG3, RG5, RG6, RG9, RG11.
 * Toute vente est enregistrée dans une transaction : stock, lignes, mouvements et journal
 * sont mis à jour de façon atomique.
 */
declare(strict_types=1);

namespace App\Models;

use App\Core\Audit;
use App\Core\Database;
use DomainException;

final class Vente
{
    public const MODES = ['especes', 'mobile', 'credit'];

    /**
     * Enregistre une vente.
     *
     * @param array<int, array{produit_id:int|string, quantite:int|string}> $items
     * @return array{id:int, numero:string, total:int, reste:int}
     */
    public static function creer(int $userId, string $mode, ?int $clientId, int $acompte, array $items): array
    {
        if (!in_array($mode, self::MODES, true)) {
            throw new DomainException('Mode de règlement invalide.');
        }

        // Regroupement des lignes par produit
        $quantites = [];
        foreach ($items as $it) {
            $pid = (int) ($it['produit_id'] ?? 0);
            $qte = (int) ($it['quantite'] ?? 0);
            if ($pid <= 0 || $qte <= 0) {
                continue;
            }
            $quantites[$pid] = ($quantites[$pid] ?? 0) + $qte;
        }
        if (!$quantites) {
            throw new DomainException('Le panier est vide : ajoutez au moins un produit avant de valider.');
        }
        ksort($quantites); // ordre stable de verrouillage des lignes produits

        return Database::transaction(function (\PDO $pdo) use ($userId, $mode, $clientId, $acompte, $quantites): array {
            $lignes = [];
            $total = 0;
            $marge = 0;

            foreach ($quantites as $pid => $qte) {
                $stmt = $pdo->prepare('SELECT * FROM produits WHERE id = :id FOR UPDATE');
                $stmt->execute(['id' => $pid]);
                $p = $stmt->fetch();
                if (!$p) {
                    throw new DomainException("Produit introuvable (#{$pid}).");
                }
                if ((int) $p['actif'] !== 1) {
                    throw new DomainException("Le produit « {$p['designation']} » n'est plus disponible à la vente.");
                }
                // RG3 : vente refusée si la quantité demandée dépasse le stock disponible
                if ($qte > (int) $p['stock']) {
                    throw new DomainException(
                        "Stock insuffisant pour « {$p['designation']} » : {$p['stock']} en stock, {$qte} demandé(s). Vente refusée (RG3)."
                    );
                }
                $prixAchat = (int) $p['prix_achat'];
                $prixVente = (int) $p['prix_vente'];
                // RG9 : marge calculée avec le prix d'achat au moment de la vente
                $margeLigne = ($prixVente - $prixAchat) * $qte;
                $sousTotal = $prixVente * $qte;

                $lignes[] = [
                    'produit_id'  => $pid,
                    'designation' => $p['designation'],
                    'quantite'    => $qte,
                    'prix_vente'  => $prixVente,
                    'prix_achat'  => $prixAchat,
                    'marge_ligne' => $margeLigne,
                    'sous_total'  => $sousTotal,
                ];
                $total += $sousTotal;
                $marge += $margeLigne;
            }

            $reste = 0;
            if ($mode === 'credit') {
                // RG5 : une vente à crédit est obligatoirement rattachée à un client
                if (!$clientId) {
                    throw new DomainException('Une vente à crédit doit obligatoirement être rattachée à un client (RG5).');
                }
                $stmt = $pdo->prepare('SELECT * FROM clients WHERE id = :id FOR UPDATE');
                $stmt->execute(['id' => $clientId]);
                $client = $stmt->fetch();
                if (!$client) {
                    throw new DomainException('Client introuvable : sélectionnez un client existant pour une vente à crédit.');
                }
                if ($acompte < 0) {
                    throw new DomainException("L'acompte ne peut pas être négatif.");
                }
                if ($acompte > $total) {
                    throw new DomainException("L'acompte (" . fcfa($acompte) . ") ne peut pas dépasser le total de la vente (" . fcfa($total) . ').');
                }
                $reste = $total - $acompte;
                // RG6 : plafond de crédit — dette actuelle + nouveau crédit ≤ plafond
                if ($reste > 0) {
                    $dette = Client::dette($clientId);
                    $plafond = (int) $client['plafond_credit'];
                    if ($dette + $reste > $plafond) {
                        $disponible = max(0, $plafond - $dette);
                        throw new DomainException(
                            "Plafond de crédit dépassé pour {$client['nom']} (RG6) : dette actuelle " . fcfa($dette)
                            . ' + nouveau crédit ' . fcfa($reste) . ' > plafond ' . fcfa($plafond)
                            . ' (disponible : ' . fcfa($disponible) . ').'
                        );
                    }
                }
                $statut = $reste > 0 ? 'validee' : 'soldee';
            } else {
                $clientId = null;
                $acompte = 0;
                $statut = 'validee';
            }

            $date = now_sql();
            $stmt = $pdo->prepare(
                'INSERT INTO ventes (numero, client_id, utilisateur_id, date_vente, mode, montant_total, acompte, statut)
                 VALUES (:numero, :client_id, :utilisateur_id, :date_vente, :mode, :montant_total, :acompte, :statut)'
            );
            $stmt->execute([
                'numero'         => 'TMP-' . bin2hex(random_bytes(8)),
                'client_id'      => $clientId,
                'utilisateur_id' => $userId,
                'date_vente'     => $date,
                'mode'           => $mode,
                'montant_total'  => $total,
                'acompte'        => $acompte,
                'statut'         => $statut,
            ]);
            $venteId = (int) $pdo->lastInsertId();
            $numero = 'V-' . str_pad((string) $venteId, 4, '0', STR_PAD_LEFT);
            $pdo->prepare('UPDATE ventes SET numero = :numero WHERE id = :id')->execute(['numero' => $numero, 'id' => $venteId]);

            $insLigne = $pdo->prepare(
                'INSERT INTO lignes_vente (vente_id, produit_id, quantite, prix_vente, prix_achat, marge_ligne)
                 VALUES (:vente_id, :produit_id, :quantite, :prix_vente, :prix_achat, :marge_ligne)'
            );
            $updStock = $pdo->prepare('UPDATE produits SET stock = stock - :quantite, updated_at = :now WHERE id = :id');
            $insMvt = $pdo->prepare(
                "INSERT INTO mouvements_stock (produit_id, type, quantite, motif, utilisateur_id, date_mouvement)
                 VALUES (:produit_id, 'sortie', :quantite, :motif, :utilisateur_id, :date_mouvement)"
            );
            foreach ($lignes as $l) {
                $insLigne->execute([
                    'vente_id'   => $venteId,
                    'produit_id' => $l['produit_id'],
                    'quantite'   => $l['quantite'],
                    'prix_vente' => $l['prix_vente'],
                    'prix_achat' => $l['prix_achat'],
                    'marge_ligne' => $l['marge_ligne'],
                ]);
                $updStock->execute(['quantite' => $l['quantite'], 'now' => $date, 'id' => $l['produit_id']]);
                $insMvt->execute([
                    'produit_id'     => $l['produit_id'],
                    'quantite'       => $l['quantite'],
                    'motif'          => 'Vente ' . $numero,
                    'utilisateur_id' => $userId,
                    'date_mouvement' => $date,
                ]);
            }

            $details = "Vente {$numero} · " . mode_label($mode) . ' · total ' . fcfa($total) . ' · ' . count($lignes) . ' ligne(s)';
            if ($mode === 'credit') {
                $details .= ' · acompte ' . fcfa($acompte) . ' · reste ' . fcfa($reste);
            }
            Audit::log('vente', 'ventes', $venteId, $details);

            return ['id' => $venteId, 'numero' => $numero, 'total' => $total, 'reste' => $reste];
        });
    }

    /** Détail d'une vente avec client, vendeur et total remboursé. */
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT v.*, c.nom AS client_nom, c.telephone AS client_telephone, c.quartier AS client_quartier, c.plafond_credit,
                    u.nom AS vendeur_nom, ur.nom AS annule_par_nom,
                    (SELECT COALESCE(SUM(r.montant), 0) FROM remboursements r WHERE r.vente_id = v.id AND r.statut = 'valide') AS total_rembourse
             FROM ventes v
             LEFT JOIN clients c ON c.id = v.client_id
             JOIN utilisateurs u ON u.id = v.utilisateur_id
             LEFT JOIN utilisateurs ur ON ur.id = v.annule_par
             WHERE v.id = :id"
        );
        $stmt->execute(['id' => $id]);
        $v = $stmt->fetch();
        if (!$v) {
            return null;
        }
        $v['reste'] = 0;
        if ($v['mode'] === 'credit' && $v['statut'] !== 'annulee') {
            $v['reste'] = max(0, (int) $v['montant_total'] - (int) $v['acompte'] - (int) $v['total_rembourse']);
        } elseif ($v['mode'] === 'credit') {
            $v['reste'] = 0;
        }
        return $v;
    }

    public static function lignes(int $venteId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT lv.*, p.designation, p.code, p.unite, p.image
             FROM lignes_vente lv JOIN produits p ON p.id = lv.produit_id
             WHERE lv.vente_id = :id ORDER BY lv.id'
        );
        $stmt->execute(['id' => $venteId]);
        return $stmt->fetchAll();
    }

    public static function remboursements(int $venteId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT r.*, u.nom AS utilisateur_nom, ur.nom AS annule_par_nom
             FROM remboursements r
             JOIN utilisateurs u ON u.id = r.utilisateur_id
             LEFT JOIN utilisateurs ur ON ur.id = r.annule_par
             WHERE r.vente_id = :id ORDER BY r.date_remb DESC, r.id DESC'
        );
        $stmt->execute(['id' => $venteId]);
        return $stmt->fetchAll();
    }

    /** Clause WHERE de l'historique des ventes. */
    private static function whereHistorique(array $f, array &$params, ?int $forceVendeurId = null): string
    {
        $w = ['1 = 1'];
        if ($forceVendeurId !== null) {
            $w[] = 'v.utilisateur_id = :force_vendeur';
            $params['force_vendeur'] = $forceVendeurId;
        } elseif (!empty($f['vendeur_id'])) {
            $w[] = 'v.utilisateur_id = :vendeur_id';
            $params['vendeur_id'] = (int) $f['vendeur_id'];
        }
        if (!empty($f['client_id'])) {
            $w[] = 'v.client_id = :client_id';
            $params['client_id'] = (int) $f['client_id'];
        }
        if (!empty($f['mode']) && in_array($f['mode'], self::MODES, true)) {
            $w[] = 'v.mode = :mode';
            $params['mode'] = $f['mode'];
        }
        if (!empty($f['statut'])) {
            if ($f['statut'] === 'credit_en_cours') {
                $w[] = "v.mode = 'credit' AND v.statut = 'validee'";
            } elseif (in_array($f['statut'], ['validee', 'soldee', 'annulee'], true)) {
                $w[] = 'v.statut = :statut';
                $params['statut'] = $f['statut'];
            }
        }
        if (!empty($f['date_debut']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['date_debut'])) {
            $w[] = 'DATE(v.date_vente) >= :date_debut';
            $params['date_debut'] = $f['date_debut'];
        }
        if (!empty($f['date_fin']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['date_fin'])) {
            $w[] = 'DATE(v.date_vente) <= :date_fin';
            $params['date_fin'] = $f['date_fin'];
        }
        if (!empty($f['q'])) {
            $w[] = '(v.numero LIKE :q1 OR c.nom LIKE :q2)';
            $params['q1'] = '%' . $f['q'] . '%';
            $params['q2'] = '%' . $f['q'] . '%';
        }
        return implode(' AND ', $w);
    }

    /** Historique paginé des ventes (filtres date, vendeur, client, mode, statut, recherche). */
    public static function historique(array $f, int $limit, int $offset, ?int $forceVendeurId = null): array
    {
        $params = [];
        $where = self::whereHistorique($f, $params, $forceVendeurId);
        $sql = "SELECT v.*, c.nom AS client_nom, u.nom AS vendeur_nom,
                       (SELECT COALESCE(SUM(lv.quantite), 0) FROM lignes_vente lv WHERE lv.vente_id = v.id) AS nb_articles,
                       (SELECT COALESCE(SUM(r.montant), 0) FROM remboursements r WHERE r.vente_id = v.id AND r.statut = 'valide') AS total_rembourse
                FROM ventes v
                LEFT JOIN clients c ON c.id = v.client_id
                JOIN utilisateurs u ON u.id = v.utilisateur_id
                WHERE {$where}
                ORDER BY v.date_vente DESC, v.id DESC
                LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset;
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function countHistorique(array $f, ?int $forceVendeurId = null): int
    {
        $params = [];
        $where = self::whereHistorique($f, $params, $forceVendeurId);
        $sql = "SELECT COUNT(*) FROM ventes v LEFT JOIN clients c ON c.id = v.client_id WHERE {$where}";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** Dernières ventes (tableau de bord, caisse). */
    public static function dernieres(int $limit = 5): array
    {
        $sql = "SELECT v.*, c.nom AS client_nom, u.nom AS vendeur_nom,
                       (SELECT COALESCE(SUM(lv.quantite), 0) FROM lignes_vente lv WHERE lv.vente_id = v.id) AS nb_articles
                FROM ventes v
                LEFT JOIN clients c ON c.id = v.client_id
                JOIN utilisateurs u ON u.id = v.utilisateur_id
                ORDER BY v.date_vente DESC, v.id DESC LIMIT " . (int) $limit;
        return Database::pdo()->query($sql)->fetchAll();
    }

    /**
     * Ventes à crédit non soldées (reste > 0), avec reste recalculé (RG7).
     * Filtres : q (client, téléphone, numéro de vente), client_id.
     */
    public static function creditsEnCours(array $f = [], int $limit = 50, int $offset = 0): array
    {
        $params = [];
        $w = ["v.mode = 'credit'", "v.statut <> 'annulee'"];
        if (!empty($f['client_id'])) {
            $w[] = 'v.client_id = :client_id';
            $params['client_id'] = (int) $f['client_id'];
        }
        if (!empty($f['q'])) {
            $w[] = '(v.numero LIKE :q1 OR c.nom LIKE :q2 OR c.telephone LIKE :q3)';
            $params['q1'] = '%' . $f['q'] . '%';
            $params['q2'] = '%' . $f['q'] . '%';
            $params['q3'] = '%' . $f['q'] . '%';
        }
        $where = implode(' AND ', $w);
        $sql = "SELECT v.*, c.nom AS client_nom, c.telephone AS client_telephone, c.quartier AS client_quartier, c.plafond_credit,
                       u.nom AS vendeur_nom,
                       (SELECT COALESCE(SUM(r.montant), 0) FROM remboursements r WHERE r.vente_id = v.id AND r.statut = 'valide') AS total_rembourse,
                       (SELECT COUNT(*) FROM remboursements r WHERE r.vente_id = v.id AND r.statut = 'valide') AS nb_remboursements
                FROM ventes v
                JOIN clients c ON c.id = v.client_id
                JOIN utilisateurs u ON u.id = v.utilisateur_id
                WHERE {$where}
                  AND (v.montant_total - v.acompte - (SELECT COALESCE(SUM(r.montant), 0) FROM remboursements r WHERE r.vente_id = v.id AND r.statut = 'valide')) > 0
                ORDER BY v.date_vente DESC, v.id DESC
                LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset;
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['reste'] = (int) $r['montant_total'] - (int) $r['acompte'] - (int) $r['total_rembourse'];
        }
        unset($r);
        return $rows;
    }

    public static function countCreditsEnCours(array $f = []): int
    {
        $params = [];
        $w = ["v.mode = 'credit'", "v.statut <> 'annulee'"];
        if (!empty($f['client_id'])) {
            $w[] = 'v.client_id = :client_id';
            $params['client_id'] = (int) $f['client_id'];
        }
        if (!empty($f['q'])) {
            $w[] = '(v.numero LIKE :q1 OR c.nom LIKE :q2 OR c.telephone LIKE :q3)';
            $params['q1'] = '%' . $f['q'] . '%';
            $params['q2'] = '%' . $f['q'] . '%';
            $params['q3'] = '%' . $f['q'] . '%';
        }
        $sql = "SELECT COUNT(*) FROM ventes v JOIN clients c ON c.id = v.client_id
                WHERE " . implode(' AND ', $w) . "
                  AND (v.montant_total - v.acompte - (SELECT COALESCE(SUM(r.montant), 0) FROM remboursements r WHERE r.vente_id = v.id AND r.statut = 'valide')) > 0";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Annule une vente (Administrateur uniquement, avec motif — RG11).
     * Le stock est restitué et un mouvement de stock motivé est créé. Aucune ligne n'est supprimée.
     */
    public static function annuler(int $id, string $motif, int $adminId): string
    {
        $motif = trim($motif);
        if (mb_strlen($motif) < 3) {
            throw new DomainException("Le motif d'annulation est obligatoire (3 caractères minimum) — RG11.");
        }
        return Database::transaction(function (\PDO $pdo) use ($id, $motif, $adminId): string {
            $stmt = $pdo->prepare('SELECT * FROM ventes WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $v = $stmt->fetch();
            if (!$v) {
                throw new DomainException('Vente introuvable.');
            }
            if ($v['statut'] === 'annulee') {
                throw new DomainException("Cette vente ({$v['numero']}) est déjà annulée.");
            }
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM remboursements WHERE vente_id = :id AND statut = 'valide'");
            $stmt->execute(['id' => $id]);
            if ((int) $stmt->fetchColumn() > 0) {
                throw new DomainException('Cette vente à crédit comporte des remboursements valides : annulez d\'abord les remboursements concernés.');
            }
            $lignes = $pdo->prepare('SELECT * FROM lignes_vente WHERE vente_id = :id ORDER BY produit_id');
            $lignes->execute(['id' => $id]);
            $now = now_sql();
            $updStock = $pdo->prepare('UPDATE produits SET stock = stock + :qte, updated_at = :now WHERE id = :id');
            $insMvt = $pdo->prepare(
                "INSERT INTO mouvements_stock (produit_id, type, quantite, motif, utilisateur_id, date_mouvement)
                 VALUES (:produit_id, 'ajustement', :quantite, :motif, :utilisateur_id, :date_mouvement)"
            );
            $lockProduit = $pdo->prepare('SELECT id FROM produits WHERE id = :id FOR UPDATE');
            foreach ($lignes->fetchAll() as $l) {
                $lockProduit->execute(['id' => $l['produit_id']]);
                $updStock->execute(['qte' => $l['quantite'], 'now' => $now, 'id' => $l['produit_id']]);
                $insMvt->execute([
                    'produit_id'     => $l['produit_id'],
                    'quantite'       => (int) $l['quantite'],
                    'motif'          => "Annulation vente {$v['numero']} : {$motif}",
                    'utilisateur_id' => $adminId,
                    'date_mouvement' => $now,
                ]);
            }
            $pdo->prepare(
                "UPDATE ventes SET statut = 'annulee', motif_annulation = :motif, annule_par = :admin, date_annulation = :now WHERE id = :id"
            )->execute(['motif' => $motif, 'admin' => $adminId, 'now' => $now, 'id' => $id]);
            Audit::log('annulation', 'ventes', $id, "Annulation de la vente {$v['numero']} — motif : {$motif}");
            return (string) $v['numero'];
        });
    }
}
