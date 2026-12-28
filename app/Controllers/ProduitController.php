<?php
/**
 * Module 2 — Produits & catégories (catalogue, prix, seuils, photos, activation).
 * Consultation : tous les rôles. Gestion : administrateur et gérant.
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\Paginator;
use App\Models\Categorie;
use App\Models\Produit;
use DomainException;

final class ProduitController extends Controller
{
    public function index(): void
    {
        $user = $this->requireLogin();
        $filtres = [
            'q'            => $this->input('q'),
            'categorie_id' => $this->intInput('categorie_id', 0, true),
            'actif'        => $this->input('actif') !== '' ? $this->input('actif') : '',
            'alerte'       => $this->intInput('alerte', 0, true),
            'tri'          => $this->input('tri', 'nom'),
        ];
        if (!in_array($filtres['tri'], ['nom', 'stock_asc', 'stock_desc', 'valeur', 'recent'], true)) {
            $filtres['tri'] = 'nom';
        }
        $total = Produit::count($filtres);
        $pag = new Paginator($total, 10, $this->intInput('p', 1, true));
        $produits = Produit::all($filtres, $pag->parPage, $pag->offset);

        $this->view('produits/index', [
            'title'      => 'Produits & catégories',
            'active'     => 'produits',
            'user'       => $user,
            'produits'   => $produits,
            'pag'        => $pag,
            'filtres'    => $filtres,
            'stats'      => Produit::stats(),
            'categories' => Categorie::all(),
        ]);
    }

    public function create(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $this->view('produits/form', [
            'title'      => 'Nouveau produit',
            'active'     => 'produits',
            'produit'    => null,
            'categories' => Categorie::all(),
            'codeAuto'   => Produit::prochainCode(),
        ]);
    }

    public function store(): void
    {
        $user = $this->requireRole(['administrateur', 'gerant']);
        $this->requirePost('produits');
        try {
            $data = $this->donnees(null);
            $stockInitial = $this->intInput('stock_initial');
            $id = Produit::create($data, $stockInitial, (int) $user['id']);
            Flash::success("Produit « {$data['designation']} » créé. Stock actuel : {$stockInitial}.");
            $this->redirect('produits', 'edit', ['id' => $id]);
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
            $_SESSION['_old_produit'] = array_merge($_POST, ['image' => null]);
            $this->redirect('produits', 'create');
        }
    }

    public function edit(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $produit = Produit::find($this->intInput('id', 0, true));
        if (!$produit) {
            Flash::error('Produit introuvable.');
            $this->redirect('produits');
        }
        $this->view('produits/form', [
            'title'      => 'Modifier · ' . $produit['designation'],
            'active'     => 'produits',
            'produit'    => $produit,
            'categories' => Categorie::all(),
            'codeAuto'   => $produit['code'],
        ]);
    }

    public function update(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $this->requirePost('produits');
        $id = $this->intInput('id');
        $existant = Produit::find($id);
        if (!$existant) {
            Flash::error('Produit introuvable.');
            $this->redirect('produits');
        }
        try {
            $data = $this->donnees($existant);
            Produit::update($id, $data);
            Flash::success("Produit « {$data['designation']} » mis à jour.");
            $this->redirect('produits');
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
            $this->redirect('produits', 'edit', ['id' => $id]);
        }
    }

    /** Active / désactive un produit (jamais de suppression : les ventes passées y font référence). */
    public function toggle(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $this->requirePost('produits');
        $id = $this->intInput('id');
        try {
            $actif = Produit::toggleActif($id);
            Flash::success($actif ? 'Produit réactivé : il est de nouveau disponible en caisse.' : 'Produit désactivé : il n\'apparaît plus en caisse.');
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
        }
        $this->back('produits');
    }

    /** Valide les champs du produit (RG1, RG2) et gère l'upload d'image éventuel. */
    private function donnees(?array $existant): array
    {
        $code = strtoupper($this->input('code'));
        $designation = $this->input('designation');
        $categorieId = $this->intInput('categorie_id');
        $unite = $this->input('unite', 'pièce') ?: 'pièce';
        $prixAchat = $this->intInput('prix_achat');
        $prixVente = $this->intInput('prix_vente');
        $seuil = $this->intInput('seuil_alerte');
        $actif = $this->intInput('actif', 1) === 1 ? 1 : 0;

        if ($code === '' || !preg_match('/^[A-Z0-9._-]{2,30}$/', $code)) {
            throw new DomainException('Le code produit est obligatoire (2 à 30 caractères : lettres, chiffres, tiret, point).');
        }
        if (Produit::codeExists($code, $existant['id'] ?? null)) {
            throw new DomainException("Le code produit « {$code} » est déjà utilisé par un autre produit.");
        }
        if (mb_strlen($designation) < 2 || mb_strlen($designation) > 120) {
            throw new DomainException('La désignation est obligatoire (2 à 120 caractères).');
        }
        if (!Categorie::find($categorieId)) {
            throw new DomainException('Sélectionnez une catégorie valide.');
        }
        if ($prixAchat <= 0) {
            throw new DomainException("Le prix d'achat doit être un montant strictement positif en FCFA entiers (RG1).");
        }
        if ($prixVente <= 0) {
            throw new DomainException('Le prix de vente doit être un montant strictement positif en FCFA entiers (RG1).');
        }
        // RG2 : prix de vente ≥ prix d'achat
        if ($prixVente < $prixAchat) {
            throw new DomainException('Le prix de vente (' . fcfa($prixVente) . ") ne peut pas être inférieur au prix d'achat (" . fcfa($prixAchat) . ') — RG2.');
        }
        if ($seuil < 0) {
            throw new DomainException("Le seuil d'alerte ne peut pas être négatif.");
        }
        if (mb_strlen($unite) > 20) {
            throw new DomainException("L'unité ne doit pas dépasser 20 caractères.");
        }

        $image = $this->uploadImage($existant['image'] ?? null);

        return [
            'code'         => $code,
            'designation'  => $designation,
            'categorie_id' => $categorieId,
            'unite'        => $unite,
            'prix_achat'   => $prixAchat,
            'prix_vente'   => $prixVente,
            'seuil_alerte' => $seuil,
            'image'        => $image,
            'actif'        => $actif,
        ];
    }

    /** Téléverse une image de produit (JPG, PNG ou WebP, 2 Mo max). */
    private function uploadImage(?string $existante): ?string
    {
        if (empty($_FILES['image']) || !is_array($_FILES['image']) || ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $existante;
        }
        $f = $_FILES['image'];
        if ($f['error'] !== UPLOAD_ERR_OK) {
            throw new DomainException("Le téléversement de l'image a échoué (code {$f['error']}).");
        }
        if ((int) $f['size'] > 2 * 1024 * 1024) {
            throw new DomainException("L'image ne doit pas dépasser 2 Mo.");
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($f['tmp_name']);
        $ext = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            default      => null,
        };
        if ($ext === null) {
            throw new DomainException("Format d'image non autorisé : utilisez JPG, PNG ou WebP.");
        }
        $dir = PUBLIC_PATH . '/assets/img/produits';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $nom = 'produit-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nom)) {
            throw new DomainException("Impossible d'enregistrer l'image sur le serveur.");
        }
        return $nom;
    }
}
