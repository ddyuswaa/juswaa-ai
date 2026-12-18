<button
    type="button"
    x-data="{
        dark: document.documentElement.classList.contains('dark'),
        authenticated: @js(auth()->check()),
        init() {
            window.addEventListener('theme-changed', (event) => {
                this.dark = Boolean(event.detail?.dark ?? document.documentElement.classList.contains('dark'));
            });
        },
        toggle() {
            const nextTheme = this.dark ? 'light' : 'dark';
            if (window.applyTheme) {
                window.applyTheme(nextTheme, true);
            }
            if (this.authenticated) {
                const token = document.querySelector('meta[name=csrf-token]')?.content;
                fetch(@js(route('theme.update')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token ?? '',
                    },
                    body: JSON.stringify({ theme: nextTheme }),
                }).catch(() => {});
            }
        }
    }"
    @click="toggle()"
    x-bind:aria-label="dark ? 'Switch to light mode' : 'Switch to dark mode'"
    x-bind:title="dark ? 'Switch to light mode' : 'Switch to dark mode'"
    {{ $attributes->merge(['class' => 'inline-flex h-10 w-10 items-center justify-center rounded-xl text-stone-600 transition hover:bg-stone-100 hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-400 dark:text-stone-300 dark:hover:bg-stone-800 dark:hover:text-white']) }}
>
    <svg x-show="! dark" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        <circle cx="12" cy="12" r="4" />
        <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42" />
    </svg>
    <svg x-show="dark" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5a8.5 8.5 0 1 0 12 12Z" />
    </svg>
</button>
