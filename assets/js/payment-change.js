(() => {
    'use strict';

    const script = document.currentScript;
    const input = document.getElementById('amount-received');
    const exact = document.getElementById('use-exact-amount');
    const label = document.getElementById('balance-label');
    const value = document.getElementById('change-value');
    if (!script || !input || !exact || !label || !value) return;

    const total = Number.parseInt(script.dataset.total || '0', 10);
    const currency = script.dataset.currency || '';
    const format = (cents) => currency + (cents / 100).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
    const receivedCents = () => {
        if (input.value.trim() === '') return 0;
        const amount = Number(input.value);
        return Number.isFinite(amount) ? Math.round(amount * 100) : 0;
    };
    const update = () => {
        const difference = receivedCents() - total;
        const short = input.value.trim() !== '' && difference < 0;
        label.textContent = short ? 'Amount Due' : 'Change';
        value.textContent = format(Math.abs(short ? difference : Math.max(0, difference)));
        value.classList.toggle('red', short);
        value.classList.toggle('green', !short);
    };

    input.addEventListener('input', update);
    exact.addEventListener('click', () => {
        input.value = (total / 100).toFixed(2);
        update();
        input.focus();
    });
    update();
})();
