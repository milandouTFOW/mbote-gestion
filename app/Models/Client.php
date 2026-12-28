<?php
/**
 * Modèle Client : fiche, plafond de crédit, dette calculée (RG7).
 * La dette n'est jamais stockée : elle est toujours recalculée :
 *   reste = montant_total − acompte − Σ remboursements valides
 * pour les ventes à crédit non annulées.
 */
declare(strict_types=1);

namespace App\Models;

use App\Core\Audit;
use App\Core\Database;
use DomainException;

final class Client
{
    /** Sous-requête : total remboursé (remboursements valides) par vente. */
    private const SUB_REMBOURSEMENTS = "SELECT vente_id, SUM(montant) AS total FROM remboursements WHERE statut = 'valide' GROUP BY vente_id";

    /** Sous-requête : dette par client (ventes à crédit non annulées, reste > 0). */
    private const SUB_DETTES = "SELECT v.client_id, SUM(v.montant_total - v.acompte - COALESCE(r.total, 0)) AS dette
        FROM ventes v
        LEFT JOIN (" . self::SUB_REMBOURSEMENTS . ") r ON r.vente_id = v.id
        WHERE v.mode = 'credit' AND v.statut <> 'annulee' AND v.client_id IS NOT NULL
          AND (v.montant_total - v.acompte - COALESCE(r.total, 0)) > 0
        GROUP BY v.client_id";

