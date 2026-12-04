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
        'entreprises' => 'Bons entreprises',
        'cadeaux' => 'Bons cadeaux particuliers',
        'commandes' => 'Commandes de bons',
        'utilisations' => 'Utilisations',
        'verifier' => 'Vérifier un bon',
    ];

    private const TYPES = ['entreprises', 'cadeaux'];

    public function __construct(private CommandeService $commandes)
    {
    }

    public function index(Request $request): View|RedirectResponse
    {
        $onglet = array_key_exists((string) $request->query('onglet'), self::ONGLETS) ? $request->query('onglet') : 'entreprises';
        if ($onglet === 'verifier') {
            return redirect()->route('admin.bons.verifier');
        }

        $q = trim((string) $request->query('q', ''));
        $donnees = ['onglet' => $onglet, 'onglets' => self::ONGLETS, 'q' => $q];

        switch ($onglet) {
            case 'entreprises':
                $donnees['bons'] = Bon::query()
                    ->when($q !== '', fn ($r) => $r->where(fn ($w) => $w->where('titre', 'like', "%$q%")->orWhere('code_unique', 'like', "%$q%")))
                    ->latest()->paginate(20)->withQueryString();
                break;

            case 'cadeaux':
                $donnees['bons'] = GiftVoucher::query()
                    ->when($q !== '', fn ($r) => $r->where(fn ($w) => $w->where('title', 'like', "%$q%")->orWhere('code', 'like', "%$q%")
                        ->orWhere('purchaser_email', 'like', "%$q%")->orWhere('beneficiary_email', 'like', "%$q%")))
                    ->latest()->paginate(20)->withQueryString();
                break;

            case 'commandes':
                $lignes = $this->commandes->filtrer(
                    $this->commandes->depuisSources(['bons-entreprises', 'bons-cadeaux']),
                    ['q' => $q, 'statut' => $request->query('statut'), 'tri' => $request->query('tri', 'date'), 'sens' => $request->query('sens', 'desc')]
                );
                $donnees['commandes'] = $this->commandes->paginer($lignes);
                $donnees['filtres'] = ['q' => $q, 'statut' => in_array($request->query('statut'), Statut::TOUS, true) ? $request->query('statut') : null,
                    'tri' => $request->query('tri', 'date'), 'sens' => $request->query('sens', 'desc')];
                break;

            case 'utilisations':
                $donnees['utilisations'] = UtilisationBon::with('bon')
                    ->when($q !== '', fn ($r) => $r->where(fn ($w) => $w->where('nom_client', 'like', "%$q%")->orWhere('formation', 'like', "%$q%")
                        ->orWhereHas('bon', fn ($b) => $b->where('code_unique', 'like', "%$q%"))))
                    ->latest()->paginate(20)->withQueryString();
                break;
        }

        return view('admin.bons.index', $donnees);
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
            $valeurs = $request->validate($this->reglesEntreprise());
            Bon::create($valeurs + ['statut' => $valeurs['statut'] ?? 'actif']); // code_unique généré par le modèle
        } else {
            $valeurs = $request->validate($this->reglesCadeau());
            GiftVoucher::create($valeurs + [
                'code' => strtoupper(Str::random(10)),
                'status' => 'active',
            ]);
        }

        return redirect()->route('admin.bons.index', ['onglet' => $type])->with('succes', 'Bon créé.');
    }

    public function edit(string $type, int $id): View
    {
        return view('admin.bons.form', ['type' => $type, 'bon' => $this->trouver($type, $id)]);
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $bon = $this->trouver($type, $id);
        $bon->update($request->validate($type === 'entreprises' ? $this->reglesEntreprise() : $this->reglesCadeau()));

        return redirect()->route('admin.bons.index', ['onglet' => $type])->with('succes', 'Bon modifié.');
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        $this->trouver($type, $id)->delete();

        return redirect()->route('admin.bons.index', ['onglet' => $type])->with('succes', 'Bon supprimé.');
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

        return redirect()->route('admin.bons.index', ['onglet' => 'utilisations'])->with('succes', 'Utilisation du bon enregistrée.');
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

    private function reglesEntreprise(): array
    {
        return [
            'titre' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'montant' => 'required|numeric|min:0',
            'statut' => 'nullable|in:actif,inactif',
        ];
    }

    private function reglesCadeau(): array
    {
        return [
            'title' => 'required|string|max:255',
            'amount' => 'required|integer|min:5000',
            'description' => 'nullable|string|max:255',
        ];
    }
}
