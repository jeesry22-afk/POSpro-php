(() => {
    'use strict';

    const barcode = document.getElementById('field-sku');
    const stock = document.getElementById('field-stock');
    const toggle = document.getElementById('toggle-stock-scan');
    const status = document.getElementById('barcode-status');
    if (!barcode || !stock || !toggle || !status) return;

    const container = stock.closest('.stock-count-field');
    const maxGap = 100;
    const maxAverageGap = 50;
    let counting = false;
    let code = '';
    let startedAt = 0;
    let lastKeyAt = 0;

    const reset = () => { code = ''; };
    const message = (text, error = false) => {
        status.textContent = text;
        status.classList.toggle('error', error);
    };
    const setCounting = (enabled) => {
        counting = enabled;
        toggle.setAttribute('aria-pressed', String(enabled));
        toggle.textContent = enabled ? 'Stop scan counting' : 'Count stock by scanning';
        container?.classList.toggle('counting', enabled);
        message(enabled ? 'Scan identical items. Each matching scan adds one unit.' : 'Scan counting stopped.');
    };

    toggle.addEventListener('click', () => setCounting(!counting));

    document.addEventListener('keydown', (event) => {
        if (!counting || event.defaultPrevented || event.isComposing || event.ctrlKey || event.altKey || event.metaKey || event.repeat) {
            reset();
            return;
        }
        if (event.key === 'Shift') return;
        const now = event.timeStamp;
        if (code && now - lastKeyAt > maxGap) reset();

        if (event.key === 'Enter') {
            const isScan = code.length >= 3 && code.length <= barcode.maxLength &&
                (lastKeyAt - startedAt) / (code.length - 1) <= maxAverageGap;
            if (isScan) {
                event.preventDefault();
                event.stopImmediatePropagation();
                const assigned = barcode.value.trim();
                if (assigned && assigned.toLocaleLowerCase() !== code.toLocaleLowerCase()) {
                    message(`Different barcode detected: ${code}. Stock was not changed.`, true);
                } else {
                    if (!assigned) barcode.value = code;
                    stock.value = String(Math.min(1000000, Math.max(0, Number.parseInt(stock.value || '0', 10)) + 1));
                    message(`${stock.value} unit${stock.value === '1' ? '' : 's'} counted for barcode ${barcode.value}.`);
                }
            }
            reset();
            return;
        }
        if (event.key.length !== 1) {
            reset();
            return;
        }
        if (!code) startedAt = now;
        if (code.length <= barcode.maxLength) code += event.key;
        lastKeyAt = now;
        event.preventDefault();
    }, true);

    document.addEventListener('pointerdown', (event) => {
        if (event.target !== toggle) reset();
    }, true);
    window.addEventListener('blur', reset);
})();
