{{-- Fiche d'un inscrit (Activités › Inscrits) : présences et progression. Paramètre : $ligne (inscription) --}}
@php
    $presencesInscrit = \Illuminate\Support\Facades\DB::table('activite_presences')->where('inscription_id', $ligne->id)->orderByDesc('date_seance')->get();
    $progressionsInscrit = \Illuminate\Support\Facades\DB::table('activite_progressions')->where('inscription_id', $ligne->id)->orderByDesc('date')->get();
@endphp
<div class="mt-8 grid grid-cols-1 gap-6 border-t border-slate-100 pt-6 lg:grid-cols-2">
    <div>
        <h3 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Présences</h3>
        @if ($presencesInscrit->isEmpty())
            <p class="mt-2 text-sm text-slate-500">Aucune séance enregistrée.</p>
        @else
            <p class="mt-2 text-sm text-slate-700">{{ $presencesInscrit->where('present', true)->count() }} présence(s) sur {{ $presencesInscrit->count() }} séance(s)</p>
            <ul class="mt-2 space-y-1 text-sm">
                @foreach ($presencesInscrit->take(10) as $p)
                    <li>{{ \Illuminate\Support\Carbon::parse($p->date_seance)->format('d/m/Y') }} :
                        <strong class="{{ $p->present ? 'text-emerald-700' : 'text-red-600' }}">{{ $p->present ? 'Présent' : 'Absent' }}</strong>
                        @if ($p->remarque)<span class="text-slate-500">— {{ $p->remarque }}</span>@endif</li>
                @endforeach
            </ul>
        @endif
        <a href="{{ route('admin.activites.presences', ['activite' => $ligne->activite]) }}" class="adm-btn-secondaire adm-btn-sm mt-3">Ouvrir la feuille de présence</a>
    </div>
    <div>
        <h3 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Progression</h3>
        @forelse ($progressionsInscrit as $p)
            <div class="mt-2 rounded-xl bg-slate-50 p-3 text-sm">
                <div class="flex justify-between text-xs text-slate-500"><span>{{ \Illuminate\Support\Carbon::parse($p->date)->format('d/m/Y') }}{{ $p->auteur ? ' · ' . $p->auteur : '' }}</span>
                    @if ($p->niveau)<span class="text-marque-orange">{{ str_repeat('★', $p->niveau) }}{{ str_repeat('☆', 5 - $p->niveau) }}</span>@endif</div>
                <p class="mt-1 whitespace-pre-line text-slate-700">{{ $p->commentaire }}</p>
            </div>
        @empty
            <p class="mt-2 text-sm text-slate-500">Aucune note de progression.</p>
        @endforelse
        <a href="{{ route('admin.ressources.create', ['progressions', 'inscription_id' => $ligne->id]) }}" class="adm-btn-secondaire adm-btn-sm mt-3">Ajouter une note de progression</a>
    </div>
</div>
