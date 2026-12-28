<?php
/**
 * Modèle Utilisateur (rôles : administrateur, gérant, vendeur).
 */
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Utilisateur
{
    public static function findByLogin(string $login): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM utilisateurs WHERE login = :login LIMIT 1');
        $stmt->execute(['login' => $login]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findWithRole(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT u.*, r.libelle AS role FROM utilisateurs u JOIN roles r ON r.id = u.role_id WHERE u.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM utilisateurs WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Liste des utilisateurs avec rôle et nombre de ventes. */
    public static function all(): array
    {
        return Database::pdo()->query(
            'SELECT u.*, r.libelle AS role,
                    (SELECT COUNT(*) FROM ventes v WHERE v.utilisateur_id = u.id) AS nb_ventes
             FROM utilisateurs u
             JOIN roles r ON r.id = u.role_id
             ORDER BY r.id, u.nom'
        )->fetchAll();
    }

    /** @return array<int, array{id:int, libelle:string, description:string}> */
    public static function roles(): array
    {
        return Database::pdo()->query('SELECT * FROM roles ORDER BY id')->fetchAll();
    }

    public static function loginExists(string $login, ?int $exceptId = null): bool
    {
        if ($exceptId === null) {
            $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM utilisateurs WHERE login = :login');
            $stmt->execute(['login' => $login]);
        } else {
            $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM utilisateurs WHERE login = :login AND id <> :id');
            $stmt->execute(['login' => $login, 'id' => $exceptId]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function create(string $nom, string $login, string $password, int $roleId, int $actif = 1): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO utilisateurs (nom, login, mot_de_passe_hash, role_id, actif) VALUES (:nom, :login, :hash, :role_id, :actif)'
        );
        $stmt->execute([
            'nom'     => $nom,
            'login'   => $login,
            'hash'    => password_hash($password, PASSWORD_DEFAULT),
            'role_id' => $roleId,
            'actif'   => $actif,
        ]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function update(int $id, string $nom, string $login, int $roleId, int $actif, ?string $newPassword = null): void
    {
        $sql = 'UPDATE utilisateurs SET nom = :nom, login = :login, role_id = :role_id, actif = :actif';
        $params = ['nom' => $nom, 'login' => $login, 'role_id' => $roleId, 'actif' => $actif, 'id' => $id];
        if ($newPassword !== null && $newPassword !== '') {
            $sql .= ', mot_de_passe_hash = :hash';
            $params['hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }
        $sql .= ' WHERE id = :id';
        Database::pdo()->prepare($sql)->execute($params);
    }

    public static function touchLogin(int $id): void
    {
        Database::pdo()->prepare('UPDATE utilisateurs SET derniere_connexion = :now WHERE id = :id')
            ->execute(['now' => now_sql(), 'id' => $id]);
    }
}
