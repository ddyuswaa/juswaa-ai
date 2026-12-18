<script>
    (() => {
        const allowedThemes = @js(array_keys(\App\Models\User::THEMES));
        const darkThemes = @js(array_keys(array_filter(\App\Models\User::THEMES, fn (array $theme): bool => $theme['dark'])));
        const rawUserTheme = @js(auth()->user()?->theme);
        const userTheme = allowedThemes.includes(rawUserTheme) ? rawUserTheme : null;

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

        const initialTheme = userTheme ?? resolveStoredTheme() ?? resolveFallbackTheme();
        window.applyTheme(initialTheme, userTheme !== null);

        if (! window.__themeNavigationBound) {
            window.__themeNavigationBound = true;
            document.addEventListener('livewire:navigated', () => {
                const activeTheme = resolveStoredTheme() ?? userTheme ?? resolveFallbackTheme();
                window.applyTheme(activeTheme, false);
            });
        }
    })();
</script>
