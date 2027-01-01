{{-- Renders the input label interface view. --}}
@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-medium text-sm text-gray-700 dark:text-stone-300']) }}>
    {{ $value ?? $slot }}
</label>
