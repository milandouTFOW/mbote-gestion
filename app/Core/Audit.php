<?php
/**
 * Journal des actions (table journal_actions) : trace de toute opération sensible.
 */
declare(strict_types=1);

namespace App\Core;

final class Audit
{
    /**
     * @param string   $action   verbe lisible : « creation », « modification », « vente », « annulation »…
     * @param string   $entite   table concernée : « produits », « ventes »…
     * @param int|null $entiteId identifiant de la ligne concernée
     * @param string   $details  description lisible (motif d'annulation RG11, montant…)
     */
    public static function log(string $action, string $entite, ?int $entiteId = null, string $details = ''): void
    {
        $userId = Auth::id() ?: null;
        $stmt = Database::pdo()->prepare(
            'INSERT INTO journal_actions (utilisateur_id, action, entite, entite_id, details, date_action)
             VALUES (:utilisateur_id, :action, :entite, :entite_id, :details, :date_action)'
        );
        $stmt->execute([
            'utilisateur_id' => $userId,
            'action'         => mb_substr($action, 0, 50),
            'entite'         => mb_substr($entite, 0, 50),
            'entite_id'      => $entiteId,
            'details'        => mb_substr($details, 0, 500),
            'date_action'    => now_sql(),
        ]);
    }
}
