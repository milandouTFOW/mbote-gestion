<?php
/**
 * Modèle Journal des actions (traçabilité).
 */
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Journal
{
    private static function where(array $f, array &$params): string
    {
        $w = ['1 = 1'];
        if (!empty($f['q'])) {
            $w[] = '(j.action LIKE :q1 OR j.entite LIKE :q2 OR j.details LIKE :q3 OR u.nom LIKE :q4)';
            $params['q1'] = '%' . $f['q'] . '%';
            $params['q2'] = '%' . $f['q'] . '%';
            $params['q3'] = '%' . $f['q'] . '%';
            $params['q4'] = '%' . $f['q'] . '%';
        }
        if (!empty($f['utilisateur_id'])) {
            $w[] = 'j.utilisateur_id = :utilisateur_id';
            $params['utilisateur_id'] = (int) $f['utilisateur_id'];
        }
        if (!empty($f['entite'])) {
            $w[] = 'j.entite = :entite';
            $params['entite'] = $f['entite'];
        }
        if (!empty($f['date_debut']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['date_debut'])) {
            $w[] = 'DATE(j.date_action) >= :date_debut';
            $params['date_debut'] = $f['date_debut'];
        }
        if (!empty($f['date_fin']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['date_fin'])) {
            $w[] = 'DATE(j.date_action) <= :date_fin';
            $params['date_fin'] = $f['date_fin'];
        }
        return implode(' AND ', $w);
    }

    public static function all(array $f, int $limit, int $offset): array
    {
        $params = [];
        $where = self::where($f, $params);
        $sql = "SELECT j.*, u.nom AS utilisateur_nom, r.libelle AS role
                FROM journal_actions j
                LEFT JOIN utilisateurs u ON u.id = j.utilisateur_id
                LEFT JOIN roles r ON r.id = u.role_id
                WHERE {$where}
                ORDER BY j.date_action DESC, j.id DESC
                LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset;
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function count(array $f): int
    {
        $params = [];
        $where = self::where($f, $params);
        $sql = "SELECT COUNT(*) FROM journal_actions j LEFT JOIN utilisateurs u ON u.id = j.utilisateur_id WHERE {$where}";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }
}
