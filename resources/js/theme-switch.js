const themeForms = 'form[data-theme-switch], form[data-theme-settings]';
const themes = {
    ocean: { label: 'Claro', action: 'Cambiar a modo claro' },
    dark: { label: 'Oscuro', action: 'Cambiar a modo oscuro' },
};

function paintTheme(palette) {
    document.querySelectorAll('[data-theme-sync]').forEach((element) => {
        element.dataset.themePalette = palette;
    });

    const next = palette === 'dark' ? 'ocean' : 'dark';
    document.querySelectorAll('[data-theme-switch]').forEach((form) => {
        form.elements.namedItem('theme_palette').value = next;
        const button = form.querySelector('[type="submit"]');
        button.title = themes[next].action;
        button.setAttribute('aria-label', themes[next].action);
        form.querySelectorAll('[data-theme-icon]').forEach((icon) => {
            icon.style.display = icon.dataset.themeIcon === next ? '' : 'none';
        });
    });

    document.querySelectorAll('[data-theme-settings] input[name="theme_palette"]').forEach((radio) => {
        radio.checked = radio.value === palette;
    });
    document.querySelectorAll('[data-theme-current-label]').forEach((label) => {
        label.textContent = themes[palette].label;
    });
}

async function transitionToTheme(palette) {
    if (document.body.dataset.themePalette === palette || document.hidden
        || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        paintTheme(palette);
        return;
    }

    if (typeof document.startViewTransition === 'function') {
        try {
            await document.startViewTransition(() => paintTheme(palette)).finished;
        } catch {
            paintTheme(palette);
        }
        return;
    }

    const root = document.documentElement;
    root.classList.add('theme-transition-fallback');
    try {
        await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
        paintTheme(palette);
        await new Promise((resolve) => setTimeout(resolve, 220));
    } finally {
        root.classList.remove('theme-transition-fallback');
    }
}

export function initializeThemeSwitch() {
    let saving = false;

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!form.matches(themeForms)) return;

        const logo = form.elements.namedItem('logo');
        const removeLogo = form.elements.namedItem('remove_logo');
        if (logo?.files?.length || removeLogo?.checked) return;

        event.preventDefault();
        if (saving) return;

        const button = form.querySelector('[type="submit"]');
        const errorMessage = form.querySelector('[data-theme-error]');
        if (errorMessage) errorMessage.hidden = true;

        saving = true;
        button.disabled = true;
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new FormData(form),
            });
            if (!response.ok) throw new Error('No se pudo guardar el modo');

            const { palette } = await response.json();
            if (palette !== 'ocean' && palette !== 'dark') throw new Error('Modo inválido');

            await transitionToTheme(palette);
        } catch {
            if (errorMessage) {
                errorMessage.textContent = 'No se pudo cambiar el modo. Intenta de nuevo.';
                errorMessage.hidden = false;
            }
        } finally {
            saving = false;
            button.disabled = false;
        }
    });
}
