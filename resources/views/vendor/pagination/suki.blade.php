@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex flex-wrap items-center justify-between gap-3 text-sm">
        <p class="text-slate-400">
            Menampilkan <span class="font-bold text-white">{{ $paginator->firstItem() }}</span>–<span class="font-bold text-white">{{ $paginator->lastItem() }}</span>
            dari <span class="font-bold text-white">{{ $paginator->total() }}</span>
        </p>

        <div class="flex items-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span class="rounded-lg border border-white/10 px-3 py-1.5 text-slate-600">&laquo;</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 font-bold text-slate-200 hover:bg-white/10">&laquo;</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-slate-500">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="rounded-lg bg-gradient-to-br from-violet-600 to-fuchsia-600 px-3 py-1.5 font-bold text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="hidden rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 font-bold text-slate-300 hover:bg-white/10 sm:inline">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 font-bold text-slate-200 hover:bg-white/10">&raquo;</a>
            @else
                <span class="rounded-lg border border-white/10 px-3 py-1.5 text-slate-600">&raquo;</span>
            @endif
        </div>
    </nav>
@endif
