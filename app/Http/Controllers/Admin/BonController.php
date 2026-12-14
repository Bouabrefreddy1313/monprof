<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Entreprises\Bon;
use App\Models\Entreprises\UtilisationBon;
use App\Models\GiftVoucher;
use App\Services\Admin\Commandes\CommandeService;
use App\Services\Admin\Commandes\Statut;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Rubrique « Bons de formation ».
 *
 * Onglets :
 *  - entreprises  : bons de formation entreprises (pro_bons)          — ancien /entreprises/admin/bons
 *  - cadeaux      : bons cadeaux particuliers (gift_vouchers)          — ancien /particuliers/bons
 *  - commandes    : achats de bons (pro_commandes + voucher_orders)     — anciens /entreprises/commandes et /particuliers/admin/orders
 *  - utilisations : utilisations des bons entreprises (pro_utilisation_bons) — ancien /entreprises/admin/utilisation
 *  - verifier     : vérifier un bon cadeau et le lier à une formation  — ancien /particuliers/admin/bons/verifier
 */
class BonController extends Controller
{
    public const ONGLETS = [
        'disponibles' => 'Bons disponibles',
        'achetes' => 'Bons achetés',
        'utilises' => 'Bons utilisés',
        'verifier' => 'Vérifier un code de bon',
    ];

    public const TYPES_LIBELLES = ['entreprises' => 'Bon de formation entreprise', 'cadeaux' => 'Bon cadeau particulier'];

    private const TYPES = ['entreprises', 'cadeaux'];

    public function __construct(private CommandeService $commandes)
    {
    }

    /**
     * Trois vues, sans aucun montant encaissé (l'argent des achats est dans Commandes) :
     *  - disponibles : le catalogue des bons (entreprises + cadeaux), à ajouter ou modifier
     *  - achetes     : les bons achetés par les clients
     *  - utilises    : les bons déjà utilisés (pour une formation)
     */
    public function index(Request $request): View|RedirectResponse
    {
        $onglet = array_key_exists((string) $request->query('onglet'), self::ONGLETS) ? $request->query('onglet') : 'disponibles';
        if ($onglet === 'verifier') {
            return redirect()->route('admin.bons.verifier');
        }

        $q = mb_strtolower(trim((string) $request->query('q', '')));
        $type = in_array($request->query('type'), self::TYPES, true) ? $request->query('type') : null;
        $cherche = fn (array $l) => $q === '' || str_contains(mb_strtolower(implode(' ', array_filter($l, 'is_scalar'))), $q);

        $lignes = match ($onglet) {
            'disponibles' => $this->disponibles(),
            'achetes' => $this->achetes(),
            'utilises' => $this->utilises(),
        };
        $lignes = $lignes->filter(fn ($l) => (! $type || $l['type'] === $type) && $cherche($l))->sortByDesc('date')->values();

        $page = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();

        return view('admin.bons.index', [
            'onglet' => $onglet, 'onglets' => self::ONGLETS, 'q' => $request->query('q', ''), 'type' => $type,
            'lignes' => (new \Illuminate\Pagination\LengthAwarePaginator($lignes->forPage($page, 20)->values(), $lignes->count(), 20, $page,
                ['path' => \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPath()]))->withQueryString(),
            'compteurs' => ['disponibles' => $this->disponibles()->count(), 'achetes' => $this->achetes()->count(), 'utilises' => $this->utilises()->count()],
        ]);
    }

    private function disponibles(): \Illuminate\Support\Collection
    {
        return Bon::all()->map(fn ($b) => [
            'type' => 'entreprises', 'id' => $b->id, 'titre' => $b->titre, 'description' => $b->description, 'image' => $b->image,
            'montant' => $b->montant, 'code' => $b->code_unique, 'visible' => $b->statut === 'actif', 'date' => $b->created_at,
        ])->concat(GiftVoucher::all()->map(fn ($b) => [
            'type' => 'cadeaux', 'id' => $b->id, 'titre' => $b->title, 'description' => $b->description, 'image' => $b->image,
            'montant' => $b->amount, 'code' => $b->code, 'visible' => in_array($b->status, ['active', 'actif'], true), 'date' => $b->created_at,
        ]));
    }

