{{-- Pagination du dashboard marketing. Usage : {{ $elements->links('marketing.partials.pagination') }} --}}
@if ($paginator->hasPages())
    <nav class="flex flex-col items-center justify-between gap-3 sm:flex-row" aria-label="Pagination">
        <p class="text-sm text-slate-500">
            {{ $paginator->firstItem() }} à {{ $paginator->lastItem() }} sur {{ number_format($paginator->total(), 0, ',', ' ') }}
        </p>

        <ul class="flex items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-300"><x-marketing::icone nom="fleche-gauche" class="h-4 w-4" /></span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100" aria-label="Page précédente">
                        <x-marketing::icone nom="fleche-gauche" class="h-4 w-4" />
                    </a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="px-2 text-sm text-slate-400">…</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="flex h-9 min-w-[2.25rem] items-center justify-center rounded-lg bg-orange-500 px-2 text-sm font-semibold text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="hidden h-9 min-w-[2.25rem] items-center justify-center rounded-lg px-2 text-sm font-medium text-slate-600 hover:bg-slate-100 sm:flex">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100" aria-label="Page suivante">
                        <x-marketing::icone nom="fleche-droite" class="h-4 w-4" />
                    </a>
                @else
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-300"><x-marketing::icone nom="fleche-droite" class="h-4 w-4" /></span>
                @endif
            </li>
        </ul>
    </nav>
@endif
