@props(['game'])
<a href="{{ route('game.show', $game) }}"
   data-game-card
   data-name="{{ strtolower($game->name) }}"
   data-category="{{ $game->category }}"
   class="game-card group aspect-[4/5]"
   style="--glow: {{ $game->color_from }}99; background: linear-gradient(145deg, {{ $game->color_from }}, {{ $game->color_to }});">

    @if ($game->image_url)
        <img src="{{ $game->image_url }}" alt="{{ $game->name }}" loading="lazy"
             class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-110">
    @else
        <span class="cover-art absolute inset-0"></span>
        <span class="absolute -right-4 -top-6 select-none font-display text-[7.5rem] font-extrabold leading-none text-white/20 transition duration-500 group-hover:scale-110 group-hover:text-white/30">
            {{ $game->initials() }}
        </span>
        <span class="absolute left-4 top-4 flex h-11 w-11 items-center justify-center rounded-2xl bg-white/20 text-white backdrop-blur">
            <x-icon name="gamepad" class="h-6 w-6" />
        </span>
    @endif

    <span class="shine"></span>

    <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/85 via-black/45 to-transparent p-4 pt-14">
        <span class="block font-display text-[1.02rem] font-bold leading-tight text-white">{{ $game->name }}</span>
        @if ($game->publisher)
            <span class="mt-0.5 block text-xs text-white/65">{{ $game->publisher }}</span>
        @endif
    </span>

    @if ($game->is_popular)
        <span class="absolute right-3 top-3 inline-flex items-center gap-1 rounded-full bg-black/45 px-2 py-1 text-[0.65rem] font-bold uppercase tracking-wide text-amber-300 backdrop-blur">
            <x-icon name="star" class="h-3 w-3" /> Populer
        </span>
    @endif
</a>
