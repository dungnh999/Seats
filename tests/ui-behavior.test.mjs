import { readFileSync } from 'node:fs';
import vm from 'node:vm';
import test from 'node:test';
import assert from 'node:assert/strict';

// Evaluate the production Alpine controllers; no browser or third-party test dependency.
function controllers(navigator = {}) {
    const registry = {};
    const Alpine = { data: (name, factory) => { registry[name] = factory; }, start() {} };
    const code = readFileSync(new URL('../resources/js/app.js', import.meta.url), 'utf8')
        .replace("import Alpine from 'alpinejs';", '');
    vm.runInNewContext(code, { Alpine, navigator, window: {}, document: {} });
    return registry;
}

test('copy reports success only after the actual clipboard promise resolves', async () => {
    let resolve, written;
    const state = controllers({ clipboard: { writeText: value => {
        written = value; return new Promise(done => { resolve = done; });
    } } }).seatsCopy();
    state.$refs = { copy: { value: 'http://localhost:8080/events/123' } };
    const copying = state.copy();
    assert.equal(state.message, '');
    assert.equal(written, state.$refs.copy.value);
    resolve(); await copying;
    assert.equal(state.message, 'Link copied!');
});

for (const [name, navigator] of [
    ['permission denied', { clipboard: { writeText: async () => { throw new Error('NotAllowedError'); } } }],
    ['clipboard API unavailable', {}],
]) {
    test(name + ': manual selection fallback never claims copied', async () => {
        const state = controllers(navigator).seatsCopy(); let focused = false, selected = false;
        state.$refs = { copy: { value: 'synthetic-private-link', type: 'password', focus() { focused = true; }, select() { selected = true; } } };
        await state.copy();
        assert.ok(focused && selected);
        assert.equal(state.$refs.copy.type, 'text');
        assert.match(state.message, /Ctrl\+C/);
        assert.notEqual(state.message, 'Link copied!');
    });
}

test('pending submit blocks duplicate mutations and modal dismissal', () => {
    const state = controllers().seatsModal(); let prevented = 0, closes = 0;
    state.$refs = { dialog: { close() { closes++; } } };
    const event = { preventDefault() { prevented++; } };
    state.submit(event);
    assert.equal(state.submitting, true);
    state.submit(event); state.submit(event); state.close();
    assert.equal(prevented, 2);
    assert.equal(closes, 0);
    // New page/controller after validation starts ready; no automatic retry.
    assert.equal(controllers().seatsModal().submitting, false);
});
