document.addEventListener('DOMContentLoaded', () => {
    const input = document.querySelector('[data-player-search]');
    if (!input) return;

    const results = document.querySelector('#player-search-results');
    const status = document.querySelector('#player-search-status');
    const selectedList = document.querySelector('[data-selected-players]');
    const addButton = document.querySelector('[data-add-players]');
    const form = document.querySelector('[data-player-form]');
    const hiddenInputs = document.querySelector('[data-player-inputs]');
    const endpoint = input.dataset.searchUrl;
    const selectedPlayers = new Map();
    const maxPlayers = Number(form.dataset.maxPlayers || 3);
    const excludedPlayerIds = new Set(JSON.parse(form.dataset.excludedPlayerIds || '[]').map(String));
    let timer;
    let activeRequest;

    function renderSelectedPlayers() {
        selectedList.replaceChildren();
        hiddenInputs.replaceChildren();
        addButton.disabled = selectedPlayers.size === 0;

        for (const player of selectedPlayers.values()) {
            const item = document.createElement('li');
            const name = document.createElement('span');
            const remove = document.createElement('button');

            name.textContent = player.displayName;
            remove.type = 'button';
            remove.textContent = 'Usuń';
            remove.setAttribute('aria-label', `Usuń gracza ${player.displayName}`);
            remove.addEventListener('click', () => {
                selectedPlayers.delete(player.id);
                renderSelectedPlayers();
            });

            item.append(name, remove);
            selectedList.append(item);

            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'player_ids[]';
            hidden.value = player.id;
            hiddenInputs.append(hidden);
        }
    }

    input.addEventListener('input', () => {
        window.clearTimeout(timer);
        activeRequest?.abort();
        results.replaceChildren();

        const query = input.value.trim();
        if (query.length < 2) {
            status.textContent = 'Wpisz co najmniej 2 znaki.';
            return;
        }

        status.textContent = 'Szukam...';
        timer = window.setTimeout(async () => {
            activeRequest = new AbortController();
            try {
                const url = new URL(endpoint, window.location.origin);
                url.searchParams.set('q', query);
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: activeRequest.signal,
                });
                if (!response.ok) throw new Error('Search request failed');
                const users = await response.json();
                results.replaceChildren();

                for (const user of users) {
                    const item = document.createElement('li');
                    const choose = document.createElement('button');
                    const id = String(user.id);
                    const alreadySelected = selectedPlayers.has(id);
                    const alreadyInGame = excludedPlayerIds.has(id);
                    const atCapacity = selectedPlayers.size >= maxPlayers;

                    choose.type = 'button';
                    choose.textContent = alreadySelected
                        ? `${user.displayName} (już wybrano)`
                        : alreadyInGame
                            ? `${user.displayName} (już uczestniczy)`
                            : user.displayName;
                    choose.disabled = alreadySelected || alreadyInGame || atCapacity;
                    choose.addEventListener('click', () => {
                        if (selectedPlayers.size >= maxPlayers) return;
                        selectedPlayers.set(id, {
                            id,
                            displayName: user.displayName,
                        });
                        input.value = '';
                        results.replaceChildren();
                        status.textContent = `Wybrano gracza: ${user.displayName}.`;
                        renderSelectedPlayers();
                    });

                    item.append(choose);
                    results.append(item);
                }

                status.textContent = users.length
                    ? `Znaleziono graczy: ${users.length}`
                    : 'Nie znaleziono graczy.';
                if (selectedPlayers.size >= maxPlayers) {
                    status.textContent = 'Gra może mieć maksymalnie 4 uczestników (wraz z mistrzem gry).';
                }
            } catch (error) {
                if (error.name !== 'AbortError') {
                    status.textContent = 'Nie udało się wyszukać graczy.';
                }
            }
        }, 250);
    });
});
