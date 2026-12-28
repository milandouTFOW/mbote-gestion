<?php
/**
 * Modèle Rapport : indicateurs de pilotage (CA, marge brute, dépenses, bénéfice net — RG10).
 */
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Rapport
{
    /** Résumé d'une période : CA, marge brute, dépenses, bénéfice net (RG10). */
    public static function resume(string $debut, string $fin): array
    {
        $pdo = Database::pdo();

        $stmt = $pdo->prepare(
            "SELECT COUNT(*) AS nb_ventes,
                    COALESCE(SUM(montant_total), 0) AS ca,
                    COALESCE(SUM(CASE WHEN mode = 'credit' THEN 1 ELSE 0 END), 0) AS nb_credit,
                    COALESCE(SUM(CASE WHEN mode <> 'credit' THEN 1 ELSE 0 END), 0) AS nb_comptant,
                    COALESCE(SUM(CASE WHEN mode = 'credit' THEN montant_total - acompte ELSE montant_total END), 0) AS encaisse_ventes,
                    COALESCE(SUM(CASE WHEN mode = 'credit' THEN acompte ELSE 0 END), 0) AS total_acomptes
             FROM ventes
             WHERE statut <> 'annulee' AND DATE(date_vente) BETWEEN :debut AND :fin"
        );
        $stmt->execute(['debut' => $debut, 'fin' => $fin]);
        $v = $stmt->fetch();

        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(lv.marge_ligne), 0) AS marge, COALESCE(SUM(lv.quantite), 0) AS articles
             FROM lignes_vente lv JOIN ventes v ON v.id = lv.vente_id
             WHERE v.statut <> 'annulee' AND DATE(v.date_vente) BETWEEN :debut AND :fin"
        );
        $stmt->execute(['debut' => $debut, 'fin' => $fin]);
        $m = $stmt->fetch();

        $depenses = Depense::total($debut, $fin);
        $remboursements = Remboursement::totalPeriode($debut, $fin);
        $marge = (int) $m['marge'];

        return [
            'debut'          => $debut,
            'fin'            => $fin,
            'nb_ventes'      => (int) $v['nb_ventes'],
            'nb_credit'      => (int) $v['nb_credit'],
            'nb_comptant'    => (int) $v['nb_comptant'],
            'ca'             => (int) $v['ca'],
            'articles'       => (int) $m['articles'],
            'marge'          => $marge,
            'depenses'       => $depenses,
            'benefice'       => $marge - $depenses, // RG10 : bénéfice net = Σ marges − Σ dépenses
            'remboursements' => $remboursements,
        ];
    }

    /**
     * Série chronologique pour les graphiques : par jour (≤ 31 jours) ou par mois.
     * @return array<int, array{label:string, ca:int, marge:int, nb:int}>
     */
    public static function serie(string $debut, string $fin): array
    {
        $pdo = Database::pdo();
        $tsDebut = strtotime($debut) ?: time();
        $tsFin = strtotime($fin) ?: time();
        $nbJours = (int) floor(($tsFin - $tsDebut) / 86400) + 1;

        if ($nbJours <= 31) {
            $stmt = $pdo->prepare(
                "SELECT DATE(v.date_vente) AS cle, COUNT(DISTINCT v.id) AS nb,
                        COALESCE(SUM(v.montant_total), 0) AS ca, COALESCE(SUM(l.marge), 0) AS marge
                 FROM ventes v
                 LEFT JOIN (SELECT vente_id, SUM(marge_ligne) AS marge FROM lignes_vente GROUP BY vente_id) l ON l.vente_id = v.id
                 WHERE v.statut <> 'annulee' AND DATE(v.date_vente) BETWEEN :debut AND :fin
                 GROUP BY DATE(v.date_vente)"
            );
            $stmt->execute(['debut' => $debut, 'fin' => $fin]);
            $rows = [];
            foreach ($stmt->fetchAll() as $r) {
                $rows[$r['cle']] = $r;
            }
            $serie = [];
            for ($i = 0; $i < $nbJours; $i++) {
                $ts = strtotime("+{$i} day", $tsDebut);
                $cle = date('Y-m-d', $ts);
                $serie[] = [
                    'label' => $nbJours <= 10 ? date('d/m', $ts) : date('j', $ts),
                    'ca'    => (int) ($rows[$cle]['ca'] ?? 0),
                    'marge' => (int) ($rows[$cle]['marge'] ?? 0),
                    'nb'    => (int) ($rows[$cle]['nb'] ?? 0),
                ];
            }
            return $serie;
        }

        // Période longue : regroupement mensuel
        $stmt = $pdo->prepare(
            "SELECT DATE_FORMAT(v.date_vente, '%Y-%m') AS cle, COUNT(DISTINCT v.id) AS nb,
                    COALESCE(SUM(v.montant_total), 0) AS ca, COALESCE(SUM(l.marge), 0) AS marge
             FROM ventes v
             LEFT JOIN (SELECT vente_id, SUM(marge_ligne) AS marge FROM lignes_vente GROUP BY vente_id) l ON l.vente_id = v.id
             WHERE v.statut <> 'annulee' AND DATE(v.date_vente) BETWEEN :debut AND :fin
             GROUP BY DATE_FORMAT(v.date_vente, '%Y-%m')"
        );
        $stmt->execute(['debut' => $debut, 'fin' => $fin]);
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $rows[$r['cle']] = $r;
        }
        $mois = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
        $serie = [];
        $cur = strtotime(date('Y-m-01', $tsDebut));
        $end = strtotime(date('Y-m-01', $tsFin));
        while ($cur <= $end) {
            $cle = date('Y-m', $cur);
            $serie[] = [
                'label' => $mois[(int) date('n', $cur) - 1] . ' ' . date('y', $cur),
                'ca'    => (int) ($rows[$cle]['ca'] ?? 0),
                'marge' => (int) ($rows[$cle]['marge'] ?? 0),
                'nb'    => (int) ($rows[$cle]['nb'] ?? 0),
            ];
            $cur = strtotime('+1 month', $cur);
        }
        return $serie;
    }

    /** Top des produits vendus (quantité, CA, marge) sur une période. */
    public static function topProduits(string $debut, string $fin, int $limit = 5): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT lv.produit_id, p.designation, p.image, p.code,
                    SUM(lv.quantite) AS qte, SUM(lv.marge_ligne) AS marge, SUM(lv.quantite * lv.prix_vente) AS ca
             FROM lignes_vente lv
             JOIN ventes v ON v.id = lv.vente_id
             JOIN produits p ON p.id = lv.produit_id
             WHERE v.statut <> 'annulee' AND DATE(v.date_vente) BETWEEN :debut AND :fin
             GROUP BY lv.produit_id, p.designation, p.image, p.code
             ORDER BY qte DESC, ca DESC
             LIMIT " . (int) $limit
        );
        $stmt->execute(['debut' => $debut, 'fin' => $fin]);
        return $stmt->fetchAll();
    }

    /** Répartition des ventes par mode de règlement sur une période. */
    public static function ventesParMode(string $debut, string $fin): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT mode, COUNT(*) AS nb, COALESCE(SUM(montant_total), 0) AS ca
             FROM ventes WHERE statut <> 'annulee' AND DATE(date_vente) BETWEEN :debut AND :fin
             GROUP BY mode ORDER BY ca DESC"
        );
        $stmt->execute(['debut' => $debut, 'fin' => $fin]);
        return $stmt->fetchAll();
    }

    /** Total des crédits en cours (tous clients) et nombre de ventes à crédit non soldées. */
    public static function creditsEnCours(): array
    {
        $row = Database::pdo()->query(
            "SELECT COALESCE(SUM(reste), 0) AS total, COUNT(*) AS nb FROM (
                SELECT v.montant_total - v.acompte - (SELECT COALESCE(SUM(r.montant), 0) FROM remboursements r WHERE r.vente_id = v.id AND r.statut = 'valide') AS reste
                FROM ventes v WHERE v.mode = 'credit' AND v.statut <> 'annulee'
             ) t WHERE reste > 0"
        )->fetch();
        return ['total' => (int) $row['total'], 'nb' => (int) $row['nb']];
    }

    /** Chiffre d'affaires d'une plage de dates (ventes non annulées). */
    public static function ca(string $debut, string $fin): int
    {
        $stmt = Database::pdo()->prepare(
            "SELECT COALESCE(SUM(montant_total), 0) FROM ventes WHERE statut <> 'annulee' AND DATE(date_vente) BETWEEN :debut AND :fin"
        );
        $stmt->execute(['debut' => $debut, 'fin' => $fin]);
        return (int) $stmt->fetchColumn();
    }
}
