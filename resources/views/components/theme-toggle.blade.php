<button
    type="button"
    x-data="{
        dark: document.documentElement.classList.contains('dark'),
        init() {
            window.addEventListener('theme-changed', (event) => this.dark = event.detail);
        },
        toggle() {
            this.dark = ! this.dark;
            document.documentElement.classList.toggle('dark', this.dark);
            try {
                localStorage.setItem('theme', this.dark ? 'dark' : 'light');
            } catch (error) {
                // Keep the current page usable if browser storage is unavailable.
            }
            window.dispatchEvent(new CustomEvent('theme-changed', { detail: this.dark }));
        }
    }"
    @click="toggle()"
    x-bind:aria-label="dark ? 'Switch to light mode' : 'Switch to dark mode'"
    x-bind:title="dark ? 'Switch to light mode' : 'Switch to dark mode'"
    {{ $attributes->merge(['class' => 'inline-flex h-10 w-10 items-center justify-center rounded-xl text-stone-600 transition hover:bg-stone-100 hover:text-stone-900 focus:outline-none focus:ring-2 focus:ring-stone-400 dark:text-stone-300 dark:hover:bg-stone-800 dark:hover:text-white']) }}
>
    <svg x-show="! dark" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        <circle cx="12" cy="12" r="4" />
        <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42" />
    </svg>
    <svg x-show="dark" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5a8.5 8.5 0 1 0 12 12Z" />
    </svg>
</button>
