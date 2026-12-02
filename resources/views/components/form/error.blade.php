@props(['name'])

@error($name)
    <p {{ $attributes->merge(['class' => 'mt-1 text-xs text-red-700']) }}>{{ $message }}</p>
@enderror
