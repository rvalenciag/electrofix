@props([
    'href',
    'active' => false,
    'first' => false,
])

<a
    href="{{ $href }}"
    @class([
        'flex min-h-10 items-center rounded-[9px] px-4 text-sm font-semibold',
        'mt-3' => $first,
        'mt-2' => ! $first,
        'bg-blue-700 text-white' => $active,
        'text-slate-300 hover:bg-slate-800' => ! $active,
    ])
    @if ($active) aria-current="page" @endif
>
    {{ $slot }}
</a>
