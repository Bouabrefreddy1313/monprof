<?php

namespace App\Console\Commands;

use App\Models\Marketing\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Crée un compte du dashboard marketing (/marketing).
 * Exemple : php artisan marketing:create-user --nom="Awa Koné" --email=awa@monprofchezmoi-ci.com --role=admin
 */
class MarketingCreateUser extends Command
{
    protected $signature = 'marketing:create-user
                            {--nom= : Nom affiché dans le dashboard}
                            {--email= : Adresse e-mail de connexion}
                            {--role=admin : admin ou editeur}';

    protected $description = 'Crée un compte pour le dashboard marketing (/marketing)';

    public function handle(): int
    {
        $donnees = [
            'nom' => $this->option('nom') ?: $this->ask('Nom'),
            'email' => $this->option('email') ?: $this->ask('Adresse e-mail'),
            'role' => $this->option('role'),
            'password' => $this->secret('Mot de passe (8 caractères minimum, lettres et chiffres)'),
        ];
        $donnees['password_confirmation'] = $this->secret('Confirmez le mot de passe');

        $validation = Validator::make($donnees, [
            'nom' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:191', 'unique:mkt_users,email'],
            'role' => ['required', 'in:' . implode(',', array_keys(User::ROLES))],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'nom.required' => 'Le nom est obligatoire.',
            'email.required' => 'L\'adresse e-mail est obligatoire.',
            'email.email' => 'Cette adresse e-mail n\'est pas valide.',
            'email.unique' => 'Un compte marketing existe déjà avec cette adresse.',
            'role.in' => 'Le rôle doit être « admin » ou « editeur ».',
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.confirmed' => 'Les deux mots de passe ne sont pas identiques.',
            'password.min' => 'Le mot de passe doit contenir au moins :min caractères.',
            'password.letters' => 'Le mot de passe doit contenir au moins une lettre.',
            'password.numbers' => 'Le mot de passe doit contenir au moins un chiffre.',
        ]);

        if ($validation->fails()) {
            foreach ($validation->errors()->all() as $erreur) {
                $this->error($erreur);
            }

            return self::FAILURE;
        }

        $utilisateur = User::create($validation->safe()->only(['nom', 'email', 'role', 'password']));

        $this->info("Compte créé : {$utilisateur->nom} <{$utilisateur->email}> ({$utilisateur->libelleRole()}).");
        $this->line('Connexion : ' . route('marketing.login'));

        return self::SUCCESS;
    }
}
