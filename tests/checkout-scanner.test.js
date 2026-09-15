const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const { test } = require('node:test');
const { runInNewContext } = require('node:vm');

const source = readFileSync(join(__dirname, '../assets/js/checkout-scanner.js'), 'utf8');

function setup(present = true) {
    const listeners = {};
    const submissions = [];
    const input = field('input');
    input.maxLength = 50;
    const form = { requestSubmit: () => submissions.push(input.value) };
    const page = { matches: () => false };
    let timeStamp = 0;
    const listen = (type, callback) => { listeners[type] = callback; };
    runInNewContext(source, {
        document: {
            getElementById: (id) => present ? (id === 'scan-code' ? form : input) : null,
            addEventListener: listen
        },
        window: { addEventListener: listen }
    });

    const key = (key, target = page, gap = 10, options = {}) => {
        timeStamp += gap;
        const event = {
            key, target, timeStamp, defaultPrevented: false,
            preventDefault() { this.defaultPrevented = true; },
            stopImmediatePropagation() { this.stopped = true; },
            ...options
        };
        listeners.keydown?.(event);
        // Simulate the browser inserting printable keys after the capture listener.
        if (!event.defaultPrevented && key.length === 1 && target.value !== undefined) {
            const start = target.selectionStart ?? target.value.length;
            const end = target.selectionEnd ?? start;
            target.value = target.value.slice(0, start) + key + target.value.slice(end);
            if (target.selectionStart !== null) target.selectionStart = target.selectionEnd = start + 1;
        }
        return event;
    };
    const scan = (code, target = page, gap = 10) => {
        for (const character of code) key(character, target, gap);
        return key('Enter', target, gap);
    };
    return { input, page, submissions, listeners, key, scan };
}

function field(type, value = '') {
    return {
        value,
        selectionStart: type === 'number' ? null : value.length,
        selectionEnd: type === 'number' ? null : value.length,
        selectionDirection: 'none',
        matches: () => true,
        setSelectionRange(start, end, direction) {
            this.selectionStart = start;
            this.selectionEnd = end;
            this.selectionDirection = direction;
        }
    };
}

test('scans from the page or a focused button submit the scan form once', () => {
    for (const target of [undefined, { matches: () => false }]) {
        const app = setup();
        const enter = app.scan('COF-001', target);
        assert.deepEqual(app.submissions, ['COF-001']);
        assert.equal(enter.defaultPrevented, true);
        assert.equal(enter.stopped, true);
        app.scan('COF-001', target);
        assert.equal(app.submissions.length, 1);
    }
});

test('scanning in other editable fields restores their values and selections', () => {
    for (const target of [field('input', 'Alice'), field('input', 'coffee'), field('number', '2')]) {
        const app = setup();
        const original = target.value;
        const selection = target.selectionStart;
        app.scan('1234567890123', target);
        assert.deepEqual(app.submissions, ['1234567890123']);
        assert.equal(target.value, original);
        assert.equal(target.selectionStart, selection);
    }
    const app = setup();
    const customer = field('input', 'Alice Smith');
    customer.selectionStart = 0;
    customer.selectionEnd = 5;
    app.scan('COF-001', customer);
    assert.equal(customer.value, 'Alice Smith');
    assert.equal(customer.selectionStart, 0);
    assert.equal(customer.selectionEnd, 5);
});

test('ordinary typing and manual code entry retain native behavior', () => {
    const app = setup();
    const customer = field('input');
    assert.equal(app.scan('Alice', customer, 150).defaultPrevented, false);
    assert.equal(customer.value, 'Alice');
    assert.deepEqual(app.submissions, []);
    const manual = app.scan('COF-001', app.input, 150);
    assert.equal(manual.defaultPrevented, false);
    assert.equal(app.input.value, 'COF-001');
    assert.deepEqual(app.submissions, []);
});

test('stale, short, overlong and interrupted input cannot submit a scan', () => {
    for (const code of ['12', 'A'.repeat(51)]) {
        const app = setup();
        assert.equal(app.scan(code).defaultPrevented, false);
        assert.deepEqual(app.submissions, []);
    }
    const app = setup();
    for (const key of 'COF-001') app.key(key);
    assert.equal(app.key('Enter', undefined, 200).defaultPrevented, false);
    assert.deepEqual(app.submissions, []);
    for (const interrupt of ['pointerdown', 'focusin', 'blur']) {
        const interrupted = setup();
        for (const key of 'COF-001') interrupted.key(key);
        interrupted.listeners[interrupt]();
        assert.equal(interrupted.key('Enter').defaultPrevented, false);
        assert.deepEqual(interrupted.submissions, []);
    }
});

test('modifier shortcuts, composition and repeats do not become scans', () => {
    for (const options of [{ ctrlKey: true }, { altKey: true }, { metaKey: true }, { isComposing: true }, { repeat: true }]) {
        const app = setup();
        for (const character of 'COF-001') app.key(character, undefined, 10, options);
        assert.equal(app.key('Enter').defaultPrevented, false);
        assert.deepEqual(app.submissions, []);
    }
    const app = setup();
    app.key('Shift');
    app.scan('COF-001');
    assert.deepEqual(app.submissions, ['COF-001']);
});

test('returning through browser history re-enables scanning', () => {
    const app = setup();
    app.scan('COF-001');
    app.listeners.pageshow();
    app.scan('COF-001');
    assert.deepEqual(app.submissions, ['COF-001', 'COF-001']);
});

test('pages without a scan form do not install listeners', () => {
    assert.deepEqual(setup(false).listeners, {});
});
