document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-game-color-picker]').forEach((picker) => {
        const colors = JSON.parse(picker.dataset.colors || '[]');
        const usedColors = new Set(JSON.parse(picker.dataset.usedColors || '[]'));
        const options = picker.querySelector('[data-color-options]');
        const status = picker.querySelector('[data-color-status]');
        let currentColor = picker.dataset.currentColor || '';
        let saving = false;

        function renderOptions() {
            options.replaceChildren();

            for (const color of colors) {
                const button = document.createElement('button');
                const swatch = document.createElement('span');
                const occupied = usedColors.has(color.hex);

                button.type = 'button';
                button.className = 'game-color-option';
                button.disabled = occupied || saving;
                button.setAttribute('aria-label', `${color.name}${occupied ? ', zajęty' : ''}`);
                button.setAttribute('aria-pressed', String(currentColor === color.hex));
                button.title = occupied ? `${color.name} — zajęty` : color.name;
                swatch.className = 'game-color-option-swatch';
                swatch.style.backgroundColor = color.hex;
                button.append(swatch);

                button.addEventListener('click', () => saveColor(color));
                options.append(button);
            }

            const selected = colors.find((color) => color.hex === currentColor);
            if (!status.dataset.initialized) {
                status.textContent = selected
                    ? `Wybrany kolor: ${selected.name}.`
                    : 'Wybierz jeden z dostępnych kolorów.';
                status.dataset.initialized = 'true';
            }
        }

        async function saveColor(color) {
            if (saving) return;
            saving = true;
            status.textContent = 'Zapisuję kolor...';
            renderOptions();

            try {
                const response = await fetch(picker.dataset.saveUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        color: color.hex,
                        _token: picker.dataset.csrfToken,
                    }),
                });
                const payload = await response.json();
                if (!response.ok) throw new Error(payload.error || 'Nie udało się zapisać koloru.');

                usedColors.delete(color.hex);
                currentColor = payload.color;
                picker.dataset.currentColor = currentColor;

                const playerRow = picker.closest('.color-picker-row')?.previousElementSibling;
                const playerName = playerRow?.querySelector(':scope > span');
                if (playerName) {
                    let indicator = playerName.querySelector('.participant-color-swatch');
                    if (!indicator) {
                        indicator = document.createElement('span');
                        indicator.className = 'participant-color-swatch';
                        playerName.prepend(indicator);
                    }
                    indicator.style.setProperty('--player-color', currentColor);
                }

                status.textContent = `Zapisano kolor: ${color.name}.`;
            } catch (error) {
                status.textContent = error.message;
            } finally {
                saving = false;
                renderOptions();
            }
        }

        renderOptions();
    });
});
