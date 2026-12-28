<?php
/**
 * Modèle Approvisionnement : entrées de stock multi-produits chez un fournisseur.
 * RG2 : le nouveau prix d'achat ne peut pas dépasser le prix de vente du produit.
 * RG11 : un approvisionnement ne se supprime pas, il s'annule (Administrateur) avec motif et trace.
 */
declare(strict_types=1);

namespace App\Models;

use App\Core\Audit;
use App\Core\Database;
use DomainException;

final class Approvisionnement
{
    private static function where(array $f, array &$params): string
    {
        $w = ['1 = 1'];
        if (!empty($f['q'])) {
            $w[] = '(a.numero LIKE :q1 OR f.nom LIKE :q2)';
            $params['q1'] = '%' . $f['q'] . '%';
            $params['q2'] = '%' . $f['q'] . '%';
        }
        if (!empty($f['fournisseur_id'])) {
            $w[] = 'a.fournisseur_id = :fournisseur_id';
            $params['fournisseur_id'] = (int) $f['fournisseur_id'];
        }
        if (!empty($f['statut']) && in_array($f['statut'], ['valide', 'annule'], true)) {
            $w[] = 'a.statut = :statut';
            $params['statut'] = $f['statut'];
        }
        if (!empty($f['date_debut']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['date_debut'])) {
            $w[] = 'DATE(a.date_appro) >= :date_debut';
            $params['date_debut'] = $f['date_debut'];
        }
        if (!empty($f['date_fin']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['date_fin'])) {
            $w[] = 'DATE(a.date_appro) <= :date_fin';
            $params['date_fin'] = $f['date_fin'];
        }
        return implode(' AND ', $w);
    }

