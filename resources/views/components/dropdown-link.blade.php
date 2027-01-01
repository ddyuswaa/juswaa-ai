{{-- Renders the dropdown link interface view. --}}
<a {{ $attributes->merge(['class' => 'block w-full px-4 py-2 text-start text-sm leading-5 text-stone-700 hover:bg-stone-100 focus:outline-none focus:bg-stone-100 transition duration-150 ease-in-out dark:text-stone-200 dark:hover:bg-stone-700 dark:focus:bg-stone-700']) }}>{{ $slot }}</a>
