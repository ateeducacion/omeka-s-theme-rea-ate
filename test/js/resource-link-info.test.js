/**
 * Button that shows the description of a linked resource (asset/js/resource-link-info.js),
 * driven through the real script in jsdom.
 *
 * Run from the theme root: npm test
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { JSDOM } = require('jsdom');

const script = fs.readFileSync(path.join(__dirname, '../../asset/js/resource-link-info.js'), 'utf8');

test('its texts come from the page, in the language of the site', async () => {
    const dom = new JSDOM(`<!DOCTYPE html><body data-resource-info-label="Ver más" data-resource-info-error="Falló">
<a class="resource-link" href="/s/demo/item/7"><span class="o-icon-items"></span>Biología</a></body>`, {
        url: 'http://localhost/', runScripts: 'outside-only',
    });
    const { window } = dom;
    window.fetch = () => Promise.reject(new Error('offline'));
    window.eval(script);
    window.document.dispatchEvent(new window.Event('DOMContentLoaded'));

    const button = window.document.querySelector('.resource-link-info__btn');
    assert.equal(button.getAttribute('aria-label'), 'Ver más');

    button.click();
    await new Promise((resolve) => setTimeout(resolve, 10));
    assert.equal(window.document.querySelector('.resource-link-info__error').textContent, 'Falló');
});
