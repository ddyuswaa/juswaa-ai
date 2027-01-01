{{-- Renders the nav link interface view. --}}
@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-1 pt-1 border-b-2 border-stone-900 text-sm font-medium leading-5 text-stone-900 focus:outline-none focus:border-stone-700 transition duration-150 ease-in-out dark:border-stone-100 dark:text-stone-100'
            : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium leading-5 text-stone-600 hover:text-stone-900 hover:border-stone-300 focus:outline-none focus:text-stone-900 focus:border-stone-300 transition duration-150 ease-in-out dark:text-stone-400 dark:hover:text-stone-100 dark:hover:border-stone-600';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
