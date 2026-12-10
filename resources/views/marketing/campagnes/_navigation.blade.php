{{-- Pied de formulaire d'une étape : Retour / Enregistrer / Continuer. Variables : $campagne, $etape --}}
<div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/60 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
    @if ($etape > 1 && $campagne->exists)
        <a href="{{ route(\App\Models\Marketing\Campagne::ETAPES[$etape - 1]['route'], $campagne) }}" class="mkt-btn-fantome">
            <x-marketing::icone nom="fleche-gauche" class="h-4 w-4" /> Étape précédente
        </a>
    @else
        <a href="{{ route('marketing.campagnes.index') }}" class="mkt-btn-fantome">Annuler</a>
    @endif
    <div class="flex flex-col gap-2 sm:flex-row">
        @if ($campagne->exists)
            <button type="submit" name="apres" value="rester" class="mkt-btn-secondaire">
                <span class="mkt-spinner" aria-hidden="true"></span> Enregistrer
            </button>
        @endif
        <button type="submit" name="apres" value="suivant" class="mkt-btn-primaire">
            <span class="mkt-spinner" aria-hidden="true"></span>
            Continuer <x-marketing::icone nom="fleche-droite" class="mkt-btn-icone h-4 w-4" />
        </button>
    </div>
</div>
