document.addEventListener('DOMContentLoaded', () => {
    const wheel = document.querySelector('[data-dice-wheel]');
    const board = document.querySelector('#game-board[data-roll-url]');
    if (!wheel || !board) return;

    const button = wheel.querySelector('[data-wheel-button]');
    const rotor = wheel.querySelector('[data-wheel-rotor]');
    const result = wheel.querySelector('[data-wheel-result]');
    let rotation = 0;
    let canRoll = false;

    if (!button || !rotor || !result) return;

    button.disabled = true;
    result.textContent = 'Sprawdzam, czyja jest kolej...';
    button.addEventListener('click', async () => {
        if (!canRoll) {
            result.textContent = 'Nie jest Twoja kolej.';
            return;
        }
        if (button.disabled) {
            return;
        }
        button.disabled = true;
        result.textContent = 'Wysyłam rzut na serwer...';

        try {
            const response = await fetch(board.dataset.rollUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-Token': board.dataset.rollCsrfToken,
                },
                credentials: 'same-origin',
            });
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.error || `Serwer zwrócił HTTP ${response.status}.`);

            const segmentAngle = 360 / 13;
            const sectorCenter = (payload.roll + 0.5) * segmentAngle;
            const targetRotation = ((-sectorCenter % 360) + 360) % 360;
            const currentRotation = ((rotation % 360) + 360) % 360;
            const adjustment = (targetRotation - currentRotation + 360) % 360;
            rotation += 5 * 360 + adjustment;
            rotor.style.transform = `rotate(${rotation}deg)`;
            result.textContent = `Wynik: ${payload.roll}`;
            window.dispatchEvent(new Event('game-state-changed'));
            if (document.querySelectorAll('[data-game-player-row]').length === 1) {
                window.setTimeout(() => window.dispatchEvent(new Event('game-turn-updated')), 100);
            }
        } catch (error) {
            result.textContent = error.message;
        } finally {
            window.setTimeout(() => { button.disabled = !canRoll; }, 3200);
        }
    });

    window.addEventListener('game-turn-updated', (event) => {
        canRoll = event.detail.canRoll;
        button.disabled = !canRoll;
        wheel.classList.toggle('is-inactive', !canRoll);
        button.setAttribute('aria-disabled', String(!canRoll));
    });
});
