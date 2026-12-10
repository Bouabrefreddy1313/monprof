{{-- Vidéo YouTube légère : image d'aperçu, le lecteur ne se charge qu'au clic. Variable : $video (identifiant) --}}
@if ($video)
    <button type="button" data-youtube="{{ $video }}" class="t-video group" aria-label="Lire la vidéo"
            style="background-image: url('https://i.ytimg.com/vi/{{ $video }}/hqdefault.jpg')">
        <span class="absolute inset-0 bg-black/20 transition group-hover:bg-black/10"></span>
        <span class="absolute left-1/2 top-1/2 flex h-16 w-16 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full text-white shadow-xl transition group-hover:scale-110"
              style="background-color: var(--bouton, #FF6B35)">
            <svg viewBox="0 0 24 24" fill="currentColor" class="ml-1 h-8 w-8" aria-hidden="true"><path d="M8 5.14v13.72a1 1 0 0 0 1.52.85l11-6.86a1 1 0 0 0 0-1.7l-11-6.86A1 1 0 0 0 8 5.14Z"/></svg>
        </span>
    </button>
@endif
