@props(['order'])
@php
    $tones = [
        'amber' => 'bg-amber-400/10 text-amber-300 ring-amber-400/30',
        'sky' => 'bg-sky-400/10 text-sky-300 ring-sky-400/30',
        'violet' => 'bg-violet-400/10 text-violet-300 ring-violet-400/30',
        'emerald' => 'bg-emerald-400/10 text-emerald-300 ring-emerald-400/30',
        'rose' => 'bg-rose-400/10 text-rose-300 ring-rose-400/30',
        'slate' => 'bg-slate-400/10 text-slate-300 ring-slate-400/30',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 ring-inset '.($tones[$order->tone()] ?? $tones['slate'])]) }}>
    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
    {{ $order->label() }}
</span>
