{{--
    Modale de confirmation unique, incluse dans le layout. Elle s'ouvre pour tout formulaire
    portant data-confirmer="Message" (voir resources/js/marketing.js).
--}}
<div x-data x-cloak x-show="$store.confirmation.ouverte" x-transition.opacity
     @keydown.escape.window="$store.confirmation.fermer()"
     class="fixed inset-0 z-[60] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="mkt-confirmation-titre">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="$store.confirmation.fermer()"></div>

    <div x-show="$store.confirmation.ouverte" x-transition
         class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-flottant">
        <div class="flex items-start gap-4">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full"
                 :class="$store.confirmation.variante === 'danger' ? 'bg-red-100 text-red-600' : 'bg-orange-100 text-orange-600'">
                <x-marketing::icone nom="alerte" class="h-6 w-6" />
            </div>
            <div class="min-w-0 flex-1">
                <h2 id="mkt-confirmation-titre" class="text-base font-semibold text-slate-900" x-text="$store.confirmation.titre"></h2>
                <p class="mt-1.5 text-sm text-slate-600" x-text="$store.confirmation.message"></p>
            </div>
        </div>
        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button type="button" class="mkt-btn-secondaire" @click="$store.confirmation.fermer()">Annuler</button>
            <button type="button" x-text="$store.confirmation.bouton" @click="$store.confirmation.valider()"
                    :class="$store.confirmation.variante === 'danger' ? 'mkt-btn-danger' : 'mkt-btn-primaire'"></button>
        </div>
    </div>
</div>
