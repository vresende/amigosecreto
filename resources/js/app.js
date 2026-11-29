const THEME_KEY = 'amigo-secreto:theme';

function readTheme() {
    try {
        return localStorage.getItem(THEME_KEY) ?? 'system';
    } catch {
        return 'system';
    }
}

function applyTheme(theme) {
    const dark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.classList.toggle('dark', dark);
    document.querySelector('meta[name="theme-color"]')?.setAttribute('content', dark ? '#25293c' : '#7367f0');
}

document.addEventListener('alpine:init', () => {
    window.Alpine.store('theme', {
        value: readTheme(),
        set(theme) {
            this.value = theme;
            try {
                localStorage.setItem(THEME_KEY, theme);
            } catch {
                // Storage may be unavailable (private mode); the choice lasts for this page only.
            }
            applyTheme(theme);
        },
    });

    window.Alpine.data('copyText', (text, message = 'Copiado!') => ({
        async copy() {
            try {
                await navigator.clipboard.writeText(text);
            } catch {
                const field = document.createElement('textarea');
                field.value = text;
                document.body.appendChild(field);
                field.select();
                document.execCommand('copy');
                field.remove();
            }
            window.$tsui?.interaction('toast').success(message).send();
        },
    }));

    window.Alpine.data('nativeShare', (payload) => ({
        supported: typeof navigator.share === 'function',
        async share() {
            try {
                await navigator.share(payload);
            } catch {
                // The user closed the share sheet.
            }
        },
    }));

    window.Alpine.data('pasteInto', () => ({
        supported: typeof navigator.clipboard?.readText === 'function',
        async paste(model) {
            try {
                const text = (await navigator.clipboard.readText()).trim();
                if (text) {
                    this.$wire.set(model, text);
                }
            } catch {
                // Permission denied.
            }
        },
    }));
});

window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => applyTheme(readTheme()));
document.addEventListener('livewire:navigated', () => applyTheme(readTheme()));

if ('serviceWorker' in navigator && import.meta.env.PROD) {
    // The app may live in a subfolder (e.g. /amigosecreto), so resolve the worker from the base URL.
    const base = document.querySelector('meta[name="app-base"]')?.content ?? '/';
    window.addEventListener('load', () => navigator.serviceWorker.register(`${base}sw.js`, { scope: base }).catch(() => {}));
}
