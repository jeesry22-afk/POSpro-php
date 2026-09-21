const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const { test } = require('node:test');
const { runInNewContext } = require('node:vm');

const source = readFileSync(join(__dirname, '../assets/js/product-stock-scanner.js'), 'utf8');

function setup(barcodeValue = '', stockValue = '0') {
    const listeners = {};
    const barcode = { value: barcodeValue, maxLength: 50 };
    const stock = { value: stockValue, closest: () => ({ classList: { toggle() {} } }) };
    const status = { textContent: '', classList: { toggle() {} } };
    const toggle = { setAttribute() {}, addEventListener(type, fn) { this[type] = fn; } };
    const elements = { 'field-sku': barcode, 'field-stock': stock, 'toggle-stock-scan': toggle, 'barcode-status': status };
    runInNewContext(source, {
        document: { getElementById: id => elements[id], addEventListener: (type, fn) => { listeners[type] = fn; } },
        window: { addEventListener: (type, fn) => { listeners[type] = fn; } }
    });
    let timeStamp = 0;
    const scan = value => {
        let event;
        for (const key of [...value, 'Enter']) {
            timeStamp += 10;
            event = { key, timeStamp, defaultPrevented: false, preventDefault() { this.defaultPrevented = true; }, stopImmediatePropagation() {} };
            listeners.keydown(event);
        }
        return event;
    };
    toggle.click();
    return { barcode, stock, status, scan };
}

test('first scan assigns the barcode and counts one unit', () => {
    const app = setup();
    const enter = app.scan('4801234567890');
    assert.equal(app.barcode.value, '4801234567890');
    assert.equal(app.stock.value, '1');
    assert.equal(enter.defaultPrevented, true);
});

test('matching scans increment editable stock', () => {
    const app = setup('MIL-001', '23');
    app.scan('mil-001');
    assert.equal(app.stock.value, '24');
});

test('a different barcode never changes stock', () => {
    const app = setup('MIL-001', '24');
    app.scan('OTHER-001');
    assert.equal(app.stock.value, '24');
    assert.match(app.status.textContent, /Different barcode detected/);
});
