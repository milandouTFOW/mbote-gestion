<?php
/**
 * Modèle Catégorie de produits.
 */
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Categorie
{
    public static function all(): array
    {
        return Database::pdo()->query(
            'SELECT c.*, (SELECT COUNT(*) FROM produits p WHERE p.categorie_id = c.id) AS nb_produits
             FROM categories c ORDER BY c.nom'
        )->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM categories WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function nomExists(string $nom, ?int $exceptId = null): bool
    {
        if ($exceptId === null) {
            $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM categories WHERE nom = :nom');
            $stmt->execute(['nom' => $nom]);
        } else {
            $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM categories WHERE nom = :nom AND id <> :id');
            $stmt->execute(['nom' => $nom, 'id' => $exceptId]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function create(string $nom, string $description = ''): int
    {
        $stmt = Database::pdo()->prepare('INSERT INTO categories (nom, description) VALUES (:nom, :description)');
        $stmt->execute(['nom' => $nom, 'description' => $description]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function update(int $id, string $nom, string $description = ''): void
    {
        Database::pdo()->prepare('UPDATE categories SET nom = :nom, description = :description WHERE id = :id')
            ->execute(['nom' => $nom, 'description' => $description, 'id' => $id]);
    }

    public static function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM produits WHERE categorie_id = :id');
        $stmt->execute(['id' => $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            throw new \DomainException('Impossible de supprimer cette catégorie : des produits y sont encore rattachés.');
        }
        Database::pdo()->prepare('DELETE FROM categories WHERE id = :id')->execute(['id' => $id]);
    }
}
