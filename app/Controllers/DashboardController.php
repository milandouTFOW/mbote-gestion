<?php
/**
 * Module 9 — Tableau de bord.
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Controller;
use App\Models\Client;
use App\Models\Produit;
use App\Models\Rapport;
use App\Models\Vente;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $user = $this->requireRole(['administrateur', 'gerant']);

        $today = date('Y-m-d');
        $hier = date('Y-m-d', strtotime('-1 day'));
        $debutSemaine = date('Y-m-d', strtotime('-6 days'));
        $debutMois = date('Y-m-01');

        $jour = Rapport::resume($today, $today);
        $veille = Rapport::resume($hier, $hier);
        $credits = Rapport::creditsEnCours();
        $statsClients = Client::stats();
        $alerte = Produit::enAlerte(5);
        $statsProduits = Produit::stats();
        $serieJour = Rapport::serie($today, $today);
        $modesJour = Rapport::ventesParMode($today, $today);
        $dernieres = Vente::dernieres(5);

        $objectif = max(0, (int) Config::boutique('objectif_mensuel', 0));
        $caMois = Rapport::ca($debutMois, $today);
        $progression = $objectif > 0 ? min(100, (int) round($caMois / $objectif * 100)) : 0;

        // Évolution du CA sur 7 jours pour le graphique
        $serie7 = Rapport::serie($debutSemaine, $today);
        $totalSemaine = array_sum(array_column($serie7, 'ca'));

        $trend = null;
        if ((int) $veille['ca'] > 0) {
            $trend = (int) round(((int) $jour['ca'] - (int) $veille['ca']) / (int) $veille['ca'] * 100);
        }

        $this->view('dashboard/index', [
            'title'         => 'Tableau de bord',
            'active'        => 'dashboard',
            'user'          => $user,
            'jour'          => $jour,
            'veille'        => $veille,
            'trend'         => $trend,
            'credits'       => $credits,
            'statsClients'  => $statsClients,
            'alerte'        => $alerte,
            'statsProduits' => $statsProduits,
            'modesJour'     => $modesJour,
            'dernieres'     => $dernieres,
            'endettes'      => Client::plusEndettes(5),
            'prenom'        => explode(' ', trim((string) $user['nom']))[0] ?? '',
            'serie7'        => $serie7,
            'totalSemaine'  => $totalSemaine,
            'objectif'      => $objectif,
            'caMois'        => $caMois,
            'progression'   => $progression,
            'beneficeJour'  => $jour['benefice'],
            'nomBoutique'   => (string) Config::boutique('nom'),
        ]);
    }
}
