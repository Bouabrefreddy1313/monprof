@extends('admin.layouts.app')

@php
    $S = \App\Services\Admin\Leads\LeadService::class;
    $chiffres = preg_replace('/\D/', '', (string) $lead['telephone']);
    // Numéro international pour WhatsApp (Côte d'Ivoire par défaut : 225)
    $whatsapp = $chiffres === '' ? null : (strlen($chiffres) === 10 ? '225' . $chiffres : $chiffres);
@endphp
@section('titre', 'Lead ' . $lead['numero'] . ' – ' . $lead['nom'])

@section('actions')
    <a href="{{ route('admin.prospects.index', ['canal' => $lead['canal']]) }}" class="adm-btn-secondaire mr-auto">
        <x-admin::icone nom="fleche-gauche" class="h-4 w-4" /> Retour aux {{ mb_strtolower($S::CANAUX[$lead['canal']]) }}
    </a>
@endsection

@section('contenu')
<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <div class="space-y-6 xl:col-span-2">
        {{-- Coordonnées --}}
        <section class="adm-carte p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-black text-marque-bleu">{{ $lead['nom'] }}</h2>
                    <p class="text-sm text-slate-500">{{ $lead['origine'] }} · reçu le {{ $lead['date']?->format('d/m/Y à H:i') ?? '—' }}</p>
                    @if ($traitePar)<p class="mt-1 text-sm font-semibold text-marque-bleu">{{ $traitePar }}</p>@endif
                </div>
                <span class="adm-badge {{ $S::BADGES[$lead['statut']] ?? '' }}">{{ $S::STATUTS[$lead['statut']] }}</span>
            </div>
            <dl class="mt-5 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-xs font-extrabold uppercase text-slate-500">Téléphone</dt><dd>@if ($lead['telephone'])<a href="tel:{{ $chiffres }}" class="font-bold text-marque-bleu-vif">{{ $lead['telephone'] }}</a>@else — @endif</dd></div>
                <div><dt class="text-xs font-extrabold uppercase text-slate-500">E-mail</dt><dd>@if ($lead['email'])<a href="mailto:{{ $lead['email'] }}" class="text-marque-bleu-vif">{{ $lead['email'] }}</a>@else — @endif</dd></div>
                <div><dt class="text-xs font-extrabold uppercase text-slate-500">Préférence / précision</dt><dd>{{ $lead['preference'] ?: '—' }}</dd></div>
                <div><dt class="text-xs font-extrabold uppercase text-slate-500">Intéressé par</dt><dd class="font-semibold">{{ $lead['interet'] ?: '—' }}</dd></div>
            </dl>
            @if ($lead['client_id'] && $equipe->estAdmin())
                <a href="{{ route('admin.clients.show', ['particuliers', $lead['client_id']]) }}" class="adm-btn-secondaire adm-btn-sm mt-4"><x-admin::icone nom="personnes" class="h-4 w-4" /> Voir sa fiche client</a>
            @endif
        </section>

        {{-- Relancer --}}
        <section id="relancer" class="adm-carte p-6" x-data="{ message: @js(old('message', $message)) }">
            <h2 class="text-base font-black text-marque-bleu">Relancer ce lead</h2>
            <label for="message" class="adm-label mt-4">Message</label>
            <textarea id="message" x-model="message" rows="7" class="adm-champ"></textarea>

            <div class="mt-4 flex flex-wrap gap-2">
                @if ($whatsapp)
                    <a :href="'https://wa.me/{{ $whatsapp }}?text=' + encodeURIComponent(message)" target="_blank" rel="noopener"
                       @click="mpcmEnregistrerRelance('whatsapp', message)" class="adm-btn bg-emerald-600 text-white hover:bg-emerald-700">
                        <x-admin::icone nom="bulle" class="h-4 w-4" /> Relancer par WhatsApp
                    </a>
                    <a :href="'sms:{{ $chiffres }}?body=' + encodeURIComponent(message)" @click="mpcmEnregistrerRelance('sms', message)" class="adm-btn-bleu">
                        <x-admin::icone nom="bulle" class="h-4 w-4" /> Relancer par SMS
                    </a>
                    <a href="tel:{{ $chiffres }}" @click="mpcmEnregistrerRelance('appel', 'Appel téléphonique')" class="adm-btn-secondaire">
                        Appeler (enregistre la relance)
                    </a>
                @endif
            </div>
            @if ($whatsapp)
                <p class="mt-2 text-xs text-slate-500">WhatsApp et SMS s'ouvrent avec le message prérempli ; la relance est inscrite dans l'historique.</p>
            @endif

            @if ($lead['email'])
                <form method="POST" action="{{ route('admin.prospects.relance-email', [$lead['source'], $lead['id']]) }}" class="mt-5 space-y-3 border-t border-slate-100 pt-5">
                    @csrf
                    <input type="hidden" name="message" :value="message">
                    <label for="sujet" class="adm-label">Objet de l'e-mail</label>
                    <input id="sujet" name="sujet" value="{{ old('sujet', 'MonProfChezMoi – suite à votre demande') }}" required class="adm-champ">
                    <button class="adm-btn-primaire"><x-admin::icone nom="document" class="h-4 w-4" /> Envoyer l'e-mail de relance à {{ $lead['email'] }}</button>
                </form>
            @endif
        </section>

        {{-- Historique --}}
        <section class="adm-carte p-6">
            <h2 class="text-base font-black text-marque-bleu">Historique des relances</h2>
            <ol class="mt-5 space-y-4 border-l-2 border-slate-200 pl-5">
                @forelse ($historique as $h)
                    <li class="relative">
                        <span class="absolute -left-[27px] top-1 h-3 w-3 rounded-full ring-4 ring-white {{ $h['canal'] === 'journal' ? 'bg-slate-300' : 'bg-marque-orange' }}"></span>
                        <p class="text-xs text-slate-500">
                            {{ $h['date']->format('d/m/Y à H:i') }} · {{ $h['auteur'] ?: 'Équipe' }} ·
                            <strong>{{ ['email' => 'E-mail', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'appel' => 'Appel', 'journal' => 'Suivi'][$h['canal']] ?? $h['canal'] }}</strong>
                            {{ $h['sujet'] ? '— ' . $h['sujet'] : '' }}
                        </p>
                        @if ($h['message'])<p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ \Illuminate\Support\Str::limit($h['message'], 500) }}</p>@endif
                    </li>
                @empty
                    <li class="text-sm font-semibold text-marque-orange">Ce lead n'a encore jamais été relancé.</li>
                @endforelse
            </ol>
        </section>

        @if ($diagnostic)
            <section class="adm-carte p-6">
                <h2 class="text-base font-black text-marque-bleu">Résultat du diagnostic en ligne</h2>
                <p class="mt-3 font-bold text-slate-800">{{ $diagnostic->titre_recommandation ?? $diagnostic->titre_cours_recommande ?? 'Aucune recommandation' }}</p>
                @if ($diagnostic->texte_recommandation)<p class="mt-2 whitespace-pre-line rounded-xl bg-slate-50 p-3 text-sm text-slate-700">{{ $diagnostic->texte_recommandation }}</p>@endif
                @if ($diagnostic->session?->answers?->count())
                    <dl class="mt-4 divide-y divide-slate-100 text-sm">
                        @foreach ($diagnostic->session->answers as $a)
                            @php($rep = $a->parsed_reponse)
                            <div class="grid grid-cols-1 gap-1 py-2 sm:grid-cols-2">
                                <dt class="font-semibold text-slate-500">{{ $a->question_label ?? $a->question?->titre ?? $a->question_identifier }}</dt>
                                <dd>{{ is_array($rep) ? implode(', ', array_map(fn ($x) => is_scalar($x) ? $x : json_encode($x), $rep)) : $rep }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </section>
        @endif
    </div>

    <aside class="space-y-6">
        <form method="POST" action="{{ route('admin.prospects.statut', [$lead['source'], $lead['id']]) }}" class="adm-carte space-y-3 p-5">
            @csrf @method('PATCH')
            <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Statut de relance</h2>
            <select name="statut" class="adm-champ">
                @foreach ($S::STATUTS as $cle => $libelle)<option value="{{ $cle }}" @selected($lead['statut'] === $cle)>{{ $libelle }}</option>@endforeach
            </select>
            <button class="adm-btn-bleu w-full">Changer le statut</button>
        </form>

        @if ($lead['statut'] !== 'converti')
            <form method="POST" action="{{ route('admin.prospects.convertir', [$lead['source'], $lead['id']]) }}" class="adm-carte space-y-3 p-5">
                @csrf
                <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Passer ce lead en client</h2>
                @if ($lead['email'] && ! $lead['client_id'])
                    <label class="flex items-start gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="creer_compte" value="1" class="mt-0.5 rounded border-slate-300 text-marque-orange focus:ring-marque-orange">
                        Créer aussi son compte client (il recevra un e-mail pour choisir son mot de passe)
                    </label>
                @endif
                <button class="adm-btn w-full bg-emerald-600 text-white hover:bg-emerald-700"><x-admin::icone nom="coche" class="h-4 w-4" /> Marquer comme devenu client</button>
            </form>
        @endif

        <form method="POST" action="{{ route('admin.prospects.notes', [$lead['source'], $lead['id']]) }}" class="adm-carte space-y-3 p-5">
            @csrf
            <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Notes internes</h2>
            <textarea name="notes" rows="5" class="adm-champ" placeholder="Ce que le prospect a répondu, prochaine étape…">{{ $lead['notes'] }}</textarea>
            <button class="adm-btn-secondaire w-full">Enregistrer les notes</button>
        </form>

        @if ($diagnostic)
            <form method="POST" action="{{ route('admin.leads.assign', $diagnostic->id) }}" class="adm-carte space-y-3 p-5">
                @csrf
                <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Responsable de ce lead</h2>
                <select name="assigned_to" class="adm-champ">
                    <option value="">Personne</option>
                    @foreach ($admins as $a)<option value="{{ $a->id }}" @selected((string) $diagnostic->assigned_to === (string) $a->id)>{{ $a->name }}</option>@endforeach
                </select>
                <button class="adm-btn-secondaire w-full">Confier ce lead</button>
            </form>
            <form method="POST" action="{{ route('admin.leads.change-course', $diagnostic->id) }}" class="adm-carte space-y-3 p-5"
                  x-data="rechercheCours(@js(route('admin.leads.cours')), null, '')" @click.outside="ouvert = false">
                @csrf
                <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Changer le cours recommandé</h2>
                <input type="hidden" name="cours_id" :value="id ?? ''">
                <div class="relative">
                    <input type="text" x-model="q" @input="chercher()" class="adm-champ" placeholder="Rechercher un cours…" autocomplete="off" aria-label="Cours">
                    <ul x-cloak x-show="ouvert" class="absolute z-20 mt-1 max-h-60 w-full overflow-auto rounded-xl bg-white p-1 shadow-lg ring-1 ring-slate-200">
                        <template x-for="item in resultats" :key="item.id"><li><button type="button" @click="choisir(item)" class="w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-orange-50" x-text="item.titre"></button></li></template>
                    </ul>
                </div>
                <button class="adm-btn-secondaire w-full" :disabled="!id">Remplacer le cours recommandé</button>
            </form>
            @if ($equipe->estSuperAdmin() && \Illuminate\Support\Facades\Route::has('particuliers.superadmin.diagnostic.leads.erase'))
                <form method="POST" action="{{ route('particuliers.superadmin.diagnostic.leads.erase', $diagnostic->id) }}" class="adm-carte p-5"
                      onsubmit="return confirm('Effacer toutes les données personnelles de ce prospect (droit à l\'effacement) ? Action irréversible.')">
                    @csrf @method('DELETE')
                    <button class="adm-btn w-full text-red-600 hover:bg-red-50"><x-admin::icone nom="corbeille" class="h-4 w-4" /> Effacer ses données (RGPD)</button>
                </form>
            @endif
        @endif
    </aside>
</div>

@push('scripts')
<script>
    // Inscrit la relance dans l'historique, puis laisse le lien ouvrir WhatsApp / SMS / l'appel.
    function mpcmEnregistrerRelance(canal, message) {
        fetch(@js(route('admin.prospects.relance-telephone', [$lead['source'], $lead['id']])), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify({ canal: canal, message: message }),
            keepalive: true,
        });
    }
</script>
@endpush
@endsection
