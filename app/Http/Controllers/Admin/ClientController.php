<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Commandes\CommandeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Rubrique « Clients et utilisateurs » : comptes particuliers (users) et entreprises (pro_users).
 * Aucun identifiant ni mot de passe n'est affiché ; le mot de passe se change uniquement
 * par le lien de réinitialisation envoyé au client.
 */
class ClientController extends Controller
{
    private const ESPACES = [
        'particuliers' => ['table' => 'users', 'broker' => 'users', 'tokens' => 'password_reset_tokens', 'libelle' => 'Particulier'],
        'entreprises' => ['table' => 'pro_users', 'broker' => 'pro_users', 'tokens' => 'pro_password_reset_tokens', 'libelle' => 'Entreprise'],
    ];

    public const ROLES = ['user' => 'Client', 'commercial' => 'Commercial (accès au dashboard)', 'admin' => 'Admin'];

    public function index(Request $request): View
    {
        $espace = array_key_exists((string) $request->query('espace'), self::ESPACES) ? $request->query('espace') : null;
        $q = trim((string) $request->query('q', ''));

        $clients = collect();
        foreach (self::ESPACES as $cle => $cfg) {
            if ($espace && $espace !== $cle) {
                continue;
            }
            $req = DB::table($cfg['table'])->select('id', 'name', 'email', 'created_at');
            if ($q !== '') {
                $req->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%"));
            }
            $clients = $clients->concat($req->get()->map(fn ($c) => (array) $c + ['espace' => $cle]));
        }
        $clients = $clients->sortByDesc('created_at')->values();

        $page = LengthAwarePaginator::resolveCurrentPage();

        return view('admin.clients.index', [
            'clients' => (new LengthAwarePaginator($clients->forPage($page, 20)->values(), $clients->count(), 20, $page,
                ['path' => LengthAwarePaginator::resolveCurrentPath()]))->withQueryString(),
            'espace' => $espace,
            'q' => $q,
            'compteurs' => collect(self::ESPACES)->map(fn ($cfg) => DB::table($cfg['table'])->count()),
        ]);
    }

    public function create(): View
    {
        return view('admin.clients.form', ['client' => null, 'espace' => 'particuliers']);
    }