    private function achetes(): \Illuminate\Support\Collection
    {
        return DB::table('voucher_orders')->leftJoin('gift_vouchers', 'gift_vouchers.id', '=', 'voucher_orders.voucher_id')
            ->select('voucher_orders.*', 'gift_vouchers.title as bon_titre')->get()
            ->map(fn ($o) => ['type' => 'cadeaux', 'commande' => 'bons-cadeaux', 'id' => $o->id, 'titre' => $o->bon_titre ?? 'Bon cadeau',
                'code' => $o->code, 'acheteur' => $o->email, 'telephone' => $o->phone, 'utilise' => (bool) $o->is_used,
                'date' => $o->created_at ? Carbon::parse($o->created_at) : null])
            ->concat(DB::table('pro_commandes')->leftJoin('pro_bons', 'pro_bons.id', '=', 'pro_commandes.bon_id')
                ->select('pro_commandes.*', 'pro_bons.titre as bon_titre', 'pro_bons.code_unique as bon_code')->get()
                ->map(fn ($o) => ['type' => 'entreprises', 'commande' => 'bons-entreprises', 'id' => $o->id, 'titre' => $o->bon_titre ?? 'Bon de formation',
                    'code' => $o->bon_code, 'acheteur' => $o->email, 'telephone' => $o->telephone,
                    'utilise' => $o->bon_id && DB::table('pro_utilisation_bons')->where('bon_id', $o->bon_id)->exists(),
                    'date' => $o->created_at ? Carbon::parse($o->created_at) : null]));
    }

    private function utilises(): \Illuminate\Support\Collection
    {
        return DB::table('voucher_orders')->leftJoin('gift_vouchers', 'gift_vouchers.id', '=', 'voucher_orders.voucher_id')
            ->leftJoin('formations', 'formations.id', '=', 'voucher_orders.formation_id')->where('voucher_orders.is_used', true)
            ->select('voucher_orders.*', 'gift_vouchers.title as bon_titre', 'formations.titre as formation_titre')->get()
            ->map(fn ($o) => ['type' => 'cadeaux', 'utilisation' => null, 'id' => $o->id, 'titre' => $o->bon_titre ?? 'Bon cadeau', 'code' => $o->code,
                'client' => $o->email, 'formation' => $o->formation_titre, 'notes' => $o->notes,
                'date' => $o->used_at ? Carbon::parse($o->used_at) : null])
            ->concat(UtilisationBon::with('bon')->get()->map(fn ($u) => ['type' => 'entreprises', 'utilisation' => $u->id, 'id' => $u->id,
                'titre' => $u->bon?->titre ?? 'Bon supprimé', 'code' => $u->bon?->code_unique, 'client' => $u->nom_client,
                'formation' => $u->formation, 'notes' => null, 'date' => $u->created_at]));
    }

    // ---------- Bons entreprises (pro_bons) et bons cadeaux (gift_vouchers) ----------

