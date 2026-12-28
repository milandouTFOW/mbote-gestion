<?php
/**
 * Module 6 — Clients & crédits.
 * Consultation : tous les rôles (situation client). Gestion : administrateur et gérant.
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\Paginator;
use App\Models\Client;
use DomainException;

final class ClientController extends Controller
{
    public function index(): void
    {
        $user = $this->requireLogin();
        $filtres = [
            'q'      => $this->input('q'),
            'filtre' => $this->input('filtre', 'tous'),
            'tri'    => $this->input('tri', 'dette'),
        ];
        if (!in_array($filtres['filtre'], ['tous', 'debiteurs', 'sans_dette'], true)) {
            $filtres['filtre'] = 'tous';
        }
        if (!in_array($filtres['tri'], ['dette', 'nom', 'plafond'], true)) {
            $filtres['tri'] = 'dette';
        }
        $total = Client::count($filtres);
        $pag = new Paginator($total, 10, $this->intInput('p', 1, true));
        $clients = Client::allWithDebt($filtres, $pag->parPage, $pag->offset);

        $this->view('clients/index', [
            'title'    => 'Clients & crédits',
            'active'   => 'clients',
            'user'     => $user,
            'clients'  => $clients,
            'pag'      => $pag,
            'filtres'  => $filtres,
            'stats'    => Client::stats(),
        ]);
    }

    /** Fiche client : situation complète (dette, plafond, ventes à crédit, remboursements). */
    public function show(): void
    {
        $user = $this->requireLogin();
        $id = $this->intInput('id', 0, true);
        $client = Client::findWithDebt($id);
        if (!$client) {
            Flash::error('Client introuvable.');
            $this->redirect('clients');
        }

        $this->view('clients/show', [
            'title'          => 'Fiche client · ' . $client['nom'],
            'active'         => 'clients',
            'user'           => $user,
            'client'         => $client,
            'credits'        => Client::credits($id),
            'remboursements' => Client::remboursements($id),
        ]);
    }

    public function create(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $this->view('clients/form', [
            'title'  => 'Nouveau client',
            'active' => 'clients',
            'client' => null,
        ]);
    }

    public function store(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $this->requirePost('clients');
        try {
            $data = $this->donnees();
            $id = Client::create($data);
            Flash::success("Client « {$data['nom']} » créé avec succès.");
            $this->redirect('clients', 'show', ['id' => $id]);
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
            $this->back('clients', 'create');
        }
    }

    public function edit(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $client = Client::findWithDebt($this->intInput('id', 0, true));
        if (!$client) {
            Flash::error('Client introuvable.');
            $this->redirect('clients');
        }
        $this->view('clients/form', [
            'title'  => 'Modifier · ' . $client['nom'],
            'active' => 'clients',
            'client' => $client,
        ]);
    }

    public function update(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $this->requirePost('clients');
        $id = $this->intInput('id');
        if (!Client::find($id)) {
            Flash::error('Client introuvable.');
            $this->redirect('clients');
        }
        try {
            $data = $this->donnees();
            Client::update($id, $data);
            Flash::success("Fiche client « {$data['nom']} » mise à jour.");
            $this->redirect('clients', 'show', ['id' => $id]);
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
            $this->redirect('clients', 'edit', ['id' => $id]);
        }
    }

    /** Validation des champs du client. */
    private function donnees(): array
    {
        $nom = $this->input('nom');
        $telephone = $this->input('telephone');
        $quartier = $this->input('quartier');
        $plafond = $this->intInput('plafond_credit');

        if (mb_strlen($nom) < 2) {
            throw new DomainException('Le nom du client est obligatoire (2 caractères minimum).');
        }
        if (mb_strlen($nom) > 100) {
            throw new DomainException('Le nom du client ne doit pas dépasser 100 caractères.');
        }
        if ($telephone !== '' && !preg_match('/^[0-9 +().-]{6,30}$/', $telephone)) {
            throw new DomainException('Numéro de téléphone invalide (chiffres, espaces, + et - uniquement).');
        }
        if ($plafond < 0) {
            throw new DomainException('Le plafond de crédit ne peut pas être négatif.');
        }
        if ($plafond > 100000000) {
            throw new DomainException('Le plafond de crédit saisi est trop élevé.');
        }
        return [
            'nom'            => $nom,
            'telephone'      => $telephone,
            'quartier'       => $quartier,
            'plafond_credit' => $plafond,
        ];
    }
}
