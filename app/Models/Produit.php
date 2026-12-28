<?php
/**
 * Modèle Produit : catalogue, prix, stock, alertes de seuil.
 */
declare(strict_types=1);

namespace App\Models;

use App\Core\Audit;
use App\Core\Database;
use DomainException;

final class Produit
{
    /** Construit la clause WHERE commune aux listes filtrées. */
    private static function where(array $f, array &$params): string
    {
        $w = ['1 = 1'];
        if (!empty($f['q'])) {
            // Placeholders distincts : PDO en mode natif n'accepte pas un même nom plusieurs fois.
            $w[] = '(p.designation LIKE :q1 OR p.code LIKE :q2)';
            $params['q1'] = '%' . $f['q'] . '%';
            $params['q2'] = '%' . $f['q'] . '%';
        }
        if (!empty($f['categorie_id'])) {
            $w[] = 'p.categorie_id = :categorie_id';
            $params['categorie_id'] = (int) $f['categorie_id'];
        }
        if (isset($f['actif']) && $f['actif'] !== '' && $f['actif'] !== null) {
            $w[] = 'p.actif = :actif';
            $params['actif'] = (int) $f['actif'];
        }
        if (!empty($f['alerte'])) {
            $w[] = 'p.actif = 1 AND p.stock <= p.seuil_alerte';
        }
        return implode(' AND ', $w);
    }

