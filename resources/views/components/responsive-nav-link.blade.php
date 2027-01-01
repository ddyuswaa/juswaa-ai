{{-- Renders the responsive nav link interface view. --}}
@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 border-l-4 border-stone-400 text-start text-base font-medium text-stone-900 bg-stone-100 focus:outline-none focus:text-stone-900 focus:bg-stone-200 focus:border-stone-600 transition duration-150 ease-in-out dark:border-stone-400 dark:bg-stone-800 dark:text-stone-100'
            : 'block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-stone-600 hover:text-stone-900 hover:bg-stone-50 hover:border-stone-300 focus:outline-none focus:text-stone-900 focus:bg-stone-50 focus:border-stone-300 transition duration-150 ease-in-out dark:text-stone-300 dark:hover:border-stone-700 dark:hover:bg-stone-800 dark:hover:text-white';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
