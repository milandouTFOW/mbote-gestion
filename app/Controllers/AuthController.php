<?php
/**
 * Module 1 — Authentification.
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;

final class AuthController extends Controller
{
    /** Formulaire de connexion (GET) et traitement de la connexion (POST). */
    public function login(): void
    {
        if (Auth::check()) {
            $this->redirect('dashboard');
        }

        $login = '';
        if ($this->isPost()) {
            $login = $this->input('login');
            $password = (string) ($_POST['mot_de_passe'] ?? '');

            if ($login === '' || $password === '') {
                Flash::error('Veuillez renseigner votre identifiant et votre mot de passe.');
            } elseif (Auth::attempt($login, $password)) {
                $user = Auth::user();
                Audit::log('connexion', 'utilisateurs', (int) $user['id'], 'Connexion réussie — ' . role_label((string) $user['role']));
                $prenom = explode(' ', trim((string) $user['nom']))[0] ?? '';
                Flash::success('Mboté ' . $prenom . ' ! Bonne journée de travail.');
                // Le vendeur arrive directement sur la caisse
                $this->redirect($user['role'] === 'vendeur' ? 'ventes' : 'dashboard');
            } else {
                usleep(300000); // ralentit les tentatives de force brute
                Audit::log('connexion_echouee', 'utilisateurs', null, "Tentative de connexion échouée pour « {$login} »");
                Flash::error('Identifiant ou mot de passe incorrect, ou compte désactivé.');
            }
        }

        $this->view('auth/login', [
            'title' => 'Connexion',
            'login' => $login,
        ], 'auth');
    }

    /** Déconnexion (POST + CSRF). */
    public function logout(): void
    {
        $this->requirePost('dashboard');
        $nom = Auth::user()['nom'] ?? '';
        if (Auth::check()) {
            Audit::log('deconnexion', 'utilisateurs', Auth::id(), 'Déconnexion');
        }
        Auth::logout();
        Auth::start();
        Flash::info('Vous êtes déconnecté' . ($nom ? '' : '') . '. À bientôt !');
        $this->redirect('auth', 'login');
    }
}
