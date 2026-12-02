@props([
    'title' => 'No se pudo completar la operación.',
    'except' => [],
])

@if ($errors->any() && ! $errors->hasAny($except))
    <div
        role="alert"
        {{ $attributes->merge(['class' => 'rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800']) }}
    >
        <p class="font-semibold">{{ $title }}</p>
        <ul class="mt-2 list-inside list-disc space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
