@props(['message' => session('status')])

@if ($message)
    <div
        role="status"
        {{ $attributes->merge(['class' => 'rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800']) }}
    >
        {{ $message }}
    </div>
@endif
