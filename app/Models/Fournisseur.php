<?php
/**
 * Modèle Fournisseur.
 */
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DomainException;

final class Fournisseur
{
    public static function all(): array
    {
        return Database::pdo()->query(
            'SELECT f.*,
                    (SELECT COUNT(*) FROM approvisionnements a WHERE a.fournisseur_id = f.id) AS nb_appro,
                    (SELECT COALESCE(SUM(a.montant_total), 0) FROM approvisionnements a WHERE a.fournisseur_id = f.id AND a.statut = \'valide\') AS total_achats
             FROM fournisseurs f ORDER BY f.nom'
        )->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM fournisseurs WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(string $nom, string $telephone, string $adresse): int
    {
        $stmt = Database::pdo()->prepare('INSERT INTO fournisseurs (nom, telephone, adresse) VALUES (:nom, :telephone, :adresse)');
        $stmt->execute(['nom' => $nom, 'telephone' => $telephone, 'adresse' => $adresse]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function update(int $id, string $nom, string $telephone, string $adresse): void
    {
        Database::pdo()->prepare('UPDATE fournisseurs SET nom = :nom, telephone = :telephone, adresse = :adresse WHERE id = :id')
            ->execute(['nom' => $nom, 'telephone' => $telephone, 'adresse' => $adresse, 'id' => $id]);
    }

    public static function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM approvisionnements WHERE fournisseur_id = :id');
        $stmt->execute(['id' => $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            throw new DomainException('Impossible de supprimer ce fournisseur : des approvisionnements lui sont rattachés.');
        }
        Database::pdo()->prepare('DELETE FROM fournisseurs WHERE id = :id')->execute(['id' => $id]);
    }
}
