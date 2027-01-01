/* SkyLark Host — appearance engine (MD3 / WinUI, light / dark / auto, accent colors) */
(function () {
    'use strict';

    const root = document.documentElement;
    const KEYS = { ui: 'skylark-ui', accent: 'skylark-accent', theme: 'skylark-theme' };
    const DEFAULTS = Object.assign({ ui: 'md3', accent: '#6750A4', theme: 'light' }, window.SKYLARK_DEFAULTS || {});
    const PRESETS = [
        { name: 'violet', color: '#6750A4' },
        { name: 'ocean', color: '#0061A4' },
        { name: 'cyan', color: '#006A6A' },
        { name: 'emerald', color: '#006C4C' },
        { name: 'amber', color: '#8B5000' },
        { name: 'orange', color: '#B3541E' },
        { name: 'rose', color: '#9C4146' },
        { name: 'indigo', color: '#4F46E5' },
        { name: 'slate', color: '#475569' },
    ];

    const isValidHex = (value) => typeof value === 'string' && /^#[0-9a-fA-F]{6}$/.test(value.trim());
    const normalizeHex = (value) => (isValidHex(value) ? value.trim().toUpperCase() : DEFAULTS.accent);
    const isValidUi = (value) => value === 'md3' || value === 'winui';
    const isValidTheme = (value) => value === 'light' || value === 'dark' || value === 'auto';

    function hexToRgb(hex) {
        const clean = hex.replace('#', '');
        return {
            r: parseInt(clean.slice(0, 2), 16),
            g: parseInt(clean.slice(2, 4), 16),
            b: parseInt(clean.slice(4, 6), 16),
        };
    }
    function rgbToHex(r, g, b) {
        const part = (n) => Math.max(0, Math.min(255, Math.round(n))).toString(16).padStart(2, '0');
        return ('#' + part(r) + part(g) + part(b)).toUpperCase();
    }
    function mix(a, b, weightB) {
        const ca = hexToRgb(a);
        const cb = hexToRgb(b);
        return rgbToHex(ca.r + (cb.r - ca.r) * weightB, ca.g + (cb.g - ca.g) * weightB, ca.b + (cb.b - ca.b) * weightB);
    }
    function luminance(hex) {
        const { r, g, b } = hexToRgb(hex);
        const convert = (c) => {
            const s = c / 255;
            return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
        };
        return 0.2126 * convert(r) + 0.7152 * convert(g) + 0.0722 * convert(b);
    }
    function contrastText(hex) {
        return luminance(hex) > 0.42 ? '#111114' : '#FFFFFF';
    }

    function roleVars(accent, dark) {
        if (!dark) {
            const primaryContainer = mix('#FEF7FF', accent, 0.15);
            const onPrimaryContainer = mix(accent, '#000000', 0.46);
            const secondary = mix(accent, '#625B71', 0.35);
            const secondaryContainer = mix('#FEF7FF', accent, 0.13);
            return {
                '--primary': accent,
                '--on-primary': contrastText(accent),
                '--primary-container': primaryContainer,
                '--on-primary-container': onPrimaryContainer,
                '--secondary': secondary,
                '--on-secondary': contrastText(secondary),
                '--secondary-container': secondaryContainer,
                '--on-secondary-container': mix(accent, '#000000', 0.5),
                '--tertiary': mix(accent, '#7D5260', 0.35),
                '--on-tertiary': '#FFFFFF',
                '--tertiary-container': mix('#FEF7FF', mix(accent, '#7D5260', 0.35), 0.16),
                '--on-tertiary-container': mix(accent, '#000000', 0.46),
                '--inverse-primary': mix(accent, '#FFFFFF', 0.55),
                '--nav-active-bg': mix('#FEF7FF', accent, 0.14),
                '--nav-active-ink': mix(accent, '#000000', 0.34),
                '--brand': accent,
                '--brand-soft': primaryContainer,
                '--brand-ink': onPrimaryContainer,
                '--brand-2': mix(accent, '#7D5260', 0.35),
                '--brand-3': secondary,
            };
        }
        const primary = mix(accent, '#FFFFFF', 0.42);
        const primaryContainer = mix('#141218', accent, 0.42);
        return {
            '--primary': primary,
            '--on-primary': contrastText(primary),
            '--primary-container': primaryContainer,
            '--on-primary-container': mix(accent, '#FFFFFF', 0.72),
            '--secondary': mix(accent, '#CCC2DC', 0.42),
            '--on-secondary': contrastText(mix(accent, '#CCC2DC', 0.42)),
            '--secondary-container': mix('#141218', accent, 0.34),
            '--on-secondary-container': mix(accent, '#FFFFFF', 0.72),
            '--tertiary': mix(accent, '#EFB8C8', 0.55),
            '--on-tertiary': '#1D1B20',
            '--tertiary-container': mix('#141218', mix(accent, '#EFB8C8', 0.4), 0.38),
            '--on-tertiary-container': mix(accent, '#FFFFFF', 0.75),
            '--inverse-primary': accent,
            '--nav-active-bg': mix('#1D1B20', accent, 0.26),
            '--nav-active-ink': mix(accent, '#FFFFFF', 0.58),
            '--brand': primary,
            '--brand-soft': primaryContainer,
            '--brand-ink': mix(accent, '#FFFFFF', 0.72),
            '--brand-2': mix(accent, '#EFB8C8', 0.45),
            '--brand-3': mix(accent, '#CCC2DC', 0.4),
        };
    }

    const media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    const urlParams = new URLSearchParams(window.location.search);
    const urlOverride = {
        theme: urlParams.get('theme'),
        ui: urlParams.get('ui'),
        accent: urlParams.get('accent'),
    };
    function readStorage(key) {
        try { return localStorage.getItem(key); } catch (e) { return null; }
    }

    const storedUi = readStorage(KEYS.ui);
    const storedAccent = readStorage(KEYS.accent);
    const storedTheme = readStorage(KEYS.theme);
    const state = {
        ui: isValidUi(storedUi) ? storedUi : (isValidUi(DEFAULTS.ui) ? DEFAULTS.ui : 'md3'),
        accent: isValidHex(storedAccent) ? normalizeHex(storedAccent) : normalizeHex(DEFAULTS.accent),
        theme: isValidTheme(storedTheme) ? storedTheme : (isValidTheme(DEFAULTS.theme) ? DEFAULTS.theme : 'light'),
    };
    if (isValidTheme(urlOverride.theme)) state.theme = urlOverride.theme;
    if (isValidUi(urlOverride.ui)) state.ui = urlOverride.ui;
    if (isValidHex(urlOverride.accent)) state.accent = normalizeHex(urlOverride.accent);

    let resolvedTheme = 'light';

    function resolveTheme() {
        if (state.theme === 'auto') {
            return media && media.matches ? 'dark' : 'light';
        }
        return state.theme === 'dark' ? 'dark' : 'light';
    }

    function applyVars() {
        const vars = roleVars(state.accent, resolvedTheme === 'dark');
        Object.keys(vars).forEach((key) => root.style.setProperty(key, vars[key]));
    }

    function syncUi() {
        document.querySelectorAll('[data-ui-choice]').forEach((el) => {
            el.classList.toggle('is-active', el.getAttribute('data-ui-choice') === state.ui);
            el.setAttribute('aria-pressed', el.getAttribute('data-ui-choice') === state.ui ? 'true' : 'false');
        });
        document.querySelectorAll('[data-theme-choice]').forEach((el) => {
            el.classList.toggle('is-active', el.getAttribute('data-theme-choice') === state.theme);
            el.setAttribute('aria-pressed', el.getAttribute('data-theme-choice') === state.theme ? 'true' : 'false');
        });
        document.querySelectorAll('[data-accent-choice]').forEach((el) => {
            el.classList.toggle('is-active', normalizeHex(el.getAttribute('data-accent-choice')) === state.accent);
        });
        document.querySelectorAll('[data-accent-input]').forEach((el) => {
            if (el.value.toUpperCase() !== state.accent) el.value = state.accent.toLowerCase();
        });
        document.querySelectorAll('[data-accent-value]').forEach((el) => {
            el.textContent = state.accent;
        });
        document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
            const isDark = resolvedTheme === 'dark';
            btn.classList.toggle('is-dark', isDark);
            btn.setAttribute('aria-label', isDark ? '切换浅色模式' : '切换深色模式');
        });
    }

    function apply(persist) {
        resolvedTheme = resolveTheme();
        root.setAttribute('data-ui', state.ui);
        root.setAttribute('data-theme', resolvedTheme);
        root.setAttribute('data-theme-mode', state.theme);
        root.style.colorScheme = resolvedTheme;
        applyVars();
        if (persist) {
            try {
                localStorage.setItem(KEYS.ui, state.ui);
                localStorage.setItem(KEYS.accent, state.accent);
                localStorage.setItem(KEYS.theme, state.theme);
            } catch (e) { /* private mode */ }
        }
        syncUi();
        window.dispatchEvent(new CustomEvent('skylark:themechange', {
            detail: { ui: state.ui, accent: state.accent, mode: state.theme, theme: resolvedTheme },
        }));
    }

    function clearUrlOverrides() {
        try {
            const params = new URLSearchParams(window.location.search);
            let changed = false;
            ['ui', 'theme', 'accent'].forEach((key) => {
                if (params.has(key)) {
                    params.delete(key);
                    changed = true;
                }
            });
            if (changed && window.history && typeof window.history.replaceState === 'function') {
                const qs = params.toString();
                window.history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : '') + window.location.hash);
            }
        } catch (e) { /* ignore */ }
    }

    function setUi(ui) {
        if (!isValidUi(ui)) return;
        state.ui = ui;
        clearUrlOverrides();
        apply(true);
    }
    function setAccent(hex) {
        if (!isValidHex(hex)) return;
        state.accent = normalizeHex(hex);
        clearUrlOverrides();
        apply(true);
    }
    function setMode(mode) {
        if (!isValidTheme(mode)) return;
        state.theme = mode;
        clearUrlOverrides();
        apply(true);
    }
    function reset() {
        state.ui = isValidUi(DEFAULTS.ui) ? DEFAULTS.ui : 'md3';
        state.accent = normalizeHex(DEFAULTS.accent);
        state.theme = isValidTheme(DEFAULTS.theme) ? DEFAULTS.theme : 'light';
        try {
            localStorage.removeItem(KEYS.ui);
            localStorage.removeItem(KEYS.accent);
            localStorage.removeItem(KEYS.theme);
        } catch (e) { /* ignore */ }
        clearUrlOverrides();
        apply(false);
    }
    function getState() {
        return { ui: state.ui, accent: state.accent, theme: state.theme, resolved: resolvedTheme, presets: PRESETS };
    }

    if (media) {
        const onScheme = () => { if (state.theme === 'auto') apply(false); };
        if (media.addEventListener) media.addEventListener('change', onScheme);
        else if (media.addListener) media.addListener(onScheme);
    }

    // apply immediately (before CSS paints)
    resolvedTheme = resolveTheme();
    root.setAttribute('data-ui', state.ui);
    root.setAttribute('data-theme', resolvedTheme);
    root.setAttribute('data-theme-mode', state.theme);
    root.style.colorScheme = resolvedTheme;
    applyVars();

    window.SkyTheme = {
        presetList: PRESETS,
        getState,
        setUi,
        setAccent,
        setMode,
        reset,
        apply: () => apply(true),
        sync: syncUi,
        isDark: () => resolvedTheme === 'dark',
    };

    document.addEventListener('DOMContentLoaded', () => apply(false));
})();