    public static function all(array $f, int $limit, int $offset): array
    {
        $params = [];
        $where = self::where($f, $params);
        $sql = "SELECT a.*, f.nom AS fournisseur_nom, u.nom AS utilisateur_nom,
                       (SELECT COUNT(*) FROM lignes_appro la WHERE la.appro_id = a.id) AS nb_lignes
                FROM approvisionnements a
                JOIN fournisseurs f ON f.id = a.fournisseur_id
                JOIN utilisateurs u ON u.id = a.utilisateur_id
                WHERE {$where}
                ORDER BY a.date_appro DESC, a.id DESC
                LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset;
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function count(array $f): int
    {
        $params = [];
        $where = self::where($f, $params);
        $sql = "SELECT COUNT(*) FROM approvisionnements a JOIN fournisseurs f ON f.id = a.fournisseur_id WHERE {$where}";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT a.*, f.nom AS fournisseur_nom, f.telephone AS fournisseur_telephone, f.adresse AS fournisseur_adresse,
                    u.nom AS utilisateur_nom, ur.nom AS annule_par_nom
             FROM approvisionnements a
             JOIN fournisseurs f ON f.id = a.fournisseur_id
             JOIN utilisateurs u ON u.id = a.utilisateur_id
             LEFT JOIN utilisateurs ur ON ur.id = a.annule_par
             WHERE a.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function lignes(int $approId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT la.*, p.designation, p.code, p.unite, p.image, p.stock AS stock_actuel, p.prix_vente
             FROM lignes_appro la JOIN produits p ON p.id = la.produit_id
             WHERE la.appro_id = :id ORDER BY la.id'
        );
        $stmt->execute(['id' => $approId]);
        return $stmt->fetchAll();
    }

    /**
     * Enregistre un approvisionnement : entrées de stock, mise à jour du prix d'achat, mouvements motivés.
     *
     * @param array<int, array{produit_id:int|string, quantite:int|string, prix_achat_unitaire:int|string}> $lignes
     * @return array{id:int, numero:string, total:int}
     */
    public static function creer(int $fournisseurId, array $lignes, int $userId): array
    {
        // Regroupement par produit (quantités additionnées, premier prix d'achat retenu)
        $parProduit = [];
        foreach ($lignes as $l) {
            $pid = (int) ($l['produit_id'] ?? 0);
            $qte = (int) ($l['quantite'] ?? 0);
            $pu = (int) ($l['prix_achat_unitaire'] ?? 0);
            if ($pid <= 0) {
                continue;
            }
            if ($qte <= 0) {
                throw new DomainException('Chaque ligne doit avoir une quantité strictement positive.');
            }
            if ($pu <= 0) {
                throw new DomainException("Chaque ligne doit avoir un prix d'achat unitaire strictement positif.");
            }
            if (isset($parProduit[$pid])) {
                $parProduit[$pid]['quantite'] += $qte;
            } else {
                $parProduit[$pid] = ['produit_id' => $pid, 'quantite' => $qte, 'prix_achat_unitaire' => $pu];
            }
        }
        if (!$parProduit) {
            throw new DomainException("Ajoutez au moins une ligne de produit à l'approvisionnement.");
        }
        ksort($parProduit);

        return Database::transaction(function (\PDO $pdo) use ($fournisseurId, $parProduit, $userId): array {
            $stmt = $pdo->prepare('SELECT * FROM fournisseurs WHERE id = :id');
            $stmt->execute(['id' => $fournisseurId]);
            $fournisseur = $stmt->fetch();
            if (!$fournisseur) {
                throw new DomainException('Fournisseur introuvable : sélectionnez un fournisseur existant.');
            }

            $total = 0;
            $lockProduit = $pdo->prepare('SELECT * FROM produits WHERE id = :id FOR UPDATE');
            foreach ($parProduit as $pid => $l) {
                $lockProduit->execute(['id' => $pid]);
                $p = $lockProduit->fetch();
                if (!$p) {
                    throw new DomainException("Produit introuvable (#{$pid}).");
                }
                // RG2 : le prix de vente doit rester supérieur ou égal au prix d'achat
                if ((int) $l['prix_achat_unitaire'] > (int) $p['prix_vente']) {
                    throw new DomainException(
                        "Prix d'achat incohérent pour « {$p['designation']} » : " . fcfa($l['prix_achat_unitaire'])
                        . ' dépasse le prix de vente actuel (' . fcfa($p['prix_vente']) . '). Modifiez d\'abord le prix de vente (RG2).'
                    );
                }
                $parProduit[$pid]['sous_total'] = $l['quantite'] * $l['prix_achat_unitaire'];
                $parProduit[$pid]['designation'] = $p['designation'];
                $total += $parProduit[$pid]['sous_total'];
            }

            $date = now_sql();
            $pdo->prepare(
                'INSERT INTO approvisionnements (numero, fournisseur_id, utilisateur_id, date_appro, montant_total, statut)
                 VALUES (:numero, :fournisseur_id, :utilisateur_id, :date_appro, :montant_total, :statut)'
            )->execute([
                'numero'         => 'TMP-' . bin2hex(random_bytes(8)),
                'fournisseur_id' => $fournisseurId,
                'utilisateur_id' => $userId,
                'date_appro'     => $date,
                'montant_total'  => $total,
                'statut'         => 'valide',
            ]);
            $approId = (int) $pdo->lastInsertId();
            $numero = 'A-' . str_pad((string) $approId, 4, '0', STR_PAD_LEFT);
            $pdo->prepare('UPDATE approvisionnements SET numero = :numero WHERE id = :id')->execute(['numero' => $numero, 'id' => $approId]);

            $insLigne = $pdo->prepare(
                'INSERT INTO lignes_appro (appro_id, produit_id, quantite, prix_achat_unitaire) VALUES (:appro_id, :produit_id, :quantite, :prix)'
            );
            $updProduit = $pdo->prepare('UPDATE produits SET stock = stock + :quantite, prix_achat = :prix, updated_at = :now WHERE id = :id');
            $insMvt = $pdo->prepare(
                "INSERT INTO mouvements_stock (produit_id, type, quantite, motif, utilisateur_id, date_mouvement)
                 VALUES (:produit_id, 'entree', :quantite, :motif, :utilisateur_id, :date_mouvement)"
            );
            foreach ($parProduit as $l) {
                $insLigne->execute([
                    'appro_id'   => $approId,
                    'produit_id' => $l['produit_id'],
                    'quantite'   => $l['quantite'],
                    'prix'       => $l['prix_achat_unitaire'],
                ]);
                $updProduit->execute([
                    'quantite' => $l['quantite'],
                    'prix'     => $l['prix_achat_unitaire'],
                    'now'      => $date,
                    'id'       => $l['produit_id'],
                ]);
                $insMvt->execute([
                    'produit_id'     => $l['produit_id'],
                    'quantite'       => $l['quantite'],
                    'motif'          => "Approvisionnement {$numero} — {$fournisseur['nom']}",
                    'utilisateur_id' => $userId,
                    'date_mouvement' => $date,
                ]);
            }
            Audit::log('approvisionnement', 'approvisionnements', $approId, "Approvisionnement {$numero} chez {$fournisseur['nom']} · total " . fcfa($total));
            return ['id' => $approId, 'numero' => $numero, 'total' => $total];
        });
    }

    /**
     * Annule un approvisionnement (Administrateur, avec motif — RG11) : sortie de stock contraire.
     * Refusé si le stock actuel ne permet pas de retirer les quantités entrées.
     */
    public static function annuler(int $id, string $motif, int $adminId): string
    {
        $motif = trim($motif);
        if (mb_strlen($motif) < 3) {
            throw new DomainException("Le motif d'annulation est obligatoire (3 caractères minimum) — RG11.");
        }
        return Database::transaction(function (\PDO $pdo) use ($id, $motif, $adminId): string {
            $stmt = $pdo->prepare('SELECT * FROM approvisionnements WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $a = $stmt->fetch();
            if (!$a) {
                throw new DomainException('Approvisionnement introuvable.');
            }
            if ($a['statut'] === 'annule') {
                throw new DomainException("Cet approvisionnement ({$a['numero']}) est déjà annulé.");
            }
            $stmt = $pdo->prepare('SELECT * FROM lignes_appro WHERE appro_id = :id ORDER BY produit_id');
            $stmt->execute(['id' => $id]);
            $lignes = $stmt->fetchAll();
            $lock = $pdo->prepare('SELECT * FROM produits WHERE id = :id FOR UPDATE');
            foreach ($lignes as $l) {
                $lock->execute(['id' => $l['produit_id']]);
                $p = $lock->fetch();
                if ((int) $p['stock'] < (int) $l['quantite']) {
                    throw new DomainException(
                        "Annulation impossible : le stock actuel de « {$p['designation']} » ({$p['stock']}) est inférieur à la quantité entrée ({$l['quantite']}). Des produits ont déjà été vendus."
                    );
                }
            }
            $now = now_sql();
            $upd = $pdo->prepare('UPDATE produits SET stock = stock - :qte, updated_at = :now WHERE id = :id');
            $ins = $pdo->prepare(
                "INSERT INTO mouvements_stock (produit_id, type, quantite, motif, utilisateur_id, date_mouvement)
                 VALUES (:produit_id, 'ajustement', :quantite, :motif, :utilisateur_id, :date_mouvement)"
            );
            foreach ($lignes as $l) {
                $upd->execute(['qte' => $l['quantite'], 'now' => $now, 'id' => $l['produit_id']]);
                $ins->execute([
                    'produit_id'     => $l['produit_id'],
                    'quantite'       => -(int) $l['quantite'],
                    'motif'          => "Annulation appro {$a['numero']} : {$motif}",
                    'utilisateur_id' => $adminId,
                    'date_mouvement' => $now,
                ]);
            }
            $pdo->prepare(
                "UPDATE approvisionnements SET statut = 'annule', motif_annulation = :motif, annule_par = :admin, date_annulation = :now WHERE id = :id"
            )->execute(['motif' => $motif, 'admin' => $adminId, 'now' => $now, 'id' => $id]);
            Audit::log('annulation', 'approvisionnements', $id, "Annulation de l'approvisionnement {$a['numero']} — motif : {$motif}");
            return (string) $a['numero'];
        });
    }
}
