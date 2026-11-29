document.addEventListener('DOMContentLoaded', () => {
    const wheel = document.querySelector('[data-dice-wheel]');

    if (!wheel) {
        return;
    }

    const button = wheel.querySelector('[data-wheel-button]');
    const rotor = wheel.querySelector('[data-wheel-rotor]');
    const sectors = Array.from(wheel.querySelectorAll('[data-wheel-value]'));
    const result = wheel.querySelector('[data-wheel-result]');
    const segmentAngle = 360 / sectors.length;
    let rotation = 0;

    button.addEventListener('click', () => {
        if (button.disabled) {
            return;
        }

        

        button.disabled = true;
        const selectedIndex = Math.floor(Math.random() * sectors.length);
        const sectorCenter = (selectedIndex + 0.5) * segmentAngle;
        const currentRotation = ((rotation % 360) + 360) % 360;
        const targetRotation = ((-sectorCenter % 360) + 360) % 360;
        const adjustment = (targetRotation - currentRotation + 360) % 360;

        rotation += 5 * 360 + adjustment;
        rotor.style.transform = `rotate(${rotation}deg)`;
        result.textContent = 'Koło się kręci...';

        rotor.addEventListener('transitionend', () => {
            result.textContent = `Wynik: ${sectors[selectedIndex].dataset.wheelValue}`;
            button.disabled = false;
        }, { once: true });
    });
});