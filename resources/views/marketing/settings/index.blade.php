@extends('marketing.layouts.app')

@section('titre', 'Paramètres email')
@section('sous-titre', 'Configuration de l\'envoi des e-mails marketing via le SMTP Hostinger.')

@php
    $estAdmin = auth('marketing')->user()->estAdmin();
    $pourcentage = $limite > 0 ? min(100, round($envoyesAujourdhui / $limite * 100)) : 100;
    $couleurJauge = $pourcentage >= 100 ? 'bg-red-500' : ($pourcentage >= 80 ? 'bg-amber-500' : 'bg-orange-500');
@endphp

@section('contenu')
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">

        {{-- ===== Colonne principale ===== --}}
        <div class="space-y-6 xl:col-span-2">

            {{-- Paramètres d'envoi --}}
            <form method="POST" action="{{ route('marketing.settings.update') }}" class="mkt-carte" novalidate>
                @csrf
                @method('PUT')
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="font-semibold text-slate-900">Rythme d'envoi</h2>
                        <p class="mt-0.5 text-sm text-slate-500">Ces valeurs remplacent celles du fichier .env.</p>
                    </div>
                    @unless ($estAdmin)
                        <x-marketing::badge couleur="gris">Lecture seule</x-marketing::badge>
                    @endunless
                </div>

                <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-3">
                    @foreach ($definitions as $cle => $definition)
                        <div>
                            <label for="{{ $cle }}" class="mkt-label">{{ $definition['libelle'] }}</label>
                            <div class="relative">
                                <input id="{{ $cle }}" name="{{ $cle }}" type="number" inputmode="numeric"
                                       min="{{ $definition['min'] }}" max="{{ $definition['max'] }}"
                                       value="{{ old($cle, $parametres[$cle]) }}" @disabled(! $estAdmin)
                                       @class(['mkt-input pr-24 disabled:bg-slate-50 disabled:text-slate-500', 'mkt-input-erreur' => $errors->has($cle)])>
                                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-xs text-slate-400">{{ $definition['unite'] }}</span>
                            </div>
                            @error($cle)
                                <p class="mkt-erreur">{{ $message }}</p>
                            @else
                                <p class="mt-1.5 text-xs text-slate-500">{{ $definition['aide'] }}</p>
                            @enderror
                            <p class="mt-1 text-[11px] font-medium {{ in_array($cle, $personnalises, true) ? 'text-orange-600' : 'text-slate-400' }}">
                                {{ in_array($cle, $personnalises, true) ? 'Valeur personnalisée' : 'Valeur du .env' }}
                            </p>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-col gap-3 border-t border-slate-100 bg-slate-50/60 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-slate-500">
                        Une campagne de {{ $parametres['emails_per_campaign'] }} e-mails espacés de {{ $parametres['delay_seconds'] }} s
                        prend environ <strong class="text-slate-700">{{ max(1, (int) ceil($parametres['emails_per_campaign'] * $parametres['delay_seconds'] / 60)) }} min</strong>.
                    </p>
                    @if ($estAdmin)
                        <x-marketing::bouton icone="coche">Enregistrer</x-marketing::bouton>
                    @endif
                </div>
            </form>

            {{-- Programmation : plage horaire, jours, notifications --}}
            <form method="POST" action="{{ route('marketing.settings.programmation') }}" class="mkt-carte" novalidate>
                @csrf
                @method('PUT')
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="font-semibold text-slate-900">Programmation des e-mails</h2>
                        <p class="mt-0.5 text-sm text-slate-500">Heure d'Abidjan. En dehors de la plage, les e-mails attendent automatiquement le prochain créneau autorisé.</p>
                    </div>
                    <x-marketing::badge couleur="bleu" :point="false">{{ $programmation['libelle'] }}</x-marketing::badge>
                </div>
                <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="plage_debut" class="mkt-label">Envois à partir de</label>
                            <input id="plage_debut" name="plage_debut" type="time" value="{{ old('plage_debut', $programmation['debut']) }}" @disabled(! $estAdmin)
                                   @class(['mkt-input disabled:bg-slate-50', 'mkt-input-erreur' => $errors->has('plage_debut')])>
                        </div>
                        <div>
                            <label for="plage_fin" class="mkt-label">Jusqu'à</label>
                            <input id="plage_fin" name="plage_fin" type="time" value="{{ old('plage_fin', $programmation['fin']) }}" @disabled(! $estAdmin)
                                   @class(['mkt-input disabled:bg-slate-50', 'mkt-input-erreur' => $errors->has('plage_fin')])>
                        </div>
                        @error('plage_debut')<p class="mkt-erreur col-span-2">{{ $message }}</p>@enderror
                        @error('plage_fin')<p class="mkt-erreur col-span-2">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="email_notifications" class="mkt-label">E-mail des notifications</label>
                        <input id="email_notifications" name="email_notifications" type="email" value="{{ old('email_notifications', $programmation['email']) }}" @disabled(! $estAdmin)
                               placeholder="admin@exemple.com" @class(['mkt-input disabled:bg-slate-50', 'mkt-input-erreur' => $errors->has('email_notifications')])>
                        @error('email_notifications')
                            <p class="mkt-erreur">{{ $message }}</p>
                        @else
                            <p class="mt-1.5 text-xs text-slate-500">Reçoit un e-mail quand une campagne programmée démarre et quand elle est terminée (hors plafond marketing).</p>
                        @enderror
                    </div>
                    <fieldset class="md:col-span-2">
                        <legend class="mkt-label">Jours autorisés</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach (\App\Services\Marketing\PlageEnvoi::JOURS as $num => $jour)
                                <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm has-[:checked]:border-orange-300 has-[:checked]:bg-orange-50/60">
                                    <input type="checkbox" name="jours_envoi[]" value="{{ $num }}" @checked(in_array($num, old('jours_envoi', $programmation['jours'])))
                                           @disabled(! $estAdmin) class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                                    {{ $jour }}
                                </label>
                            @endforeach
                        </div>
                        @error('jours_envoi')<p class="mkt-erreur">{{ $message }}</p>@enderror
                    </fieldset>
                </div>
                @if ($estAdmin)
                    <div class="flex justify-end border-t border-slate-100 bg-slate-50/60 px-5 py-4">
                        <x-marketing::bouton icone="coche">Enregistrer la programmation</x-marketing::bouton>
                    </div>
                @endif
            </form>

            {{-- E-mail de test --}}
            <div class="mkt-carte">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">Envoyer un e-mail de test</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Envoi immédiat avec le modèle des e-mails marketing, pour vérifier le SMTP et l'affichage.</p>
                </div>
                <form method="POST" action="{{ route('marketing.settings.test') }}" class="p-5" novalidate>
                    @csrf
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                        <div class="flex-1">
                            <label for="email_test" class="sr-only">Adresse de réception</label>
                            <div class="relative">
                                <x-marketing::icone nom="enveloppe" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                                <input id="email_test" name="email_test" type="email" placeholder="adresse@exemple.com"
                                       value="{{ old('email_test', auth('marketing')->user()->email) }}"
                                       @class(['mkt-input pl-11', 'mkt-input-erreur' => $errors->test->has('email_test')])>
                            </div>
                            @if ($errors->test->has('email_test'))
                                <p class="mkt-erreur">{{ $errors->test->first('email_test') }}</p>
                            @endif
                        </div>
                        <x-marketing::bouton variante="bleu" icone="avion">Envoyer l'e-mail de test</x-marketing::bouton>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">L'envoi peut prendre quelques secondes. Il compte dans le plafond journalier.</p>
                </form>

                @if ($derniersTests->isNotEmpty())
                    <div class="border-t border-slate-100">
                        <p class="px-5 pt-4 text-xs font-semibold uppercase tracking-wide text-slate-400">Derniers tests</p>
                        <ul class="divide-y divide-slate-100">
                            @foreach ($derniersTests as $envoi)
                                <li class="flex flex-col gap-1 px-5 py-3 text-sm sm:flex-row sm:items-center sm:gap-4">
                                    <span class="min-w-0 flex-1 truncate font-medium text-slate-700">{{ $envoi->email }}</span>
                                    <span class="text-xs text-slate-400">{{ $envoi->envoye_at->locale('fr')->diffForHumans() }}</span>
                                    @if ($envoi->statut === 'envoye')
                                        <x-marketing::badge couleur="vert">Envoyé</x-marketing::badge>
                                    @else
                                        <x-marketing::badge couleur="rouge" title="{{ $envoi->erreur }}">Échec</x-marketing::badge>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            {{-- Bonnes pratiques --}}
            <div class="mkt-carte overflow-hidden">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-bleu-50/60 px-5 py-4">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-bleu-600 text-white">
                        <x-marketing::icone nom="info" class="h-5 w-5" />
                    </span>
                    <h2 class="font-semibold text-bleu-900">Bonnes pratiques de délivrabilité</h2>
                </div>
                <ol class="grid grid-cols-1 gap-px bg-slate-100 md:grid-cols-2">
                    @foreach ([
                        ['Testez votre score', 'Envoyez l\'e-mail de test à l\'adresse fournie par mail-tester.com : visez 9/10 ou plus.', 'https://www.mail-tester.com'],
                        ['Vérifiez SPF, DKIM et DMARC', 'Dans hPanel → Emails → votre domaine → Authentification de l\'e-mail (ou DNS), les trois enregistrements doivent être actifs.', null],
                        ['Restez sous les limites', 'Gardez un plafond journalier raisonnable : Hostinger peut bloquer une boîte qui envoie trop vite.', null],
                        ['Soignez vos listes', 'N\'écrivez qu\'aux contacts qui ont accepté, et retirez vite les adresses invalides et les désinscrits.', null],
                    ] as [$titre, $texte, $lien])
                        <li class="bg-white p-5">
                            <p class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                                <x-marketing::icone nom="coche-cercle" class="h-5 w-5 text-emerald-500" /> {{ $titre }}
                            </p>
                            <p class="mt-1.5 text-sm text-slate-500">{{ $texte }}</p>
                            @if ($lien)
                                <a href="{{ $lien }}" target="_blank" rel="noopener" class="mkt-lien mt-2 inline-flex items-center gap-1 text-sm">
                                    Ouvrir mail-tester.com <x-marketing::icone nom="lien-externe" class="h-4 w-4" />
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>

        {{-- ===== Colonne latérale ===== --}}
        <div class="space-y-6">

            {{-- Compteur du jour --}}
            <div class="mkt-carte p-5">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-slate-500">Emails marketing envoyés aujourd'hui</p>
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-orange-50 text-orange-500">
                        <x-marketing::icone nom="avion" class="h-5 w-5" />
                    </span>
                </div>
                <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">
                    {{ $envoyesAujourdhui }} <span class="text-lg font-semibold text-slate-400">/ {{ $limite }}</span>
                </p>
                <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full {{ $couleurJauge }}" style="width: {{ $pourcentage }}%"></div>
                </div>
                <p class="mt-2 text-xs text-slate-500">
                    @if ($envoyesAujourdhui >= $limite)
                        Plafond atteint : les envois reprendront demain.
                    @else
                        Encore {{ $limite - $envoyesAujourdhui }} e-mails possibles aujourd'hui.
                    @endif
                </p>
            </div>

            {{-- Configuration SMTP --}}
            <div class="mkt-carte">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">Configuration SMTP</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Lue depuis le fichier .env du serveur.</p>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    @foreach ($configuration as $libelle => $valeur)
                        <div class="flex items-center justify-between gap-4 px-5 py-3">
                            <dt class="text-slate-500">{{ $libelle }}</dt>
                            <dd class="min-w-0 truncate text-right font-medium text-slate-800" title="{{ $valeur }}">{{ $valeur }}</dd>
                        </div>
                    @endforeach
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-slate-500">Mot de passe</dt>
                        <dd>
                            @if ($motDePasseDefini)
                                <x-marketing::badge couleur="vert">Défini</x-marketing::badge>
                            @else
                                <x-marketing::badge couleur="rouge">Manquant</x-marketing::badge>
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>

            {{-- File d'attente --}}
            <div class="mkt-carte">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">File d'attente</h2>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-slate-500">Connexion</dt>
                        <dd>
                            <x-marketing::badge :couleur="$file['connexion'] === 'database' ? 'vert' : 'jaune'">{{ $file['connexion'] }}</x-marketing::badge>
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-slate-500">Tâche cron</dt>
                        <dd class="text-right">
                            @if ($file['cron_actif'])
                                <x-marketing::badge couleur="vert">Active</x-marketing::badge>
                            @else
                                <x-marketing::badge couleur="rouge">Inactive</x-marketing::badge>
                            @endif
                            <span class="mt-1 block text-xs text-slate-400">
                                {{ $file['dernier_passage'] ? 'Dernier passage ' . $file['dernier_passage']->locale('fr')->diffForHumans() : 'Jamais exécutée' }}
                            </span>
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-slate-500">Tâches en attente</dt>
                        <dd class="font-medium text-slate-800">{{ $file['en_attente'] ?? 'Table jobs absente' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-slate-500">Tâches en échec</dt>
                        <dd>
                            @if ($file['en_echec'] === null)
                                <span class="font-medium text-slate-800">Table failed_jobs absente</span>
                            @elseif ($file['en_echec'] > 0)
                                <x-marketing::badge couleur="rouge">{{ $file['en_echec'] }}</x-marketing::badge>
                            @else
                                <span class="font-medium text-slate-800">0</span>
                            @endif
                        </dd>
                    </div>
                </dl>
                @unless ($file['cron_actif'])
                    <div class="border-t border-slate-100 bg-amber-50/60 px-5 py-4 text-xs text-amber-800">
                        Ajoutez la tâche cron dans hPanel → Avancé → Tâches Cron (toutes les minutes) pour que les e-mails en file d'attente partent.
                    </div>
                @endunless
            </div>
        </div>
    </div>
@endsection
