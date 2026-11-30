<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Afficher le formulaire d'inscription.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Enregistrer un nouvel utilisateur.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        // Vérifier les informations envoyées par le formulaire.
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Créer le compte utilisateur.
        // Le rôle n'est pas fourni ici : la base de données
        // attribue automatiquement le rôle "customer".
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // Déclencher l'événement d'inscription.
        event(new Registered($user));

        // Connecter automatiquement le nouvel utilisateur.
        Auth::login($user);

        // Rediriger le nouveau client vers son espace personnel.
        return redirect(route('customer.dashboard', absolute: false));
    }
}
