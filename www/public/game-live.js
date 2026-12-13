document.addEventListener('DOMContentLoaded', () => {
    const board = document.querySelector('#game-board[data-positions-url]');
    if (!board) return;

    const updatePlayers = async () => {
        try {
            const response = await fetch(board.dataset.positionsUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                credentials: 'same-origin',
            });
            if (!response.ok) return;

            const state = await response.json();
            const players = state.players;
            board.querySelectorAll('.player-tokens').forEach((tokens) => tokens.remove());

            const playerList = board.querySelector('[data-game-player-list-items]');
            if (playerList) {
                playerList.replaceChildren();
                for (const player of players) {
                    const row = document.createElement('li');
                    row.className = 'game-player-row';
                    row.dataset.gamePlayerRow = '';
                    if (String(player.id) === String(state.currentPlayerId)) row.classList.add('is-active');
                    const swatch = document.createElement('span');
                    swatch.className = 'game-player-swatch';
                    swatch.style.backgroundColor = player.color || '#ffffff';
                    swatch.setAttribute('aria-hidden', 'true');
                    const name = document.createElement('span');
                    name.textContent = player.name;
                    row.append(swatch, name);
                    playerList.append(row);
                }
            }

            for (const player of players) {
                const position = Number(player.position);
                const tile = board.querySelector(`.tile[data-nr-pola="${position}"]`);
                if (!tile || position < 1 || position > 40) continue;

                let tokens = tile.querySelector('.player-tokens');
                if (!tokens) {
                    tokens = document.createElement('span');
                    tokens.className = 'player-tokens';
                    tokens.setAttribute('aria-label', 'Gracze na tym polu');
                    tile.append(tokens);
                }

                const token = document.createElement('span');
                token.className = 'player-token';
                token.style.backgroundColor = player.color || '#ffffff';
                token.title = player.name;
                token.setAttribute('aria-label', player.name);
                token.textContent = [...player.name][0]?.toLocaleUpperCase('pl') ?? '?';
                tokens.append(token);
            }
            window.dispatchEvent(new CustomEvent('game-turn-updated', {
                detail: { canRoll: state.currentPlayerId !== null && players.some((player) => String(player.id) === String(state.currentPlayerId) && String(player.userId) === String(state.currentUserId)) },
            }));
        } catch (error) {
            console.error('Nie udało się odświeżyć pozycji graczy.', error);
        }
    };

    window.addEventListener('game-state-changed', updatePlayers);
    updatePlayers();
    window.setInterval(updatePlayers, 3000);
});
