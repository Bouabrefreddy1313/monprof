<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\EtapeSequenceRequest;
use App\Mail\Marketing\SequenceMail;
use App\Models\Marketing\Contact;
use App\Models\Marketing\Sequence;
use App\Models\Marketing\SequenceStep;
use App\Services\Marketing\ContenuEmail;
use App\Services\Marketing\EnvoiTest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * E-mails (étapes) d'une séquence : même éditeur et mêmes variables que les campagnes.
 */
class EtapeController extends Controller
{
    public function create(Sequence $sequence): View
    {
        $derniere = $sequence->etapes()->reorder()->orderByDesc('ordre')->first();

        return view('marketing.sequences.etape', [
            'sequence' => $sequence,
            'etape' => new SequenceStep([
                'delai_jours' => $derniere ? $derniere->delai_jours + 2 : 0,
                'heure_envoi' => $derniere?->heure() ?? '09:00',
            ]),
            'variables' => ContenuEmail::VARIABLES,
        ]);
    }

    public function store(EtapeSequenceRequest $request, Sequence $sequence): RedirectResponse
    {
        $ordre = (int) $sequence->etapes()->reorder()->max('ordre') + 1;
        $etape = $sequence->etapes()->create(array_merge($request->donnees(), ['ordre' => $ordre]));

        return $this->suite($request->input('apres'), $sequence, $etape, 'E-mail ajouté à la séquence.');
    }

    public function edit(Sequence $sequence, SequenceStep $etape): View
    {
        return view('marketing.sequences.etape', [
            'sequence' => $sequence,
            'etape' => $etape,
            'variables' => ContenuEmail::VARIABLES,
        ]);
    }

    public function update(EtapeSequenceRequest $request, Sequence $sequence, SequenceStep $etape): RedirectResponse
    {
        $etape->update($request->donnees());

        return $this->suite($request->input('apres'), $sequence, $etape, 'E-mail enregistré.');
    }

    public function destroy(Sequence $sequence, SequenceStep $etape): RedirectResponse
    {
        $etape->delete();

        // Renumérotation 1, 2, 3…
        $sequence->etapes()->get()->each(fn (SequenceStep $e, int $i) => $e->ordre === $i + 1 ?: $e->forceFill(['ordre' => $i + 1])->save());

        return redirect()->route('marketing.sequences.show', $sequence)->with('succes', 'E-mail supprimé de la séquence.');
    }

    /** HTML complet de l'e-mail pour l'aperçu (sans suivi). */
    public function rendu(Sequence $sequence, SequenceStep $etape): Response
    {
        $html = (new SequenceMail($etape, $this->contactExemple()))->render();

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    /** E-mail de test à l'adresse de l'utilisateur connecté. */
    public function test(Sequence $sequence, SequenceStep $etape): RedirectResponse
    {
        $utilisateur = auth('marketing')->user();
        $exemple = new Contact(['prenom' => explode(' ', trim($utilisateur->nom))[0] ?? '', 'email' => $utilisateur->email]);

        [$succes, $message] = EnvoiTest::envoyer($utilisateur->email, new SequenceMail($etape, $exemple, test: true));

        return back()->with($succes ? 'succes' : 'erreur', $message);
    }

    private function suite(?string $apres, Sequence $sequence, SequenceStep $etape, string $message): RedirectResponse
    {
        return $apres === 'rester'
            ? redirect()->route('marketing.sequences.etapes.edit', [$sequence, $etape])->with('succes', $message)
            : redirect()->route('marketing.sequences.show', $sequence)->with('succes', $message);
    }

    private function contactExemple(): Contact
    {
        return Contact::envoyables()->orderBy('id')->first()
            ?? new Contact(['prenom' => 'Aminata', 'nom' => 'Koné', 'entreprise' => 'École Les Lauriers', 'email' => 'exemple@monprofchezmoi-ci.com']);
    }
}
