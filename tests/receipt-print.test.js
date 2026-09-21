const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const { test } = require('node:test');
const { runInNewContext } = require('node:vm');

const source = readFileSync(join(__dirname, '../assets/js/receipt-print.js'), 'utf8');

test('receipt auto-prints after animation and Print Receipt repeats it', () => {
    const classes = new Set();
    const handlers = {};
    const timers = [];
    let prints = 0;
    const printLink = { addEventListener: (type, fn) => { handlers.click = fn; }, setAttribute() {}, removeAttribute() {} };
    const paper = { offsetWidth: 100, addEventListener: (type, fn) => { handlers.animationend = fn; } };
    const status = { textContent: '' };
    const experience = {
        dataset: { autoPrint: '1' },
        classList: { contains: name => classes.has(name), add: name => classes.add(name), remove: name => classes.delete(name) },
        querySelector: selector => ({ '[data-print-receipt]': printLink, '[data-receipt-paper]': paper, '[data-print-status]': status })[selector]
    };
    runInNewContext(source, {
        document: { querySelector: () => experience },
        window: { matchMedia: () => ({ matches: false }), setTimeout: fn => { timers.push(fn); return timers.length; }, clearTimeout() {}, print: () => { prints++; } }
    });
    assert.equal(prints, 0);
    assert.equal(classes.has('is-feeding'), false);
    timers.shift()();
    assert.equal(classes.has('is-feeding'), true);
    handlers.animationend({ animationName: 'receipt-feed' });
    assert.equal(prints, 1);
    handlers.click({ preventDefault() {} });
    assert.equal(classes.has('is-feeding'), true);
    assert.equal(prints, 1);
    handlers.animationend({ animationName: 'receipt-feed' });
    assert.equal(prints, 2);
});