    /** Dette actuelle d'un client (RG7). */
    public static function dette(int $clientId): int
    {
        $stmt = Database::pdo()->prepare(
            "SELECT COALESCE(SUM(v.montant_total - v.acompte - COALESCE(r.total, 0)), 0)
             FROM ventes v
             LEFT JOIN (" . self::SUB_REMBOURSEMENTS . ") r ON r.vente_id = v.id
             WHERE v.client_id = :id AND v.mode = 'credit' AND v.statut <> 'annulee'
               AND (v.montant_total - v.acompte - COALESCE(r.total, 0)) > 0"
        );
        $stmt->execute(['id' => $clientId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Liste des clients avec dette, nb ventes, total achats.
     * Filtres : q (nom/téléphone/quartier), filtre (tous|debiteurs|sans_dette), tri (dette|nom|plafond).
     */
    public static function allWithDebt(array $f = [], int $limit = 10, int $offset = 0): array
    {
        $params = [];
        $where = ['1 = 1'];
        if (!empty($f['q'])) {
            $where[] = '(c.nom LIKE :q1 OR c.telephone LIKE :q2 OR c.quartier LIKE :q3)';
            $params['q1'] = '%' . $f['q'] . '%';
            $params['q2'] = '%' . $f['q'] . '%';
            $params['q3'] = '%' . $f['q'] . '%';
        }
        if (($f['filtre'] ?? '') === 'debiteurs') {
            $where[] = 'COALESCE(d.dette, 0) > 0';
        } elseif (($f['filtre'] ?? '') === 'sans_dette') {
            $where[] = 'COALESCE(d.dette, 0) = 0';
        }
        $order = match ($f['tri'] ?? 'dette') {
            'nom'    => 'c.nom ASC',
            'plafond' => 'c.plafond_credit DESC, COALESCE(d.dette, 0) DESC',
            default  => 'COALESCE(d.dette, 0) DESC, c.nom ASC',
        };
        $whereSql = implode(' AND ', $where);
        $sql = "SELECT c.*, COALESCE(d.dette, 0) AS dette,
                       (SELECT COUNT(*) FROM ventes v WHERE v.client_id = c.id AND v.statut <> 'annulee') AS nb_ventes,
                       (SELECT COALESCE(SUM(v.montant_total), 0) FROM ventes v WHERE v.client_id = c.id AND v.statut <> 'annulee') AS total_achats
                FROM clients c
                LEFT JOIN (" . self::SUB_DETTES . ") d ON d.client_id = c.id
                WHERE {$whereSql}
                ORDER BY {$order}
                LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset;
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function count(array $f = []): int
    {
        $params = [];
        $where = ['1 = 1'];
        if (!empty($f['q'])) {
            $where[] = '(c.nom LIKE :q1 OR c.telephone LIKE :q2 OR c.quartier LIKE :q3)';
            $params['q1'] = '%' . $f['q'] . '%';
            $params['q2'] = '%' . $f['q'] . '%';
            $params['q3'] = '%' . $f['q'] . '%';
        }
        if (($f['filtre'] ?? '') === 'debiteurs') {
            $where[] = 'COALESCE(d.dette, 0) > 0';
        } elseif (($f['filtre'] ?? '') === 'sans_dette') {
            $where[] = 'COALESCE(d.dette, 0) = 0';
        }
        $sql = "SELECT COUNT(*) FROM clients c LEFT JOIN (" . self::SUB_DETTES . ") d ON d.client_id = c.id WHERE " . implode(' AND ', $where);
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public static function findWithDebt(int $id): ?array
    {
        $sql = "SELECT c.*, COALESCE(d.dette, 0) AS dette,
                       (SELECT COUNT(*) FROM ventes v WHERE v.client_id = c.id AND v.statut <> 'annulee') AS nb_ventes,
                       (SELECT COALESCE(SUM(v.montant_total), 0) FROM ventes v WHERE v.client_id = c.id AND v.statut <> 'annulee') AS total_achats,
                       (SELECT COALESCE(SUM(v.acompte), 0) FROM ventes v WHERE v.client_id = c.id AND v.statut <> 'annulee' AND v.mode = 'credit') AS total_acomptes,
                       (SELECT COALESCE(SUM(r.montant), 0) FROM remboursements r JOIN ventes v ON v.id = r.vente_id WHERE v.client_id = c.id AND r.statut = 'valide') AS total_rembourse
                FROM clients c
                LEFT JOIN (" . self::SUB_DETTES . ") d ON d.client_id = c.id
                WHERE c.id = :id";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM clients WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function allSimple(): array
    {
        return Database::pdo()->query('SELECT * FROM clients ORDER BY nom')->fetchAll();
    }

    /** Statistiques globales clients / crédits. */
    public static function stats(): array
    {
        $row = Database::pdo()->query(
            "SELECT (SELECT COUNT(*) FROM clients) AS total,
                    (SELECT COALESCE(SUM(d.dette), 0) FROM (" . self::SUB_DETTES . ") d) AS creances,
                    (SELECT COUNT(*) FROM (" . self::SUB_DETTES . ") d) AS debiteurs,
                    (SELECT COALESCE(SUM(plafond_credit), 0) FROM clients) AS plafonds"
        )->fetch();
        return [
            'total'     => (int) $row['total'],
            'creances'  => (int) $row['creances'],
            'debiteurs' => (int) $row['debiteurs'],
            'plafonds'  => (int) $row['plafonds'],
        ];
    }

    /** Clients les plus endettés (tri décroissant). */
    public static function plusEndettes(int $limit = 5): array
    {
        return Database::pdo()->query(
            "SELECT c.*, d.dette FROM (" . self::SUB_DETTES . ") d JOIN clients c ON c.id = d.client_id WHERE d.dette > 0 ORDER BY d.dette DESC LIMIT " . (int) $limit
        )->fetchAll();
    }

    /** Ventes à crédit (en cours ou soldées) d'un client, avec reste calculé. */
    public static function credits(int $clientId, bool $seulementEnCours = false): array
    {
        $sql = "SELECT v.*, u.nom AS vendeur_nom,
                       v.montant_total - v.acompte - COALESCE(r.total, 0) AS reste,
                       COALESCE(r.total, 0) AS total_rembourse
                FROM ventes v
                JOIN utilisateurs u ON u.id = v.utilisateur_id
                LEFT JOIN (" . self::SUB_REMBOURSEMENTS . ") r ON r.vente_id = v.id
                WHERE v.client_id = :id AND v.mode = 'credit' AND v.statut <> 'annulee'";
        if ($seulementEnCours) {
            $sql .= ' AND (v.montant_total - v.acompte - COALESCE(r.total, 0)) > 0';
        }
        $sql .= ' ORDER BY v.date_vente DESC';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute(['id' => $clientId]);
        return $stmt->fetchAll();
    }

    /** Remboursements valides reçus par un client (toutes ses ventes à crédit), du plus récent au plus ancien. */
    public static function remboursements(int $clientId, int $limit = 50): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT r.*, v.numero AS vente_numero, u.nom AS utilisateur_nom
             FROM remboursements r
             JOIN ventes v ON v.id = r.vente_id
             JOIN utilisateurs u ON u.id = r.utilisateur_id
             WHERE v.client_id = :id AND r.statut = 'valide'
             ORDER BY r.date_remb DESC, r.id DESC
             LIMIT " . (int) $limit
        );
        $stmt->execute(['id' => $clientId]);
        return $stmt->fetchAll();
    }

    public static function create(array $d): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO clients (nom, telephone, quartier, plafond_credit) VALUES (:nom, :telephone, :quartier, :plafond_credit)'
        );
        $stmt->execute([
            'nom'            => $d['nom'],
            'telephone'      => $d['telephone'],
            'quartier'       => $d['quartier'],
            'plafond_credit' => $d['plafond_credit'],
        ]);
        $id = (int) Database::pdo()->lastInsertId();
        Audit::log('creation', 'clients', $id, "Client {$d['nom']} créé (plafond " . fcfa($d['plafond_credit']) . ').');
        return $id;
    }

    public static function update(int $id, array $d): void
    {
        $dette = self::dette($id);
        if ($d['plafond_credit'] < $dette) {
            throw new DomainException(
                'Le nouveau plafond (' . fcfa($d['plafond_credit']) . ') ne peut pas être inférieur à la dette actuelle du client (' . fcfa($dette) . ').'
            );
        }
        Database::pdo()->prepare(
            'UPDATE clients SET nom = :nom, telephone = :telephone, quartier = :quartier, plafond_credit = :plafond_credit WHERE id = :id'
        )->execute([
            'nom'            => $d['nom'],
            'telephone'      => $d['telephone'],
            'quartier'       => $d['quartier'],
            'plafond_credit' => $d['plafond_credit'],
            'id'             => $id,
        ]);
        Audit::log('modification', 'clients', $id, "Client {$d['nom']} modifié (plafond " . fcfa($d['plafond_credit']) . ').');
    }
}
