@props(['size' => 38, 'text' => true, 'sub' => null])
@php $gid = 'lg'.substr(md5(uniqid('', true)), 0, 6); @endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 40 40" fill="none" aria-hidden="true" class="shrink-0">
        <defs>
            <linearGradient id="{{ $gid }}a" x1="4" y1="2" x2="36" y2="38" gradientUnits="userSpaceOnUse">
                <stop stop-color="#a78bfa"/><stop offset=".55" stop-color="#8b5cf6"/><stop offset="1" stop-color="#22d3ee"/>
            </linearGradient>
            <linearGradient id="{{ $gid }}b" x1="14" y1="8" x2="26" y2="32" gradientUnits="userSpaceOnUse">
                <stop stop-color="#fff"/><stop offset="1" stop-color="#ddd6fe"/>
            </linearGradient>
        </defs>
        <path d="M20 2.5 35.5 11.25v17.5L20 37.5 4.5 28.75v-17.5L20 2.5Z" fill="#150f2e" stroke="url(#{{ $gid }}a)" stroke-width="1.8" stroke-linejoin="round"/>
        <path d="M20 7 31.6 13.6v12.8L20 33 8.4 26.4V13.6L20 7Z" fill="url(#{{ $gid }}a)" fill-opacity=".14"/>
        <path d="M22.4 9.5 12.5 21.2h6.4l-1.5 9.3 9.9-11.9h-6.5l1.6-9.1Z" fill="url(#{{ $gid }}b)"/>
    </svg>
    @if ($text)
        <span class="flex flex-col leading-none">
            <span class="font-display text-[1.15rem] font-black tracking-tight text-white">SUKI<span class="ml-1 bg-gradient-to-r from-violet-300 to-cyan-300 bg-clip-text font-extrabold text-transparent">CELL</span></span>
            @if ($sub)<span class="mt-1 text-[0.6rem] font-bold uppercase tracking-[0.22em] text-slate-500">{{ $sub }}</span>@endif
        </span>
    @endif
</span>
