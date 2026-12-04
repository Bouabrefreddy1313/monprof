<div class="activite-cartes">
    @foreach ($activites as $a)
        <a href="{{ route('particuliers.activites.show', $a->slug) }}" class="activite-carte animate-scroll">
            @if ($a->image)<img src="{{ asset('storage/' . $a->image) }}" alt="{{ $a->titre }}" loading="lazy">@endif
            <div>
                @if ($a->categorie)<div class="section-label-orange">{{ $a->categorie }}</div>@endif
                <h3>{{ $a->titre }}</h3>
                <p>{{ $a->accroche ?: $a->public }}</p>
            </div>
        </a>
    @endforeach
</div>
