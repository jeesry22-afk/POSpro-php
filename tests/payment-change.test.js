const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const { test } = require('node:test');
const { runInNewContext } = require('node:vm');

const source = readFileSync(join(__dirname, '../assets/js/payment-change.js'), 'utf8');

function setup(total = 5400) {
    const handlers = {};
    const classes = new Set();
    const input = { value: '', focus() {}, addEventListener(type, fn) { handlers[type] = fn; } };
    const exact = { addEventListener(type, fn) { handlers[`exact-${type}`] = fn; } };
    const label = { textContent: '' };
    const value = { textContent: '', classList: { toggle: (name, on) => on ? classes.add(name) : classes.delete(name) } };
    const elements = { 'amount-received': input, 'use-exact-amount': exact, 'balance-label': label, 'change-value': value };
    runInNewContext(source, {
        document: { currentScript: { dataset: { total: String(total), currency: '₱' } }, getElementById: id => elements[id] },
        Number, Math
    });
    return { input, label, value, classes, type(text) { input.value = text; handlers.input(); }, exact() { handlers['exact-click'](); } };
}

test('amount input updates change and shortage immediately', () => {
    const app = setup();
    app.type('100');
    assert.equal(app.label.textContent, 'Change');
    assert.equal(app.value.textContent, '₱46.00');
    app.type('50');
    assert.equal(app.label.textContent, 'Amount Due');
    assert.equal(app.value.textContent, '₱4.00');
    assert.equal(app.classes.has('red'), true);
});

test('exact amount fills the total and clears change', () => {
    const app = setup();
    app.exact();
    assert.equal(app.input.value, '54.00');
    assert.equal(app.value.textContent, '₱0.00');
});
