<?php
/**
 * Modèle Mouvement de stock : historique des entrées / sorties / ajustements motivés (RG4).
 */
declare(strict_types=1);

namespace App\Models;

use App\Core\Audit;
use App\Core\Database;
use DomainException;

final class Stock
{
    private static function where(array $f, array &$params): string
    {
        $w = ['1 = 1'];
        if (!empty($f['produit_id'])) {
            $w[] = 'm.produit_id = :produit_id';
            $params['produit_id'] = (int) $f['produit_id'];
        }
        if (!empty($f['type']) && in_array($f['type'], ['entree', 'sortie', 'ajustement'], true)) {
            $w[] = 'm.type = :type';
            $params['type'] = $f['type'];
        }
        if (!empty($f['date_debut']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['date_debut'])) {
            $w[] = 'DATE(m.date_mouvement) >= :date_debut';
            $params['date_debut'] = $f['date_debut'];
        }
        if (!empty($f['date_fin']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['date_fin'])) {
            $w[] = 'DATE(m.date_mouvement) <= :date_fin';
            $params['date_fin'] = $f['date_fin'];
        }
        if (!empty($f['q'])) {
            $w[] = '(p.designation LIKE :q1 OR p.code LIKE :q2 OR m.motif LIKE :q3)';
            $params['q1'] = '%' . $f['q'] . '%';
            $params['q2'] = '%' . $f['q'] . '%';
            $params['q3'] = '%' . $f['q'] . '%';
        }
        return implode(' AND ', $w);
    }

    public static function mouvements(array $f, int $limit, int $offset): array
    {
        $params = [];
        $where = self::where($f, $params);
        $sql = "SELECT m.*, p.designation, p.code, p.unite, p.stock AS stock_actuel, u.nom AS utilisateur_nom
                FROM mouvements_stock m
                JOIN produits p ON p.id = m.produit_id
                JOIN utilisateurs u ON u.id = m.utilisateur_id
                WHERE {$where}
                ORDER BY m.date_mouvement DESC, m.id DESC
                LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset;
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function countMouvements(array $f): int
    {
        $params = [];
        $where = self::where($f, $params);
        $sql = "SELECT COUNT(*) FROM mouvements_stock m JOIN produits p ON p.id = m.produit_id WHERE {$where}";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Ajustement manuel motivé (RG4) : la quantité est portée à une nouvelle valeur.
     * L'écart (positif ou négatif) est tracé dans mouvements_stock avec son motif.
     */
    public static function ajuster(int $produitId, int $nouvelleQuantite, string $motif, int $userId): array
    {
        $motif = trim($motif);
        if (mb_strlen($motif) < 3) {
            throw new DomainException('Le motif de l\'ajustement est obligatoire (3 caractères minimum) — RG4.');
        }
        if ($nouvelleQuantite < 0) {
            throw new DomainException('La nouvelle quantité ne peut pas être négative.');
        }
        return Database::transaction(function (\PDO $pdo) use ($produitId, $nouvelleQuantite, $motif, $userId): array {
            $stmt = $pdo->prepare('SELECT * FROM produits WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $produitId]);
            $p = $stmt->fetch();
            if (!$p) {
                throw new DomainException('Produit introuvable.');
            }
            $actuel = (int) $p['stock'];
            $ecart = $nouvelleQuantite - $actuel;
            if ($ecart === 0) {
                throw new DomainException("Le stock de « {$p['designation']} » est déjà de {$actuel} : aucun ajustement nécessaire.");
            }
            $now = now_sql();
            $pdo->prepare('UPDATE produits SET stock = :stock, updated_at = :now WHERE id = :id')
                ->execute(['stock' => $nouvelleQuantite, 'now' => $now, 'id' => $produitId]);
            $pdo->prepare(
                "INSERT INTO mouvements_stock (produit_id, type, quantite, motif, utilisateur_id, date_mouvement)
                 VALUES (:produit_id, 'ajustement', :quantite, :motif, :utilisateur_id, :date_mouvement)"
            )->execute([
                'produit_id'     => $produitId,
                'quantite'       => $ecart,
                'motif'          => $motif,
                'utilisateur_id' => $userId,
                'date_mouvement' => $now,
            ]);
            Audit::log(
                'ajustement',
                'produits',
                $produitId,
                "Ajustement stock {$p['code']} — {$p['designation']} : {$actuel} → {$nouvelleQuantite} (écart " . ($ecart > 0 ? '+' : '') . "{$ecart}) — motif : {$motif}"
            );
            return ['actuel' => $actuel, 'nouveau' => $nouvelleQuantite, 'ecart' => $ecart, 'designation' => $p['designation']];
        });
    }
}
