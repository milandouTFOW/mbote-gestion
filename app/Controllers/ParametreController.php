<?php
/**
 * Paramètres de la boutique (Administrateur uniquement).
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Config;
use App\Core\Controller;
use App\Core\Flash;

final class ParametreController extends Controller
{
    public function index(): void
    {
        $this->requireRole(['administrateur']);
        $this->view('parametres/index', [
            'title'    => 'Paramètres de la boutique',
            'active'   => 'parametres',
            'boutique' => Config::boutique(),
        ]);
    }

    public function update(): void
    {
        $this->requireRole(['administrateur']);
        $this->requirePost('parametres');

        $nom = $this->input('nom');
        $adresse = $this->input('adresse');
        $telephone = $this->input('telephone');
        $message = $this->input('message_recu');
        $objectif = $this->intInput('objectif_mensuel');

        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 80) {
            Flash::error('Le nom de la boutique est obligatoire (2 à 80 caractères).');
            $this->redirect('parametres');
        }
        if ($objectif < 0) {
            Flash::error("L'objectif mensuel ne peut pas être négatif.");
            $this->redirect('parametres');
        }

        Config::saveBoutique([
            'nom'              => $nom,
            'adresse'          => mb_substr($adresse, 0, 120),
            'telephone'        => mb_substr($telephone, 0, 40),
            'message_recu'     => mb_substr($message, 0, 200),
            'objectif_mensuel' => $objectif,
        ]);
        Audit::log('modification', 'parametres', null, "Paramètres de la boutique mis à jour (nom : {$nom}).");
        Flash::success('Paramètres enregistrés. Ils s\'appliquent immédiatement aux reçus et au tableau de bord.');
        $this->redirect('parametres');
    }
}
