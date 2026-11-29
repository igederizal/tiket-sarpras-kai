@php
    $tone = match ($status ?? '') {
        'bagus' => 'bg-emerald-100 text-emerald-700',
        'cacat_minor' => 'bg-amber-100 text-amber-700',
        'butuh_perbaikan' => 'bg-rose-100 text-rose-700',
        'dalam_perbaikan' => 'bg-sky-100 text-sky-700',
        'afkir' => 'bg-slate-200 text-slate-600',
        default => 'bg-slate-100 text-slate-600',
    };
@endphp
<span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold uppercase {{ $tone }}">
    {{ str_replace('_', ' ', $status ?? '-') }}
</span>
