/**
 * Deletion flow of asset/js/script.js, driven through the real script in jsdom:
 * what is sent, what counts as deleted, and what the user can do meanwhile.
 *
 * Run from the theme root: npm test
 */
const { test, beforeEach } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { JSDOM } = require('jsdom');

const script = fs.readFileSync(path.join(__dirname, '../../asset/js/script.js'), 'utf8');

// The parts of view/common/delete-confirm-modal.phtml the script relies on.
const page = (redirectUrl) => `<!DOCTYPE html><body>
<header class="main-header"><div class="main-header__main-bar"></div></header>
<button id="first" data-delete-item="5" data-item-title="&lt;b&gt;Volcanes&lt;/b&gt;"></button>
<button id="second" data-delete-item="7" data-item-title="Mareas"></button>
<dialog id="delete-confirm-modal" data-csrf-token="tok&amp;en" data-admin-base-path="/admin" data-redirect-url="${redirectUrl}">
<div class="delete-confirm-modal__overlay"></div>
<p>"<span id="delete-item-title"></span>"</p><p id="delete-error" hidden></p>
<button id="delete-cancel"></button><button id="delete-confirm"></button>
</dialog></body>`;

let window, $, calls, answer, visits;

const settle = () => new Promise((resolve) => setTimeout(resolve, 0));

function load(redirectUrl = '/s/demo/item') {
    // The script only sees its `window` parameter, so navigation can be observed.
    const dom = new JSDOM(page(redirectUrl), { url: 'http://localhost/s/demo/item/5', runScripts: 'outside-only' });
    window = dom.window;
    $ = (id) => window.document.getElementById(id);
    calls = [];
    visits = [];
    answer = () => Promise.resolve({ status: 404 });

    // jsdom has no modal dialogs.
    window.HTMLDialogElement.prototype.showModal = function () { this.open = true; };
    window.HTMLDialogElement.prototype.close = function () { this.open = false; };
    window.fetch = (url, options = {}) => {
        calls.push({ url, method: options.method || 'GET', body: String(options.body || ''), options });
        return answer(url, options);
    };
    const location = {
        assign: (url) => visits.push(url),
        reload: () => visits.push('reload'),
    };
    const scoped = new Proxy(window, {
        get(target, key) {
            if (key === 'location') return location;
            const value = Reflect.get(target, key, target);
            return typeof value === 'function' && !value.prototype ? value.bind(target) : value;
        },
    });
    window.eval(`(function (window) {${script}\n})`)(scoped);
    // jsdom leaves readyState at "loading" until the next turn.
    return settle();
}

const isMissing = (url) => (url.endsWith('/delete') ? { status: 200 } : { status: 404 });

beforeEach(() => load());

test('opening names the item as text, without sending anything', () => {
    $('first').click();
    assert.equal($('delete-confirm-modal').open, true);
    assert.equal($('delete-item-title').textContent, '<b>Volcanes</b>');
    assert.equal($('delete-item-title').children.length, 0);
    assert.deepEqual(calls, []);
});

test('confirming deletes the chosen item, checks it is gone and leaves the page', async () => {
    answer = async (url) => isMissing(url);
    $('first').click();
    $('delete-cancel').click();
    $('second').click();
    $('delete-confirm').click();
    await settle();

    assert.deepEqual(calls.map(({ url, method }) => [method, url]), [
        ['POST', '/admin/item/7/delete'],
        ['GET', '/admin/item/7'],
    ]);
    assert.equal(calls[0].body, 'confirmform_csrf=tok%26en');
    assert.equal(calls[1].options.cache, 'no-store');
    assert.deepEqual(visits, ['/s/demo/item']);
});

test('without a redirect address the page reloads', async () => {
    await load('');
    answer = async (url) => isMissing(url);
    $('first').click();
    $('delete-confirm').click();
    await settle();
    assert.deepEqual(visits, ['reload']);
});

test('a rejected token looks like a success to Omeka, but the item is still there', async () => {
    answer = async () => ({ status: 200 });
    $('first').click();
    $('delete-confirm').click();
    await settle();

    assert.deepEqual(visits, []);
    assert.equal($('delete-error').hidden, false);
    assert.equal($('delete-confirm-modal').open, true);
    assert.equal($('delete-confirm').disabled, false);

    // The error belongs to that attempt.
    $('second').click();
    assert.equal($('delete-error').hidden, true);
});

test('a network failure is reported', async () => {
    answer = async () => { throw new TypeError('Failed to fetch'); };
    $('first').click();
    $('delete-confirm').click();
    await settle();
    assert.deepEqual(visits, []);
    assert.equal($('delete-error').hidden, false);
});

test('while a deletion is pending the dialog cannot be closed nor sent twice', async () => {
    let finish;
    answer = () => new Promise((resolve) => { finish = resolve; });
    $('first').click();
    $('delete-confirm').click();

    $('delete-confirm').click();
    $('delete-cancel').click();
    window.document.querySelector('.delete-confirm-modal__overlay').click();
    const escape = new window.Event('cancel', { cancelable: true });
    $('delete-confirm-modal').dispatchEvent(escape);
    $('second').click();

    assert.equal(calls.length, 1);
    assert.equal(escape.defaultPrevented, true);
    assert.equal($('delete-confirm-modal').open, true);
    assert.equal($('delete-item-title').textContent, '<b>Volcanes</b>');

    answer = async () => ({ status: 404 });
    finish({ status: 200 });
    await settle();
    assert.deepEqual(visits, ['/s/demo/item']);
});

test('buttons that Firefox kept disabled across a reload work again', () => {
    $('delete-confirm').disabled = true;
    $('delete-cancel').disabled = true;
    $('first').click();
    assert.equal($('delete-confirm').disabled, false);
    assert.equal($('delete-cancel').disabled, false);
});
