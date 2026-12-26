/**
 * The visitor's list (asset/js/resource-list.js), driven through the real script in jsdom.
 *
 * Run from the theme root: npm test
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { JSDOM } = require('jsdom');

const script = fs.readFileSync(path.join(__dirname, '../../asset/js/resource-list.js'), 'utf8');
const KEY = 'rea-list:demo';

const save = (id) => `<button data-list-item="${id}" hidden><span class="material-symbols-outlined">bookmark_add</span>
<span class="save-to-list__label" data-saved="Guardado">Guardar</span></button>`;
const tools = (ids) => `<div id="resource-list-tools" data-ids="${ids}">
<div class="resource-list-tools__own" hidden><input id="resource-list-name"><button id="resource-list-copy"></button>
<button id="resource-list-empty"></button></div>
<div class="resource-list-tools__shared" hidden><button id="resource-list-keep"></button></div></div>`;

function load({ stored, body = save(5) + save(7) } = {}) {
    const dom = new JSDOM(`<!DOCTYPE html><body>
<a id="my-list-link" hidden href="/s/demo/item" data-storage-key="${KEY}" data-full-message="full" data-empty-message="sure">
Mi lista <span class="my-list-link__count"></span></a><div id="my-list-status"></div>${body}</body>`,
    { url: 'http://localhost/s/demo/item', runScripts: 'outside-only' });
    const { window } = dom;
    if (stored !== undefined) {
        window.localStorage.setItem(KEY, typeof stored === 'string' ? stored : JSON.stringify(stored));
    }
    const alerts = [];
    window.alert = (message) => alerts.push(message);
    window.confirm = () => true;
    window.eval(script);
    const $ = (id) => window.document.getElementById(id);
    return {
        window, $, alerts,
        button: (id) => window.document.querySelector(`[data-list-item="${id}"]`),
        kept: () => JSON.parse(window.localStorage.getItem(KEY)),
    };
}

test('saves and removes a resource, and says how many there are', () => {
    const { $, button, kept } = load();
    assert.equal(button(5).hidden, false);
    assert.equal($('my-list-link').hidden, true);

    button(5).click();
    button(7).click();
    assert.deepEqual(kept().ids, [5, 7]);
    assert.match(button(5).textContent, /Guardado/);
    assert.equal($('my-list-status').textContent, 'Mi lista (2)');
    assert.equal($('my-list-link').href, 'http://localhost/s/demo/item?id=5,7&lista=&per_page=100');

    button(5).click();
    assert.deepEqual(kept().ids, [7]);
    assert.match(button(5).textContent, /Guardar\b/);
});

test('survives whatever the storage holds', () => {
    for (const stored of ['{', 'null', '"x"', { ids: 'x' }, { ids: [5, '7', -1, 'a', 5, null] }]) {
        const { button, $ } = load({ stored });
        assert.equal(button(5).hidden, false);
        if (stored.ids && Array.isArray(stored.ids)) {
            assert.match($('my-list-link').href, /id=5,7&/);
        }
    }
});

test('does not go over the limit', () => {
    const ids = Array.from({ length: 100 }, (_, i) => i + 100);
    const { button, alerts, kept } = load({ stored: { ids, name: '' } });
    button(5).click();
    assert.deepEqual(alerts, ['full']);
    assert.equal(kept().ids.length, 100);
});

test('names, shares and empties the own list', () => {
    const { $, window, kept } = load({ stored: { ids: [5, 7], name: 'Mar' }, body: save(5) + tools('7,5') });
    assert.equal(window.document.querySelector('.resource-list-tools__own').hidden, false);
    assert.equal(window.document.querySelector('.resource-list-tools__shared').hidden, true);

    $('resource-list-name').value = 'Agua & sal';
    $('resource-list-name').dispatchEvent(new window.Event('input'));
    assert.equal($('resource-list-copy').dataset.copyText,
        'http://localhost/s/demo/item?id=5,7&lista=Agua%20%26%20sal&per_page=100');

    $('resource-list-empty').click();
    assert.deepEqual(kept(), { ids: [], name: '' });
    assert.equal($('my-list-link').hidden, true);
});

test('keeps the list of someone else without losing the own one', () => {
    const { $, window, kept } = load({ stored: { ids: [5], name: 'Mar' }, body: tools('7,5,9') });
    assert.equal(window.document.querySelector('.resource-list-tools__shared').hidden, false);
    $('resource-list-keep').click();
    assert.deepEqual(kept(), { ids: [5, 7, 9], name: 'Mar' });
});

test('reaches the results that arrive later', async () => {
    const { window, button } = load({ stored: { ids: [9], name: '' } });
    window.document.body.insertAdjacentHTML('beforeend', `<ul>${save(9)}</ul>`);
    await new Promise((resolve) => setTimeout(resolve, 0));
    assert.equal(button(9).hidden, false);
    assert.match(button(9).textContent, /Guardado/);
});

test('does not keep the list of someone else when both do not fit', () => {
    const ids = Array.from({ length: 99 }, (_, i) => i + 100);
    const { $, alerts, kept } = load({ stored: { ids, name: 'Mar' }, body: tools('5,7') });
    $('resource-list-keep').click();
    assert.deepEqual(alerts, ['full']);
    assert.deepEqual(kept(), { ids, name: 'Mar' });

    // The same ones again add nothing, so they fit.
    const full = Array.from({ length: 100 }, (_, i) => i + 100);
    const other = load({ stored: { ids: full, name: '' }, body: tools('100,101') });
    other.$('resource-list-keep').click();
    assert.deepEqual(other.alerts, []);
});
