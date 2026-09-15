(() => {
    'use strict';

    const form = document.getElementById('scan-code');
    const input = document.getElementById('product-code');
    if (!form || !input) return;

    const maxGap = 100;
    const maxAverageGap = 50;
    let code = '';
    let startedAt = 0;
    let lastKeyAt = 0;
    let originalField = null;
    let submitting = false;

    const reset = () => {
        code = '';
        originalField = null;
    };

    const rememberField = (target) => {
        if (!target.matches('input, textarea, select')) return null;
        return {
            target,
            value: target.value,
            start: target.selectionStart,
            end: target.selectionEnd,
            direction: target.selectionDirection
        };
    };

    document.addEventListener('keydown', (event) => {
        if (event.defaultPrevented || event.isComposing || event.ctrlKey || event.altKey || event.metaKey || event.repeat) {
            reset();
            return;
        }
        // The code field keeps its native manual-entry and Enter submission behavior.
        if (event.target === input) {
            reset();
            return;
        }
        if (event.key === 'Shift') return;

        const now = event.timeStamp;
        if (code && now - lastKeyAt > maxGap) reset();

        if (event.key === 'Enter') {
            const isScan = code.length >= 3 && code.length <= input.maxLength &&
                (lastKeyAt - startedAt) / (code.length - 1) <= maxAverageGap;
            if (isScan) {
                event.preventDefault();
                event.stopImmediatePropagation();
                // Undo scanner characters inserted into a customer, search, or quantity field.
                if (originalField) {
                    const { target, value, start, end, direction } = originalField;
                    target.value = value;
                    if (typeof start === 'number' && typeof target.setSelectionRange === 'function') {
                        target.setSelectionRange(start, end, direction);
                    }
                }
                if (!submitting) {
                    input.value = code;
                    submitting = true;
                    form.requestSubmit();
                }
            }
            reset();
            return;
        }

        if (event.key.length !== 1) {
            reset();
            return;
        }
        if (!code) {
            startedAt = now;
            originalField = rememberField(event.target);
        }
        // Keep overlong scans invalid rather than treating their suffix as a new code.
        if (code.length <= input.maxLength) code += event.key;
        lastKeyAt = now;
    }, true);

    document.addEventListener('pointerdown', reset, true);
    document.addEventListener('focusin', reset);
    window.addEventListener('blur', reset);
    window.addEventListener('pageshow', () => {
        submitting = false;
        reset();
    });
})();
