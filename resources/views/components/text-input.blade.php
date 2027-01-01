{{-- Renders the text input interface view. --}}
@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-lg border-stone-300 bg-white text-stone-900 shadow-sm placeholder:text-stone-500 focus:border-stone-500 focus:ring-stone-500 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100 dark:placeholder:text-stone-400']) }}>