    /** Liste paginée de produits avec catégorie. */
    public static function all(array $f = [], int $limit = 10, int $offset = 0): array
    {
        $params = [];
        $where = self::where($f, $params);
        $order = match ($f['tri'] ?? 'nom') {
            'stock_asc'  => 'p.stock ASC, p.designation ASC',
            'stock_desc' => 'p.stock DESC, p.designation ASC',
            'valeur'     => '(p.stock * p.prix_achat) DESC',
            'recent'     => 'p.id DESC',
            default      => 'p.designation ASC',
        };
        $sql = "SELECT p.*, c.nom AS categorie_nom
                FROM produits p JOIN categories c ON c.id = p.categorie_id
                WHERE {$where} ORDER BY {$order} LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset;
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function count(array $f = []): int
    {
        $params = [];
        $where = self::where($f, $params);
        $stmt = Database::pdo()->prepare("SELECT COUNT(*) FROM produits p WHERE {$where}");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT p.*, c.nom AS categorie_nom FROM produits p JOIN categories c ON c.id = p.categorie_id WHERE p.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByCode(string $code): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM produits WHERE code = :code LIMIT 1');
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function codeExists(string $code, ?int $exceptId = null): bool
    {
        if ($exceptId === null) {
            $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM produits WHERE code = :code');
            $stmt->execute(['code' => $code]);
        } else {
            $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM produits WHERE code = :code AND id <> :id');
            $stmt->execute(['code' => $code, 'id' => $exceptId]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Proposition de code automatique : PRD-040. */
    public static function prochainCode(): string
    {
        $max = (int) Database::pdo()->query('SELECT COALESCE(MAX(id), 0) FROM produits')->fetchColumn();
        do {
            $max++;
            $code = 'PRD-' . str_pad((string) $max, 3, '0', STR_PAD_LEFT);
        } while (self::codeExists($code));
        return $code;
    }

    /**
     * Produits disponibles pour la caisse (actifs, stock > 0).
     * @return array<int, array<string, mixed>>
     */
    public static function pourCaisse(): array
    {
        return Database::pdo()->query(
            'SELECT p.*, c.nom AS categorie_nom
             FROM produits p JOIN categories c ON c.id = p.categorie_id
             WHERE p.actif = 1 AND p.stock > 0
             ORDER BY c.nom, p.designation'
        )->fetchAll();
    }

    /** Statistiques du catalogue (tableau de bord produits / stock). */
    public static function stats(): array
    {
        $row = Database::pdo()->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN actif = 1 THEN 1 ELSE 0 END), 0) AS actifs,
                    COALESCE(SUM(CASE WHEN actif = 1 THEN stock * prix_achat ELSE 0 END), 0) AS valeur_achat,
                    COALESCE(SUM(CASE WHEN actif = 1 THEN stock * prix_vente ELSE 0 END), 0) AS valeur_vente,
                    COALESCE(SUM(CASE WHEN actif = 1 AND stock <= seuil_alerte THEN 1 ELSE 0 END), 0) AS alerte,
                    COALESCE(SUM(CASE WHEN actif = 1 AND stock = 0 THEN 1 ELSE 0 END), 0) AS rupture,
                    COUNT(DISTINCT categorie_id) AS categories
             FROM produits"
        )->fetch();
        return [
            'total'        => (int) $row['total'],
            'actifs'       => (int) $row['actifs'],
            'valeur_achat' => (int) $row['valeur_achat'],
            'valeur_vente' => (int) $row['valeur_vente'],
            'alerte'       => (int) $row['alerte'],
            'rupture'      => (int) $row['rupture'],
            'categories'   => (int) $row['categories'],
        ];
    }

    /** Produits en alerte de stock (tri : les plus critiques d'abord). */
    public static function enAlerte(int $limit = 0): array
    {
        $sql = 'SELECT p.*, c.nom AS categorie_nom
                FROM produits p JOIN categories c ON c.id = p.categorie_id
                WHERE p.actif = 1 AND p.stock <= p.seuil_alerte
                ORDER BY (p.stock / GREATEST(p.seuil_alerte, 1)) ASC, p.stock ASC
                LIMIT ' . (int) ($limit > 0 ? $limit : 100);
        return Database::pdo()->query($sql)->fetchAll();
    }

    /**
     * Création d'un produit. Le stock initial éventuel est tracé par un mouvement « entrée » (RG4).
     */
    public static function create(array $d, int $stockInitial, int $userId): int
    {
        if ($stockInitial < 0) {
            throw new DomainException('Le stock initial ne peut pas être négatif.');
        }
        return Database::transaction(function (\PDO $pdo) use ($d, $stockInitial, $userId): int {
            $stmt = $pdo->prepare(
                'INSERT INTO produits (code, designation, categorie_id, unite, prix_achat, prix_vente, seuil_alerte, stock, image, actif)
                 VALUES (:code, :designation, :categorie_id, :unite, :prix_achat, :prix_vente, :seuil_alerte, :stock, :image, :actif)'
            );
            $stmt->execute([
                'code'         => $d['code'],
                'designation'  => $d['designation'],
                'categorie_id' => $d['categorie_id'],
                'unite'        => $d['unite'],
                'prix_achat'   => $d['prix_achat'],
                'prix_vente'   => $d['prix_vente'],
                'seuil_alerte' => $d['seuil_alerte'],
                'stock'        => $stockInitial,
                'image'        => $d['image'] ?? null,
                'actif'        => $d['actif'] ?? 1,
            ]);
            $id = (int) $pdo->lastInsertId();
            if ($stockInitial > 0) {
                $pdo->prepare(
                    "INSERT INTO mouvements_stock (produit_id, type, quantite, motif, utilisateur_id, date_mouvement)
                     VALUES (:produit_id, 'entree', :quantite, :motif, :utilisateur_id, :date_mouvement)"
                )->execute([
                    'produit_id'     => $id,
                    'quantite'       => $stockInitial,
                    'motif'          => 'Stock initial à la création du produit',
                    'utilisateur_id' => $userId,
                    'date_mouvement' => now_sql(),
                ]);
            }
            Audit::log('creation', 'produits', $id, "Produit {$d['code']} — {$d['designation']} créé (stock initial : {$stockInitial}).");
            return $id;
        });
    }

    /**
     * Modification d'un produit (hors stock, modifiable uniquement via les mouvements).
     */
    public static function update(int $id, array $d): void
    {
        Database::transaction(function (\PDO $pdo) use ($id, $d): void {
            $stmt = $pdo->prepare(
                'UPDATE produits SET code = :code, designation = :designation, categorie_id = :categorie_id, unite = :unite,
                        prix_achat = :prix_achat, prix_vente = :prix_vente, seuil_alerte = :seuil_alerte,
                        image = :image, actif = :actif
                 WHERE id = :id'
            );
            $stmt->execute([
                'code'         => $d['code'],
                'designation'  => $d['designation'],
                'categorie_id' => $d['categorie_id'],
                'unite'        => $d['unite'],
                'prix_achat'   => $d['prix_achat'],
                'prix_vente'   => $d['prix_vente'],
                'seuil_alerte' => $d['seuil_alerte'],
                'image'        => $d['image'] ?? null,
                'actif'        => $d['actif'] ?? 1,
                'id'           => $id,
            ]);
            Audit::log('modification', 'produits', $id, "Produit {$d['code']} — {$d['designation']} modifié.");
        });
    }

    /** Active ou désactive un produit (un produit inactif n'apparaît plus en caisse). */
    public static function toggleActif(int $id): int
    {
        return Database::transaction(function (\PDO $pdo) use ($id): int {
            $stmt = $pdo->prepare('SELECT * FROM produits WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $p = $stmt->fetch();
            if (!$p) {
                throw new DomainException('Produit introuvable.');
            }
            $nouveau = (int) $p['actif'] === 1 ? 0 : 1;
            $pdo->prepare('UPDATE produits SET actif = :actif WHERE id = :id')->execute(['actif' => $nouveau, 'id' => $id]);
            Audit::log('modification', 'produits', $id, ($nouveau ? 'Produit réactivé : ' : 'Produit désactivé : ') . $p['designation']);
            return $nouveau;
        });
    }
}
