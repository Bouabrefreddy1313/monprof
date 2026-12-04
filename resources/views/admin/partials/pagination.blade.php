{{-- Pagination en français. Usage : @include('admin.partials.pagination', ['page' => $paginator]) --}}
@if ($page->total() > 0)
    <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-sm text-slate-600 sm:flex-row">
        <p>
            <span class="font-bold text-slate-800">{{ $page->firstItem() }}</span>–<span class="font-bold text-slate-800">{{ $page->lastItem() }}</span>
            sur <span class="font-bold text-slate-800">{{ $page->total() }}</span>
        </p>
        @if ($page->hasPages())
            <nav class="flex items-center gap-1" aria-label="Pagination">
                @php($base = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg px-2 font-bold transition')
                @if ($page->onFirstPage())
                    <span class="{{ $base }} text-slate-300">‹</span>
                @else
                    <a href="{{ $page->previousPageUrl() }}" class="{{ $base }} hover:bg-slate-100" rel="prev" aria-label="Page précédente">‹</a>
                @endif

                @foreach (range(max(1, $page->currentPage() - 2), min($page->lastPage(), $page->currentPage() + 2)) as $n)
                    @if ($n === $page->currentPage())
                        <span class="{{ $base }} bg-marque-orange text-white" aria-current="page">{{ $n }}</span>
                    @else
                        <a href="{{ $page->url($n) }}" class="{{ $base }} hover:bg-slate-100">{{ $n }}</a>
                    @endif
                @endforeach

                @if ($page->hasMorePages())
                    <a href="{{ $page->nextPageUrl() }}" class="{{ $base }} hover:bg-slate-100" rel="next" aria-label="Page suivante">›</a>
                @else
                    <span class="{{ $base }} text-slate-300">›</span>
                @endif
            </nav>
        @endif
    </div>
@endif
