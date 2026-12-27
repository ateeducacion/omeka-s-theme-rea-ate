/**
 * Search button of the header on small screens (asset/js/script.js) and the links that the
 * menu adds (asset/js/navigation.js), driven through the real scripts in jsdom.
 *
 * Run from the theme root: npm test
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { JSDOM } = require('jsdom');

const script = (name) => fs.readFileSync(path.join(__dirname, '../../asset/js', name), 'utf8');

const page = `<!DOCTYPE html><body><header class="main-header"><div class="main-header__main-bar">
<button class="main-header__search-toggle" hidden aria-expanded="false" aria-controls="header-search-mobile"></button>
<nav class="main-navigation"><ul class="navigation"><li><a href="/a">A</a></li></ul>
<div class="main-navigation__toggle" tabindex="0" aria-expanded="false"></div></nav>
<nav id="menu-drawer" inert data-close-text="Cerrar" data-previous-text="Anterior"><a href="." id="menu-backer"></a>
<div id="menu-clones"></div><ul class="menu-drawer__extra"><li><a id="advanced" href="/s">S</a></li><li><a id="login" href="/l">L</a></li></ul></nav>
<div id="header-search-mobile"><form><input type="text" id="text"><button id="send"></button></form></div>
</div></header><a id="outside" href="#">x</a></body>`;

function load(...names) {
    const dom = new JSDOM(page, { url: 'http://localhost/', runScripts: 'outside-only' });
    const { window } = dom;
    const { document } = window;
    names.forEach((name) => window.eval(script(name)));
    document.dispatchEvent(new window.Event('DOMContentLoaded'));
    return {
        document,
        header: document.querySelector('.main-header'),
        toggle: document.querySelector('.main-header__search-toggle'),
        menu: document.querySelector('.main-navigation__toggle'),
        $: (id) => document.getElementById(id),
        press: (key, options = {}) => document.activeElement.dispatchEvent(
            new window.KeyboardEvent('keydown', { key, bubbles: true, cancelable: true, ...options })
        ),
    };
}

test('the button opens the search with the focus in the field', () => {
    const { document, header, toggle, $ } = load('script.js');
    assert.equal(toggle.hidden, false);
    assert.equal(header.classList.contains('has-search-toggle'), true);
    assert.equal(header.classList.contains('search-open'), false);

    toggle.click();
    assert.equal(header.classList.contains('search-open'), true);
    assert.equal(toggle.getAttribute('aria-expanded'), 'true');
    assert.equal(document.activeElement, $('text'));

    toggle.click();
    assert.equal(header.classList.contains('search-open'), false);
    assert.equal(toggle.getAttribute('aria-expanded'), 'false');
});

test('Escape closes it and gives the focus back; otherwise it does nothing', () => {
    const { document, header, toggle, $, press } = load('script.js');
    $('outside').focus();
    press('Escape');
    assert.equal(document.activeElement, $('outside'));

    toggle.click();
    press('Escape');
    assert.equal(header.classList.contains('search-open'), false);
    assert.equal(document.activeElement, toggle);
});

test('it stays open inside the form and closes on leaving', () => {
    const { header, toggle, $ } = load('script.js');
    toggle.click();
    $('send').focus();
    assert.equal(header.classList.contains('search-open'), true);
    $('outside').focus();
    assert.equal(header.classList.contains('search-open'), false);

    toggle.click();
    $('outside').click();
    assert.equal(header.classList.contains('search-open'), false);
});

test('the keyboard reaches the last link of the menu and goes round', () => {
    const { document, menu, $, press } = load('navigation.js');
    menu.click();
    assert.equal(menu.getAttribute('aria-expanded'), 'true');
    assert.equal($('login').tabIndex, 0);

    $('login').focus();
    press('Tab');
    assert.equal(document.activeElement, menu);
    press('Tab', { shiftKey: true });
    assert.equal(document.activeElement, $('login'));

    press('Escape');
    assert.equal(menu.getAttribute('aria-expanded'), 'false');
    assert.equal($('menu-drawer').hasAttribute('inert'), true);
});
