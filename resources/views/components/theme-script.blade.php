<script>
    (() => {
        const allowedThemes = @js(array_keys(\App\Models\User::THEMES));
        const darkThemes = @js(array_keys(array_filter(\App\Models\User::THEMES, fn (array $theme): bool => $theme['dark'])));
        const rawUserTheme = @js(auth()->user()?->theme);
        const isAuthenticated = @js(auth()->check());
        const savedUserTheme = allowedThemes.includes(rawUserTheme) ? rawUserTheme : null;

        const isValidTheme = (name) => typeof name === 'string' && allowedThemes.includes(name);

        const resolveStoredTheme = () => {
            try {
                const saved = localStorage.getItem('theme');
                if (isValidTheme(saved)) {
                    return saved;
                }
            } catch (error) {
                // Storage may be unavailable in restricted contexts.
            }

            return null;
        };

        const resolveFallbackTheme = () => {
            return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        };

        // The saved account theme wins. A theme toggled in this session updates
        // the in-memory value so Livewire navigation never flips back.
        let currentUserTheme = savedUserTheme;
        let activeTheme = null;

        window.applyTheme = (name, persist = true) => {
            if (! isValidTheme(name)) {
                return false;
            }

            activeTheme = name;

            const isDark = darkThemes.includes(name);
            const root = document.documentElement;

            root.classList.toggle('dark', isDark);

            if (isDark && name !== 'dark') {
                root.setAttribute('data-theme', name);
            } else {
                root.removeAttribute('data-theme');
            }

            if (persist) {
                if (isAuthenticated) {
                    currentUserTheme = name;
                }

                try {
                    localStorage.setItem('theme', name);
                } catch (error) {
                    // Keep the page usable if browser storage is unavailable.
                }
            }

            window.dispatchEvent(new CustomEvent('theme-changed', {
                detail: { theme: name, dark: isDark },
            }));

            return true;
        };

        window.getActiveTheme = () => activeTheme;

        const initialTheme = currentUserTheme ?? resolveStoredTheme() ?? resolveFallbackTheme();
        window.applyTheme(initialTheme, currentUserTheme !== null);

        if (! window.__themeNavigationBound) {
            window.__themeNavigationBound = true;
            document.addEventListener('livewire:navigated', () => {
                const nextTheme = currentUserTheme ?? resolveStoredTheme() ?? resolveFallbackTheme();
                window.applyTheme(nextTheme, false);
            });
        }
    })();
</script>
