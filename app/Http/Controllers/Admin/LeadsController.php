<?php

namespace App\Http\Controllers\Admin;

use App\Services\Admin\Journal;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Lead;
use App\Services\Admin\Leads\LeadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rubrique « Nouveaux leads – À relancer » : Leads SMS et Leads e-mail.
 */
class LeadsController extends Controller
{
    public function __construct(private LeadService $leads)
    {
    }

    public function index(Request $request): View
    {
        $filtres = $this->filtres($request);
        $lignes = $this->leads->filtrer($this->leads->tous(), $filtres);

        return view('admin.prospects.index', [
            'filtres' => $filtres,
            'leads' => $this->leads->paginer($lignes),
            'total' => $lignes->count(),
            'aRelancer' => $this->leads->aRelancer(),
            'parStatut' => $this->leads->tous()->where('canal', $filtres['canal'])->countBy('statut'),
        ]);
    }

    public function exporter(Request $request): StreamedResponse
    {
        $filtres = $this->filtres($request);
        $lignes = $this->leads->filtrer($this->leads->tous(), $filtres);

        return response()->streamDownload(function () use ($lignes) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Référence', 'Nom', 'Téléphone', 'E-mail', 'Origine', 'Intérêt', 'Reçu le', 'Relances', 'Dernière relance', 'Statut', 'Notes'], ';');
            foreach ($lignes as $l) {
                fputcsv($out, [$l['numero'], $l['nom'], $l['telephone'], $l['email'], $l['origine'], $l['interet'], $l['date']?->format('d/m/Y H:i'),
                    $l['nb_relances'], $l['derniere_relance']?->format('d/m/Y H:i'), LeadService::STATUTS[$l['statut']] ?? $l['statut'], $l['notes']], ';');
            }
            fclose($out);
        }, 'leads-' . $filtres['canal'] . '-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(string $source, int $id): View
    {
        $lead = $this->leads->trouver($source, $id);
        request()->attributes->set('canal_lead', $lead['canal']); // onglet SMS / e-mail actif dans le menu

        return view('admin.prospects.show', [
            'lead' => $lead,
            'historique' => $this->leads->historique($source, $id),
            'message' => $this->messageParDefaut($lead),
            // Informations propres au diagnostic en ligne (réponses, recommandation, responsable)
            'diagnostic' => $source === 'diagnostic'
                ? Lead::with(['session.answers.question', 'coursRecommande', 'assignee'])->find($id) : null,
            'admins' => Admin::orderBy('name')->get(),
            'traitePar' => Journal::dernier('lead', "$source:$id"),
        ]);
    }

    public function statut(Request $request, string $source, int $id): RedirectResponse
    {
        $request->validate(['statut' => ['required', Rule::in(array_keys(LeadService::STATUTS))]]);
        $this->leads->trouver($source, $id);
        $this->leads->changerStatut($source, $id, $request->statut);
        Journal::noter('lead.statut', 'lead', "$source:$id", 'Statut : « ' . LeadService::STATUTS[$request->statut] . ' »');

        return back()->with('succes', 'Statut : « ' . LeadService::STATUTS[$request->statut] . ' ».');
    }

    public function noter(Request $request, string $source, int $id): RedirectResponse
    {
        $request->validate(['notes' => ['nullable', 'string', 'max:5000']]);
        $this->leads->trouver($source, $id);
        $this->leads->noter($source, $id, (string) $request->notes);
        Journal::noter('lead.note', 'lead', "$source:$id");

        return back()->with('succes', 'Notes enregistrées.');
    }

    /**
     * Relance par e-mail : envoie réellement l'e-mail, puis l'inscrit dans l'historique.
     */
    public function relancerEmail(Request $request, string $source, int $id): RedirectResponse
    {
        $lead = $this->leads->trouver($source, $id);
        abort_unless($lead['email'], 422, "Ce prospect n'a pas d'adresse e-mail.");
        $v = $request->validate(['sujet' => 'required|string|max:255', 'message' => 'required|string|max:10000']);

        try {
            Mail::raw($v['message'], fn ($m) => $m->to($lead['email'])->subject($v['sujet']));
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('erreur', "L'e-mail n'a pas pu être envoyé : vérifiez la configuration d'envoi des e-mails.");
        }

        $this->leads->enregistrerRelance($source, $id, 'email', $v['sujet'], $v['message'], $this->auteur($request));
        Journal::noter('lead.relance', 'lead', "$source:$id", 'Relance par e-mail : « ' . $v['sujet'] . ' »');

        return back()->with('succes', "E-mail de relance envoyé à {$lead['email']}.");
    }

    /**
     * Relance par SMS, WhatsApp ou appel : le message part depuis le téléphone de l'admin
     * (lien ouvert dans la page) ; on enregistre ici la relance dans l'historique.
     */
    public function relancerTelephone(Request $request, string $source, int $id): JsonResponse|RedirectResponse
    {
        $this->leads->trouver($source, $id);
        $v = $request->validate(['canal' => ['required', Rule::in(['sms', 'whatsapp', 'appel'])], 'message' => 'nullable|string|max:5000']);
        $this->leads->enregistrerRelance($source, $id, $v['canal'], null, $v['message'] ?? null, $this->auteur($request));
        Journal::noter('lead.relance', 'lead', "$source:$id", 'Relance par ' . ['sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'appel' => 'appel'][$v['canal']]);

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('succes', 'Relance enregistrée.');
    }

    /** Passer le prospect en client (statut « Devenu client »), avec création du compte si besoin. */
    public function convertir(Request $request, string $source, int $id): RedirectResponse
    {
        $lead = $this->leads->trouver($source, $id);
        $this->leads->changerStatut($source, $id, 'converti');
        Journal::noter('lead.converti', 'lead', "$source:$id");

        if ($request->boolean('creer_compte') && $lead['email'] && ! $lead['client_id']) {
            $userId = DB::table('users')->insertGetId([
                'name' => $lead['nom'], 'email' => $lead['email'], 'password' => Hash::make(Str::random(40)),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            // Le client choisit lui-même son mot de passe grâce au lien reçu par e-mail
            rescue(fn () => Password::broker('users')->sendResetLink(['email' => $lead['email']]));

            // La fiche client est dans la Gestion opérationnelle : un commercial reste sur la fiche du lead
            $suite = \App\Services\Admin\Equipe::connecte()?->estAdmin()
                ? redirect()->route('admin.clients.show', ['particuliers', $userId])
                : back();

            return $suite
                ->with('succes', "{$lead['nom']} est devenu client : compte créé et lien pour choisir son mot de passe envoyé.");
        }

        return back()->with('succes', "{$lead['nom']} est marqué comme devenu client.");
    }

    // ---------------------------------------------------------------

    private function filtres(Request $request): array
    {
        $date = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;

        return [
            'canal' => array_key_exists((string) $request->query('canal'), LeadService::CANAUX) ? $request->query('canal') : 'sms',
            'q' => trim((string) $request->query('q', '')),
            'statut' => in_array($request->query('statut'), ['tous', 'actifs', ...array_keys(LeadService::STATUTS)], true) ? $request->query('statut') : 'actifs',
            'source' => array_key_exists((string) $request->query('source'), LeadService::SOURCES) ? $request->query('source') : null,
            'du' => $date($request->query('du')),
            'au' => $date($request->query('au')),
        ];
    }

    private function auteur(Request $request): string
    {
        return $request->attributes->get('equipe')?->nom() ?? 'Équipe';
    }

    private function messageParDefaut(array $lead): string
    {
        $sujet = $lead['interet'] ? 'concernant « ' . $lead['interet'] . ' »' : '';

        return "Bonjour {$lead['nom']},\n\nC'est l'équipe MonProfChezMoi. Nous revenons vers vous suite à votre demande {$sujet}.\n"
            . "Êtes-vous disponible pour en discuter ? Vous pouvez nous répondre directement ou nous appeler au +225 01 53 75 15 44.\n\nÀ très bientôt,\nL'équipe MonProfChezMoi";
    }
}