    public function store(Request $request): RedirectResponse
    {
        $espace = $request->validate(['espace' => ['required', Rule::in(array_keys(self::ESPACES))]])['espace'];
        $cfg = self::ESPACES[$espace];
        $v = $request->validate($this->regles($espace, null));

        $id = DB::table($cfg['table'])->insertGetId(collect($v)->only(['name', 'email', 'role'])->all() + [
            // Mot de passe aléatoire : le client choisit le sien avec le lien envoyé par e-mail
            'password' => Hash::make(Str::random(40)), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $envoye = $request->boolean('envoyer_lien') ? $this->envoyerLien($espace, $v['email']) : null;

        return redirect()->route('admin.clients.show', [$espace, $id])->with($envoye === false ? 'erreur' : 'succes',
            'Compte créé.' . ($envoye === true ? ' Un e-mail a été envoyé au client pour choisir son mot de passe.' : ($envoye === false ? " Mais l'e-mail de choix du mot de passe n'a pas pu partir." : '')));
    }

    public function show(string $espace, int $id): View
    {
        $client = $this->trouver($espace, $id);

        return view('admin.clients.show', ['client' => $client, 'espace' => $espace, 'historique' => $this->historique($espace, $client)]);
    }

    public function edit(string $espace, int $id): View
    {
        return view('admin.clients.form', ['client' => $this->trouver($espace, $id), 'espace' => $espace]);
    }

    public function update(Request $request, string $espace, int $id): RedirectResponse
    {
        $client = $this->trouver($espace, $id);
        $v = $request->validate($this->regles($espace, $client));
        DB::table(self::ESPACES[$espace]['table'])->where('id', $id)->update(collect($v)->only(['name', 'email', 'role'])->all() + ['updated_at' => now()]);

        return redirect()->route('admin.clients.show', [$espace, $id])->with('succes', 'Fiche client mise à jour.');
    }

    public function reinitialiser(string $espace, int $id): RedirectResponse
    {
        $client = $this->trouver($espace, $id);
        $envoye = $this->envoyerLien($espace, $client->email);

        return back()->with($envoye ? 'succes' : 'erreur', $envoye
            ? "Lien de réinitialisation du mot de passe envoyé à {$client->email}."
            : "Le lien n'a pas pu être envoyé (configuration e-mail ou table de réinitialisation manquante).");
    }

    public function destroy(string $espace, int $id): RedirectResponse
    {
        $client = $this->trouver($espace, $id);
        DB::table(self::ESPACES[$espace]['table'])->where('id', $id)->delete();

        return redirect()->route('admin.clients.index')->with('succes', "Compte de {$client->name} supprimé.");
    }

    // ---------------------------------------------------------------

    private function trouver(string $espace, int $id): object
    {
        abort_unless(array_key_exists($espace, self::ESPACES), 404);

        return DB::table(self::ESPACES[$espace]['table'])->select('id', 'name', 'email', 'created_at', 'updated_at', 'email_verified_at')
            ->addSelect($espace === 'entreprises' ? 'role' : DB::raw('NULL as role'))->where('id', $id)->first()
            ?? throw new NotFoundHttpException('Client introuvable.');
    }

    private function regles(string $espace, ?object $client): array
    {
        $table = self::ESPACES[$espace]['table'];
        $regles = [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique($table, 'email')->ignore($client?->id)],
        ];
        if ($espace === 'entreprises') {
            $regles['role'] = ['required', Rule::in(array_keys(self::ROLES))];
        }

        return $regles;
    }

    /** true = envoyé, false = échec. */
    private function envoyerLien(string $espace, string $email): bool
    {
        $cfg = self::ESPACES[$espace];
        if (! Schema::hasTable($cfg['tokens'])) {
            return false;
        }
        try {
            return Password::broker($cfg['broker'])->sendResetLink(['email' => $email]) === Password::RESET_LINK_SENT;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /**
     * Historique du client, retrouvé par son e-mail (et son compte pour les achats de vidéos) :
     * commandes (références et statut, sans montant), inscriptions, formations, bons, leads.
     */
    private function historique(string $espace, object $client): array
    {
        $email = mb_strtolower((string) $client->email);
        $pareil = fn ($e) => mb_strtolower(trim((string) $e)) === $email;

        $commandes = app(CommandeService::class)->toutes()->filter(fn ($l) => $pareil($l['email']))->sortByDesc('date')->values();

        $inscriptions = DB::table('inscriptions')->whereRaw('LOWER(email) = ?', [$email])->orderByDesc('created_at')->get();
        $reservations = DB::table('reservations')->leftJoin('cours', 'cours.id', '=', 'reservations.cours_id')
            ->whereRaw('LOWER(reservations.email) = ?', [$email])->select('reservations.*', 'cours.titre as cours_titre')->get();
        $videos = $espace === 'particuliers'
            ? DB::table('paiement_videos')->leftJoin('formation_videos', 'formation_videos.id', '=', 'paiement_videos.video_id')
                ->where('paiement_videos.user_id', $client->id)->select('paiement_videos.*', 'formation_videos.titre as video_titre')->get()
            : collect();
        $devis = $espace === 'entreprises' || DB::table('pro_demande_devis')->whereRaw('LOWER(email) = ?', [$email])->exists()
            ? DB::table('pro_demande_devis')->leftJoin('pro_cours', 'pro_cours.id', '=', 'pro_demande_devis.cours_id')
                ->whereRaw('LOWER(pro_demande_devis.email) = ?', [$email])->select('pro_demande_devis.*', 'pro_cours.titre as cours_titre')->get()
            : collect();
        $bons = DB::table('voucher_orders')->leftJoin('gift_vouchers', 'gift_vouchers.id', '=', 'voucher_orders.voucher_id')
            ->whereRaw('LOWER(voucher_orders.email) = ?', [$email])->select('voucher_orders.*', 'gift_vouchers.title as bon_titre')->get()
            ->concat(DB::table('pro_commandes')->leftJoin('pro_bons', 'pro_bons.id', '=', 'pro_commandes.bon_id')
                ->whereRaw('LOWER(pro_commandes.email) = ?', [$email])->select('pro_commandes.*', 'pro_bons.titre as bon_titre', 'pro_bons.code_unique as code')->get());

        return compact('commandes', 'inscriptions', 'reservations', 'videos', 'devis', 'bons');
    }
}
