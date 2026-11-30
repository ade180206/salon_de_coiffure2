<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Afficher le formulaire de connexion.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Traiter la demande de connexion.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        // Vérifier les identifiants de connexion.
        $request->authenticate();

        $user = $request->user();

        // Empêcher la connexion des comptes désactivés.
        if (!$user->is_active) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Votre compte est désactivé. Contactez le responsable du salon.',
            ]);
        }

        // Régénérer la session pour renforcer la sécurité.
        $request->session()->regenerate();

        // Rediriger l'utilisateur vers son espace selon son rôle.
        return redirect($this->dashboardRoute($user));
    }

    /**
     * Déterminer le tableau de bord correspondant au rôle.
     */
    private function dashboardRoute(User $user): string
    {
        return match ($user->role) {
            UserRole::MANAGER => route('manager.dashboard', absolute: false),
            UserRole::HAIRDRESSER => route('hairdresser.dashboard', absolute: false),
            UserRole::CUSTOMER => route('customer.dashboard', absolute: false),

            // Bloquer les utilisateurs ayant un rôle non reconnu.
            default => abort(403, 'Rôle utilisateur non autorisé.'),
        };
    }

    /**
     * Déconnecter l'utilisateur.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        // Invalider la session et renouveler le jeton de sécurité.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
