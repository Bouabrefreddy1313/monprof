<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Equipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Paramètres › Comptes du dashboard (administrateurs uniquement).
 *
 *  - admins       : comptes du dashboard, rôle modifiable (config/roles.php)
 *  - super_admins : anciens comptes super-administrateurs, toujours « Administrateur »
 * Jamais d'identifiant ni de mot de passe affiché. « Réinitialiser le mot de passe » envoie un
 * mot de passe provisoire par e-mail à la personne concernée (l'administrateur ne le voit pas).
 * Un administrateur ne peut ni retirer son propre rôle admin, ni désactiver son propre compte.
 */
class CompteController extends Controller
{
    private const TABLES = ['admins' => 'Compte du dashboard', 'super_admins' => 'Super-administrateur (ancien compte)'];

    public function index(): View
    {
        $comptes = collect();
        foreach (array_keys(self::TABLES) as $table) {
            foreach (DB::table($table)->orderBy('name')->get() as $c) {
                $comptes->push([
                    'table' => $table, 'id' => $c->id, 'name' => $c->name, 'email' => $c->email,
                    'role' => $table === 'admins' ? ($c->role ?? 'admin') : 'admin',
                    'actif' => (bool) ($c->actif ?? true),
                    'derniere_connexion' => isset($c->derniere_connexion_at) && $c->derniere_connexion_at ? \Illuminate\Support\Carbon::parse($c->derniere_connexion_at) : null,
                    'type' => self::TABLES[$table],
                    'moi' => $this->estMoi($table, $c->id),
                ]);
            }
        }

        return view('admin.comptes.index', ['comptes' => $comptes->sortBy(fn ($c) => [$c['actif'] ? 0 : 1, mb_strtolower($c['name'])])->values(), 'roles' => config('roles.roles')]);
    }

    public function create(): View
    {
        return view('admin.comptes.form', ['compte' => null, 'table' => 'admins', 'roles' => config('roles.roles')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('admins', 'email'), Rule::unique('super_admins', 'email')],
            'role' => ['required', Rule::in(array_keys(config('roles.roles')))],
        ]);
        $provisoire = Str::password(12, symbols: false);

        DB::table('admins')->insert($v + ['password' => Hash::make($provisoire), 'actif' => true, 'created_at' => now(), 'updated_at' => now()]);
        $envoye = $this->envoyerMotDePasse($v['email'], $v['name'], $provisoire, true);

        return redirect()->route('admin.comptes.index')->with($envoye ? 'succes' : 'erreur', $envoye
            ? "Compte créé pour {$v['name']} : ses identifiants lui ont été envoyés par e-mail."
            : "Compte créé, mais l'e-mail n'a pas pu être envoyé : utilisez « Réinitialiser le mot de passe » une fois l'envoi des e-mails configuré.");
    }

    public function edit(string $table, int $id): View
    {
        return view('admin.comptes.form', ['compte' => $this->trouver($table, $id), 'table' => $table, 'roles' => config('roles.roles'), 'moi' => $this->estMoi($table, $id)]);
    }

    /** Nom, e-mail et rôle (le rôle ne se change que pour les comptes de la table admins). */
    public function update(Request $request, string $table, int $id): RedirectResponse
    {
        $compte = $this->trouver($table, $id);
        $regles = [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('admins', 'email')->ignore($table === 'admins' ? $id : null), Rule::unique('super_admins', 'email')->ignore($table === 'super_admins' ? $id : null)],
        ];
        if ($table === 'admins') {
            $regles['role'] = ['required', Rule::in(array_keys(config('roles.roles')))];
        }
        $v = $request->validate($regles);

        if ($table === 'admins' && $v['role'] !== 'admin' && ($compte->role ?? 'admin') === 'admin') {
            if ($this->estMoi($table, $id)) {
                return back()->withInput()->with('erreur', 'Vous ne pouvez pas retirer votre propre rôle administrateur.');
            }
            if ($this->derniersAdmins($table, $id)) {
                return back()->withInput()->with('erreur', 'Impossible : ce compte est le dernier administrateur actif.');
            }
        }

        DB::table($table)->where('id', $id)->update($v + ['updated_at' => now()]);

        return redirect()->route('admin.comptes.index')->with('succes', "Compte de {$v['name']} enregistré.");
    }

    public function activation(string $table, int $id): RedirectResponse
    {
        $compte = $this->trouver($table, $id);
        $actif = (bool) ($compte->actif ?? true);

        if ($actif && $this->estMoi($table, $id)) {
            return back()->with('erreur', 'Vous ne pouvez pas désactiver votre propre compte.');
        }
        if ($actif && ($table === 'super_admins' || ($compte->role ?? 'admin') === 'admin') && $this->derniersAdmins($table, $id)) {
            return back()->with('erreur', 'Impossible : ce compte est le dernier administrateur actif.');
        }

        DB::table($table)->where('id', $id)->update(['actif' => ! $actif, 'updated_at' => now()]);

        return back()->with('succes', $actif ? "Compte de {$compte->name} désactivé : il ne peut plus se connecter." : "Compte de {$compte->name} réactivé.");
    }

    public function reinitialiser(string $table, int $id): RedirectResponse
    {
        $compte = $this->trouver($table, $id);
        $provisoire = Str::password(12, symbols: false);

        if (! $this->envoyerMotDePasse($compte->email, $compte->name, $provisoire, false)) {
            return back()->with('erreur', "L'e-mail n'a pas pu être envoyé : le mot de passe n'a pas été changé. Vérifiez la configuration d'envoi des e-mails.");
        }
        DB::table($table)->where('id', $id)->update(['password' => Hash::make($provisoire), 'updated_at' => now()]);

        return back()->with('succes', "Un nouveau mot de passe provisoire a été envoyé à {$compte->email}.");
    }

    // ---------------------------------------------------------------

    private function trouver(string $table, int $id): object
    {
        abort_unless(array_key_exists($table, self::TABLES), 404);

        return DB::table($table)->where('id', $id)->first() ?? abort(404);
    }

    private function estMoi(string $table, int $id): bool
    {
        $equipe = Equipe::connecte();

        return $equipe && (['admin' => 'admins', 'superadmin' => 'super_admins'][$equipe->garde] ?? null) === $table
            && (int) $equipe->compte->getAuthIdentifier() === $id;
    }

    /** Vrai si, sans ce compte, il ne resterait aucun administrateur actif. */
    private function derniersAdmins(string $table, int $id): bool
    {
        $autres = DB::table('admins')->where('role', 'admin')->where('actif', true)->when($table === 'admins', fn ($q) => $q->where('id', '!=', $id))->count()
            + DB::table('super_admins')->where('actif', true)->when($table === 'super_admins', fn ($q) => $q->where('id', '!=', $id))->count();

        return $autres === 0;
    }

    private function envoyerMotDePasse(string $email, string $nom, string $motDePasse, bool $nouveau): bool
    {
        $texte = "Bonjour {$nom},\n\n"
            . ($nouveau ? "Un compte vient d'être créé pour vous sur le tableau de bord MonProfChezMoi.\n\n" : "Votre mot de passe du tableau de bord MonProfChezMoi a été réinitialisé.\n\n")
            . "Adresse de connexion : " . route('admin.login') . "\n"
            . "E-mail : {$email}\n"
            . "Mot de passe provisoire : {$motDePasse}\n\n"
            . "Si vous n'êtes pas à l'origine de cette demande, prévenez un administrateur.\n";

        try {
            Mail::raw($texte, fn ($m) => $m->to($email)->subject($nouveau ? 'Votre accès au tableau de bord MonProfChezMoi' : 'Nouveau mot de passe — tableau de bord MonProfChezMoi'));

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
