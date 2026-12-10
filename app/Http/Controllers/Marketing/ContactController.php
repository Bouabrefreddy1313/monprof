<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\ActionGroupeeRequest;
use App\Http\Requests\Marketing\AssociationRequest;
use App\Http\Requests\Marketing\ContactRequest;
use App\Models\Marketing\Contact;
use App\Models\Marketing\Liste;
use App\Models\Marketing\Tag;
use App\Services\Marketing\ExportContacts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactController extends Controller
{
    public function index(Request $request): View
    {
        $filtres = $request->only(['q', 'tag', 'liste', 'statut']);

        $contacts = $this->requeteFiltree($filtres)
            ->with('tags')
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('marketing.contacts.index', [
            'contacts' => $contacts,
            'filtres' => $filtres,
            'tags' => Tag::orderBy('nom')->get(),
            'listes' => Liste::orderBy('nom')->get(),
            'total' => Contact::count(),
            'abonnes' => Contact::envoyables()->count(),
        ]);
    }

    public function create(): View
    {
        return view('marketing.contacts.create', [
            'contact' => new Contact(['statut' => 'abonne']),
            'tags' => Tag::orderBy('nom')->get(),
            'listes' => Liste::orderBy('nom')->get(),
        ]);
    }

    public function store(ContactRequest $request): RedirectResponse
    {
        $contact = Contact::create(array_merge($request->safe()->except(['tags', 'listes', 'custom_fields']), [
            'source' => 'manuel',
            'custom_fields' => $request->validated('custom_fields') ?: null,
        ]));
        $contact->tags()->sync($request->validated('tags', []));
        $contact->listes()->sync($request->validated('listes', []));

        return redirect()->route('marketing.contacts.show', $contact)->with('succes', 'Le contact a été ajouté.');
    }

    public function show(Contact $contact): View
    {
        $contact->load(['tags', 'listes']);

        return view('marketing.contacts.show', [
            'contact' => $contact,
            'envois' => $contact->envois()->latest('envoye_at')->paginate(15),
            'tagsDisponibles' => Tag::whereNotIn('id', $contact->tags->pluck('id'))->orderBy('nom')->get(),
            'listesDisponibles' => Liste::whereNotIn('id', $contact->listes->pluck('id'))->orderBy('nom')->get(),
        ]);
    }

    public function edit(Contact $contact): View
    {
        $contact->load(['tags', 'listes']);

        return view('marketing.contacts.edit', [
            'contact' => $contact,
            'tags' => Tag::orderBy('nom')->get(),
            'listes' => Liste::orderBy('nom')->get(),
        ]);
    }

    public function update(ContactRequest $request, Contact $contact): RedirectResponse
    {
        $donnees = $request->safe()->except(['tags', 'listes', 'custom_fields', 'statut']);
        $contact->fill($donnees);
        $contact->custom_fields = $request->validated('custom_fields') ?: null;

        if ($request->validated('statut') === 'desabonne') {
            $contact->save();
            $contact->desabonner();
        } else {
            $contact->statut = $request->validated('statut');
            $contact->save();
        }

        $contact->tags()->sync($request->validated('tags', []));
        $contact->listes()->sync($request->validated('listes', []));

        return redirect()->route('marketing.contacts.show', $contact)->with('succes', 'Le contact a été modifié.');
    }

    public function destroy(Contact $contact): RedirectResponse
    {
        $contact->delete();

        return redirect()->route('marketing.contacts.index')->with('succes', 'Le contact ' . $contact->email . ' a été supprimé.');
    }

    public function desabonner(Contact $contact): RedirectResponse
    {
        $contact->desabonner();

        return back()->with('succes', $contact->email . ' est désabonné : il ne recevra plus aucun e-mail marketing.');
    }

    public function ajouter(AssociationRequest $request, Contact $contact): RedirectResponse
    {
        if ($tagId = $request->validated('tag_id')) {
            $contact->tags()->syncWithoutDetaching([$tagId]);

            return back()->with('succes', 'Tag ajouté.');
        }

        $contact->listes()->syncWithoutDetaching([$request->validated('liste_id')]);

        return back()->with('succes', 'Contact ajouté à la liste.');
    }

    public function retirerTag(Contact $contact, Tag $tag): RedirectResponse
    {
        $contact->tags()->detach($tag->id);

        return back()->with('succes', 'Tag « ' . $tag->nom . ' » retiré.');
    }

    public function retirerListe(Contact $contact, Liste $liste): RedirectResponse
    {
        $contact->listes()->detach($liste->id);

        return back()->with('succes', 'Contact retiré de la liste « ' . $liste->nom . ' ».');
    }

    /** Actions groupées sur les contacts cochés. */
    public function actions(ActionGroupeeRequest $request): RedirectResponse|StreamedResponse
    {
        $ids = Contact::whereIn('id', $request->validated('ids'))->pluck('id');
        $nombre = $ids->count();
        $libelle = $nombre . ' contact' . ($nombre > 1 ? 's' : '');

        switch ($request->validated('action')) {
            case 'exporter':
                return ExportContacts::telecharger(Contact::whereIn('id', $ids)->orderBy('email'));

            case 'supprimer':
                Contact::whereIn('id', $ids)->get()->each->delete();

                return back()->with('succes', $libelle . ' supprimé' . ($nombre > 1 ? 's' : '') . '.');

            case 'ajouter_tag':
                $tag = Tag::findOrFail($request->validated('tag_id'));
                $tag->contacts()->syncWithoutDetaching($ids);

                return back()->with('succes', 'Tag « ' . $tag->nom . ' » ajouté à ' . $libelle . '.');

            case 'retirer_tag':
                $tag = Tag::findOrFail($request->validated('tag_id'));
                $tag->contacts()->detach($ids);

                return back()->with('succes', 'Tag « ' . $tag->nom . ' » retiré de ' . $libelle . '.');

            case 'ajouter_liste':
                $liste = Liste::findOrFail($request->validated('liste_id'));
                $liste->contacts()->syncWithoutDetaching($ids);

                return back()->with('succes', $libelle . ' ajouté' . ($nombre > 1 ? 's' : '') . ' à la liste « ' . $liste->nom . ' ».');

            default: // retirer_liste
                $liste = Liste::findOrFail($request->validated('liste_id'));
                $liste->contacts()->detach($ids);

                return back()->with('succes', $libelle . ' retiré' . ($nombre > 1 ? 's' : '') . ' de la liste « ' . $liste->nom . ' ».');
        }
    }

    /** Export CSV de tous les contacts correspondant aux filtres actuels. */
    public function export(Request $request): StreamedResponse
    {
        return ExportContacts::telecharger($this->requeteFiltree($request->only(['q', 'tag', 'liste', 'statut']))->orderBy('email'));
    }

    private function requeteFiltree(array $filtres): Builder
    {
        return Contact::query()
            ->recherche($filtres['q'] ?? null)
            ->when($filtres['tag'] ?? null, fn (Builder $q, $tag) => $q->whereHas('tags', fn ($t) => $t->where('mkt_tags.id', $tag)))
            ->when($filtres['liste'] ?? null, fn (Builder $q, $liste) => $q->whereHas('listes', fn ($l) => $l->where('mkt_lists.id', $liste)))
            ->when(
                array_key_exists($filtres['statut'] ?? '', Contact::STATUTS),
                fn (Builder $q) => $q->where('statut', $filtres['statut'])
            );
    }
}
