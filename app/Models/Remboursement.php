<?php
/**
 * Modèle Remboursement : remboursement partiel ou complet d'une vente à crédit.
 * RG7 : reste = montant_total − acompte − Σ remboursements valides
 * RG8 : un remboursement ne peut jamais dépasser le reste dû.
 */
declare(strict_types=1);

namespace App\Models;

use App\Core\Audit;
use App\Core\Database;
use DomainException;

final class Remboursement
{
    public const MODES = ['especes', 'mobile'];

    /**
     * @return array{id:int, numero:string, reste_apres:int, soldee:bool, vente_id:int, vente_numero:string}
     */
    public static function creer(int $venteId, int $montant, string $mode, int $userId): array
    {
        if (!in_array($mode, self::MODES, true)) {
            throw new DomainException('Mode de remboursement invalide (espèces ou Mobile Money).');
        }
        if ($montant <= 0) {
            throw new DomainException('Le montant du remboursement doit être strictement supérieur à 0.');
        }
        return Database::transaction(function (\PDO $pdo) use ($venteId, $montant, $mode, $userId): array {
            $stmt = $pdo->prepare('SELECT v.*, c.nom AS client_nom FROM ventes v LEFT JOIN clients c ON c.id = v.client_id WHERE v.id = :id FOR UPDATE');
            $stmt->execute(['id' => $venteId]);
            $v = $stmt->fetch();
            if (!$v) {
                throw new DomainException('Vente introuvable.');
            }
            if ($v['mode'] !== 'credit') {
                throw new DomainException("La vente {$v['numero']} n'est pas une vente à crédit : aucun remboursement possible.");
            }
            if ($v['statut'] === 'annulee') {
                throw new DomainException("La vente {$v['numero']} est annulée : aucun remboursement possible.");
            }
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(montant), 0) FROM remboursements WHERE vente_id = :id AND statut = 'valide'");
            $stmt->execute(['id' => $venteId]);
            $deja = (int) $stmt->fetchColumn();
            $reste = (int) $v['montant_total'] - (int) $v['acompte'] - $deja;
            if ($v['statut'] === 'soldee' || $reste <= 0) {
                throw new DomainException("La vente {$v['numero']} est déjà soldée : aucun remboursement possible.");
            }
            // RG8 : remboursement ≤ reste dû
            if ($montant > $reste) {
                throw new DomainException(
                    'Remboursement refusé (RG8) : ' . fcfa($montant) . ' dépasse le reste dû de ' . fcfa($reste) . " pour la vente {$v['numero']}."
                );
            }
            $date = now_sql();
            $pdo->prepare(
                'INSERT INTO remboursements (numero, vente_id, utilisateur_id, date_remb, montant, mode, statut)
                 VALUES (:numero, :vente_id, :utilisateur_id, :date_remb, :montant, :mode, :statut)'
            )->execute([
                'numero'         => 'TMP-' . bin2hex(random_bytes(8)),
                'vente_id'       => $venteId,
                'utilisateur_id' => $userId,
                'date_remb'      => $date,
                'montant'        => $montant,
                'mode'           => $mode,
                'statut'         => 'valide',
            ]);
            $id = (int) $pdo->lastInsertId();
            $numero = 'R-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
            $pdo->prepare('UPDATE remboursements SET numero = :numero WHERE id = :id')->execute(['numero' => $numero, 'id' => $id]);

            $resteApres = $reste - $montant;
            $soldee = $resteApres === 0;
            if ($soldee) {
                // RG7 : la vente passe automatiquement au statut « soldée »
                $pdo->prepare("UPDATE ventes SET statut = 'soldee' WHERE id = :id")->execute(['id' => $venteId]);
            }
            Audit::log(
                'remboursement',
                'remboursements',
                $id,
                "Remboursement {$numero} de " . fcfa($montant) . " ({$mode}) sur la vente {$v['numero']} — reste après : " . fcfa($resteApres) . ($soldee ? ' — vente soldée' : '')
            );
            return [
                'id'           => $id,
                'numero'       => $numero,
                'reste_apres'  => $resteApres,
                'soldee'       => $soldee,
                'vente_id'     => $venteId,
                'vente_numero' => (string) $v['numero'],
            ];
        });
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT r.*, v.numero AS vente_numero, v.montant_total, v.acompte, v.mode AS vente_mode, v.client_id,
                    c.nom AS client_nom, c.telephone AS client_telephone,
                    u.nom AS utilisateur_nom, ur.nom AS annule_par_nom,
                    (SELECT COALESCE(SUM(r2.montant), 0) FROM remboursements r2 WHERE r2.vente_id = r.vente_id AND r2.statut = 'valide') AS total_rembourse
             FROM remboursements r
             JOIN ventes v ON v.id = r.vente_id
             LEFT JOIN clients c ON c.id = v.client_id
             JOIN utilisateurs u ON u.id = r.utilisateur_id
             LEFT JOIN utilisateurs ur ON ur.id = r.annule_par
             WHERE r.id = :id"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['reste_apres'] = max(0, (int) $row['montant_total'] - (int) $row['acompte'] - (int) $row['total_rembourse']);
        return $row;
    }

    private static function whereHistorique(array $f, array &$params): string
    {
        $w = ['1 = 1'];
        if (!empty($f['q'])) {
            $w[] = '(r.numero LIKE :q1 OR v.numero LIKE :q2 OR c.nom LIKE :q3)';
            $params['q1'] = '%' . $f['q'] . '%';
            $params['q2'] = '%' . $f['q'] . '%';
            $params['q3'] = '%' . $f['q'] . '%';
        }
        if (!empty($f['statut']) && in_array($f['statut'], ['valide', 'annule'], true)) {
            $w[] = 'r.statut = :statut';
            $params['statut'] = $f['statut'];
        }
        if (!empty($f['date_debut']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['date_debut'])) {
            $w[] = 'DATE(r.date_remb) >= :date_debut';
            $params['date_debut'] = $f['date_debut'];
        }
        if (!empty($f['date_fin']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['date_fin'])) {
            $w[] = 'DATE(r.date_remb) <= :date_fin';
            $params['date_fin'] = $f['date_fin'];
        }
        return implode(' AND ', $w);
    }

    public static function historique(array $f, int $limit, int $offset): array
    {
        $params = [];
        $where = self::whereHistorique($f, $params);
        $sql = "SELECT r.*, v.numero AS vente_numero, c.nom AS client_nom, u.nom AS utilisateur_nom
                FROM remboursements r
                JOIN ventes v ON v.id = r.vente_id
                LEFT JOIN clients c ON c.id = v.client_id
                JOIN utilisateurs u ON u.id = r.utilisateur_id
                WHERE {$where}
                ORDER BY r.date_remb DESC, r.id DESC
                LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset;
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function countHistorique(array $f): int
    {
        $params = [];
        $where = self::whereHistorique($f, $params);
        $sql = "SELECT COUNT(*) FROM remboursements r JOIN ventes v ON v.id = r.vente_id LEFT JOIN clients c ON c.id = v.client_id WHERE {$where}";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** Statistiques de remboursements sur une période (date Y-m-d inclus). */
    public static function totalPeriode(string $debut, string $fin): int
    {
        $stmt = Database::pdo()->prepare(
            "SELECT COALESCE(SUM(montant), 0) FROM remboursements WHERE statut = 'valide' AND DATE(date_remb) BETWEEN :debut AND :fin"
        );
        $stmt->execute(['debut' => $debut, 'fin' => $fin]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Annule un remboursement (Administrateur uniquement, avec motif — RG11).
     * La créance correspondante redevient due : la vente soldée redevient « validée » (en cours).
     */
    public static function annuler(int $id, string $motif, int $adminId): array
    {
        $motif = trim($motif);
        if (mb_strlen($motif) < 3) {
            throw new DomainException("Le motif d'annulation est obligatoire (3 caractères minimum) — RG11.");
        }
        return Database::transaction(function (\PDO $pdo) use ($id, $motif, $adminId): array {
            $stmt = $pdo->prepare('SELECT r.*, v.numero AS vente_numero FROM remboursements r JOIN ventes v ON v.id = r.vente_id WHERE r.id = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $r = $stmt->fetch();
            if (!$r) {
                throw new DomainException('Remboursement introuvable.');
            }
            if ($r['statut'] !== 'valide') {
                throw new DomainException("Ce remboursement ({$r['numero']}) est déjà annulé.");
            }
            $stmt = $pdo->prepare('SELECT * FROM ventes WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $r['vente_id']]);
            $v = $stmt->fetch();
            if (!$v || $v['statut'] === 'annulee') {
                throw new DomainException('La vente liée est annulée : ce remboursement ne peut plus être annulé.');
            }
            $now = now_sql();
            $pdo->prepare(
                "UPDATE remboursements SET statut = 'annule', motif_annulation = :motif, annule_par = :admin, date_annulation = :now WHERE id = :id"
            )->execute(['motif' => $motif, 'admin' => $adminId, 'now' => $now, 'id' => $id]);
            if ($v['mode'] === 'credit' && $v['statut'] === 'soldee') {
                $pdo->prepare("UPDATE ventes SET statut = 'validee' WHERE id = :id")->execute(['id' => $v['id']]);
            }
            Audit::log('annulation', 'remboursements', $id, "Annulation du remboursement {$r['numero']} (vente {$v['numero']}) — motif : {$motif}");
            return ['numero' => (string) $r['numero'], 'vente_id' => (int) $v['id'], 'vente_numero' => (string) $v['numero']];
        });
    }
}
