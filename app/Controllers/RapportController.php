<?php
/**
 * Module 9 — Rapports, marges et bénéfice net (RG10).
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Controller;
use App\Models\Client;
use App\Models\Depense;
use App\Models\Rapport;

final class RapportController extends Controller
{
    /** @return array{0:string,1:string} période valide [debut, fin] (30 derniers jours par défaut) */
    private function periode(): array
    {
        $debut = $this->input('debut');
        $fin = $this->input('fin');
        $valide = static fn (string $d): bool => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
        if (!$valide($debut) || !$valide($fin)) {
            $debut = date('Y-m-d', strtotime('-29 days'));
            $fin = date('Y-m-d');
        }
        if ($debut > $fin) {
            [$debut, $fin] = [$fin, $debut];
        }
        return [$debut, $fin];
    }

    private function donnees(string $debut, string $fin): array
    {
        return [
            'debut'        => $debut,
            'fin'          => $fin,
            'resume'       => Rapport::resume($debut, $fin),
            'serie'        => Rapport::serie($debut, $fin),
            'topProduits'  => Rapport::topProduits($debut, $fin, 5),
            'endettes'     => Client::plusEndettes(5),
            'modes'        => Rapport::ventesParMode($debut, $fin),
            'depensesCat'  => Depense::parCategorie($debut, $fin),
        ];
    }

    public function index(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        [$debut, $fin] = $this->periode();
        $data = $this->donnees($debut, $fin);
        $this->view('rapports/index', array_merge($data, [
            'title'  => 'Rapports & statistiques',
            'active' => 'rapports',
        ]));
    }

    /** Rapport imprimable (A4) — export PDF via l'impression du navigateur. */
    public function imprimer(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        [$debut, $fin] = $this->periode();
        $data = $this->donnees($debut, $fin);
        $this->view('rapports/imprimer', array_merge($data, [
            'title' => 'Rapport du ' . date('d/m/Y', strtotime($debut)) . ' au ' . date('d/m/Y', strtotime($fin)),
        ]), 'print');
    }
}
