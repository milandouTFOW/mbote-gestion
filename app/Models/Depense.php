<?php
/**
 * Modèle Dépense (charges d'exploitation de la boutique).
 */
declare(strict_types=1);

namespace App\Models;

use App\Core\Audit;
use App\Core\Database;
use DomainException;

final class Depense
{
    /** Catégories proposées (le MLD stocke la catégorie comme libellé). */
    public const CATEGORIES = ['Loyer', 'Salaires', 'Transport', 'Électricité & eau', 'Fournitures', 'Entretien', 'Télécommunications', 'Autres'];

    private static function where(array $f, array &$params): string
    {
        $w = ['1 = 1'];
        if (!empty($f['categorie'])) {
            $w[] = 'd.categorie = :categorie';
            $params['categorie'] = $f['categorie'];
        }
        if (!empty($f['date_debut']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['date_debut'])) {
            $w[] = 'DATE(d.date_depense) >= :date_debut';
            $params['date_debut'] = $f['date_debut'];
        }
        if (!empty($f['date_fin']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['date_fin'])) {
            $w[] = 'DATE(d.date_depense) <= :date_fin';
            $params['date_fin'] = $f['date_fin'];
        }
        if (!empty($f['q'])) {
            $w[] = 'd.libelle LIKE :q';
            $params['q'] = '%' . $f['q'] . '%';
        }
        return implode(' AND ', $w);
    }

    public static function all(array $f, int $limit, int $offset): array
    {
        $params = [];
        $where = self::where($f, $params);
        $sql = "SELECT d.*, u.nom AS utilisateur_nom
                FROM depenses d JOIN utilisateurs u ON u.id = d.utilisateur_id
                WHERE {$where}
                ORDER BY d.date_depense DESC, d.id DESC
                LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset;
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function count(array $f): int
    {
        $params = [];
        $where = self::where($f, $params);
        $stmt = Database::pdo()->prepare("SELECT COUNT(*) FROM depenses d WHERE {$where}");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** Total des dépenses sur une période (bornes incluses). */
    public static function total(string $debut, string $fin): int
    {
        $stmt = Database::pdo()->prepare('SELECT COALESCE(SUM(montant), 0) FROM depenses WHERE DATE(date_depense) BETWEEN :debut AND :fin');
        $stmt->execute(['debut' => $debut, 'fin' => $fin]);
        return (int) $stmt->fetchColumn();
    }

    /** Répartition des dépenses par catégorie sur une période. */
    public static function parCategorie(string $debut, string $fin): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT categorie, COUNT(*) AS nb, COALESCE(SUM(montant), 0) AS total
             FROM depenses WHERE DATE(date_depense) BETWEEN :debut AND :fin
             GROUP BY categorie ORDER BY total DESC'
        );
        $stmt->execute(['debut' => $debut, 'fin' => $fin]);
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM depenses WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function creer(string $libelle, string $categorie, int $montant, string $dateDepense, int $userId): int
    {
        self::valider($libelle, $categorie, $montant, $dateDepense);
        Database::pdo()->prepare(
            'INSERT INTO depenses (libelle, categorie, montant, date_depense, utilisateur_id) VALUES (:libelle, :categorie, :montant, :date_depense, :utilisateur_id)'
        )->execute([
            'libelle'        => $libelle,
            'categorie'      => $categorie,
            'montant'        => $montant,
            'date_depense'   => $dateDepense . ' ' . date('H:i:s'),
            'utilisateur_id' => $userId,
        ]);
        $id = (int) Database::pdo()->lastInsertId();
        Audit::log('depense', 'depenses', $id, "Dépense « {$libelle} » ({$categorie}) · " . fcfa($montant));
        return $id;
    }

    public static function modifier(int $id, string $libelle, string $categorie, int $montant, string $dateDepense): void
    {
        self::valider($libelle, $categorie, $montant, $dateDepense);
        $old = self::find($id);
        if (!$old) {
            throw new DomainException('Dépense introuvable.');
        }
        Database::pdo()->prepare(
            'UPDATE depenses SET libelle = :libelle, categorie = :categorie, montant = :montant, date_depense = :date_depense WHERE id = :id'
        )->execute([
            'libelle'      => $libelle,
            'categorie'    => $categorie,
            'montant'      => $montant,
            'date_depense' => $dateDepense . ' ' . substr((string) $old['date_depense'], 11, 8),
            'id'           => $id,
        ]);
        Audit::log('modification', 'depenses', $id, "Dépense « {$libelle} » modifiée · " . fcfa($montant));
    }

    public static function supprimer(int $id): void
    {
        $old = self::find($id);
        if (!$old) {
            throw new DomainException('Dépense introuvable.');
        }
        Database::pdo()->prepare('DELETE FROM depenses WHERE id = :id')->execute(['id' => $id]);
        Audit::log('suppression', 'depenses', $id, "Dépense supprimée : « {$old['libelle']} » · " . fcfa($old['montant']));
    }

    private static function valider(string $libelle, string $categorie, int $montant, string $dateDepense): void
    {
        if (mb_strlen(trim($libelle)) < 2) {
            throw new DomainException('Le libellé de la dépense est obligatoire.');
        }
        if (!in_array($categorie, self::CATEGORIES, true)) {
            throw new DomainException('Catégorie de dépense invalide.');
        }
        if ($montant <= 0) {
            throw new DomainException('Le montant de la dépense doit être strictement positif (FCFA entier, sans décimale — RG1).');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateDepense) || strtotime($dateDepense) === false) {
            throw new DomainException('Date de dépense invalide.');
        }
    }
}