    public function create(string $type): View
    {
        $this->verifierType($type);

        return view('admin.bons.form', ['type' => $type, 'bon' => null]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $this->verifierType($type);

        if ($type === 'entreprises') {
            $valeurs = $this->avecImage($request, $request->validate($this->reglesEntreprise()), null);
            Bon::create($valeurs + ['statut' => $valeurs['statut'] ?? 'actif']); // code_unique généré par le modèle
        } else {
            $valeurs = $this->avecImage($request, $request->validate($this->reglesCadeau()), null);
            GiftVoucher::create($valeurs + [
                'code' => strtoupper(Str::random(10)),
                'status' => 'active',
            ]);
        }

        return redirect()->route('admin.bons.index', ['onglet' => 'disponibles'])->with('succes', 'Bon créé.');
    }

    public function edit(string $type, int $id): View
    {
        return view('admin.bons.form', ['type' => $type, 'bon' => $this->trouver($type, $id)]);
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $bon = $this->trouver($type, $id);
        $bon->update($this->avecImage($request, $request->validate($type === 'entreprises' ? $this->reglesEntreprise() : $this->reglesCadeau()), $bon));

        return redirect()->route('admin.bons.index', ['onglet' => 'disponibles'])->with('succes', 'Bon modifié.');
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        $this->trouver($type, $id)->delete();

        return redirect()->route('admin.bons.index', ['onglet' => 'disponibles'])->with('succes', 'Bon supprimé.');
    }

    // ---------- Utilisations (pro_utilisation_bons) ----------

    public function createUtilisation(): View
    {
        return view('admin.bons.utilisation', ['bonsActifs' => Bon::where('statut', 'actif')->orderBy('titre')->get()]);
    }

    /** Même règle que l'ancien dashboard : un bon existant ne peut être utilisé qu'une fois. */
    public function storeUtilisation(Request $request): RedirectResponse
    {
        $request->validate([
            'code_unique' => 'required|string',
            'nom_client' => 'required|string|max:255',
            'formation' => 'required|string|max:255',
        ]);

        $bon = Bon::where('code_unique', trim($request->code_unique))->first();
        if (! $bon) {
            return back()->withInput()->withErrors(['code_unique' => "Ce bon n'existe pas."]);
        }
        if (UtilisationBon::where('bon_id', $bon->id)->exists()) {
            return back()->withInput()->withErrors(['code_unique' => 'Ce bon a déjà été utilisé.']);
        }

        UtilisationBon::create(['bon_id' => $bon->id, 'nom_client' => $request->nom_client, 'formation' => $request->formation]);
        \App\Services\Admin\Journal::noter('bon.utilise', 'bon', 'pro_bons:' . $bon->id, 'Bon ' . $bon->code_unique . ' utilisé par ' . $request->nom_client);

        return redirect()->route('admin.bons.index', ['onglet' => 'utilises'])->with('succes', 'Utilisation du bon enregistrée.');
    }

    public function destroyUtilisation(int $id): RedirectResponse
    {
        UtilisationBon::findOrFail($id)->delete();

        return back()->with('succes', 'Utilisation supprimée : le bon peut de nouveau être utilisé.');
    }

    // ---------------------------------------------------------------

    private function verifierType(string $type): void
    {
        if (! in_array($type, self::TYPES, true)) {
            throw new NotFoundHttpException();
        }
    }

    private function trouver(string $type, int $id): Bon|GiftVoucher
    {
        $this->verifierType($type);

        return $type === 'entreprises' ? Bon::findOrFail($id) : GiftVoucher::findOrFail($id);
    }

    /** Image du bon : nouvelle image envoyée, ou retrait demandé. */
    private function avecImage(Request $request, array $valeurs, $bon): array
    {
        unset($valeurs['image']);
        if ($request->hasFile('image')) {
            if ($bon?->image) {
                Storage::disk('public')->delete($bon->image);
            }
            $valeurs['image'] = $request->file('image')->store('bons', 'public');
        } elseif ($bon && $request->boolean('image_supprimer')) {
            Storage::disk('public')->delete((string) $bon->image);
            $valeurs['image'] = null;
        }

        return $valeurs;
    }

    private function reglesEntreprise(): array
    {
        return [
            'titre' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'montant' => 'required|numeric|min:0',
            'statut' => 'nullable|in:actif,inactif',
            'image' => 'nullable|image|max:4096',
        ];
    }

    private function reglesCadeau(): array
    {
        return [
            'title' => 'required|string|max:255',
            'amount' => 'required|integer|min:5000',
            'description' => 'nullable|string|max:255',
            'image' => 'nullable|image|max:4096',
        ];
    }
}
