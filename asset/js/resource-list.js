/**
 * The visitor's list of resources. It is kept in the browser: the server stores nothing
 * and knows no lists. Sharing one is sharing its address, /item?id=1,2&lista=Name, which
 * view/omeka/site/item/browse.phtml shows as a list.
 *
 * Markup: common/save-to-list, common/my-list-link and common/resource-list-tools.
 */
(() => {
    const MAX = 100;
    const link = document.getElementById('my-list-link');
    if (!link) {
        return;
    }
    const key = link.dataset.storageKey;
    const status = document.getElementById('my-list-status');
    const tools = document.getElementById('resource-list-tools');
    const nameField = document.getElementById('resource-list-name');
    const copy = document.getElementById('resource-list-copy');

    const validIds = (ids) => [...new Set((Array.isArray(ids) ? ids : []).map(Number))]
        .filter((id) => Number.isInteger(id) && id > 0).slice(0, MAX);

    function read() {
        let stored = null;
        try {
            stored = JSON.parse(window.localStorage.getItem(key));
        } catch (e) {
            // Not something this script wrote: start again.
        }
        return { ids: validIds(stored && stored.ids), name: String((stored && stored.name) || '') };
    }

    function write(list) {
        try {
            window.localStorage.setItem(key, JSON.stringify(list));
        } catch (e) {
            // Storage full or forbidden: paint() shows what is really kept.
        }
        paint();
    }

    function address(list) {
        const url = new URL(link.getAttribute('href').split('?')[0], window.location.href);
        url.search = `id=${list.ids.join(',')}&lista=${encodeURIComponent(list.name)}&per_page=${MAX}`;
        return url.href;
    }

    function paint() {
        const list = read();
        document.querySelectorAll('[data-list-item]').forEach((button) => {
            const saved = list.ids.includes(Number(button.dataset.listItem));
            const label = button.querySelector('.save-to-list__label');
            if (!label.dataset.unsaved) {
                label.dataset.unsaved = label.textContent;
            }
            const text = saved ? label.dataset.saved : label.dataset.unsaved;
            // Only what changes: the observer below would call this again.
            if (label.textContent !== text) {
                label.textContent = text;
                button.querySelector('.material-symbols-outlined').textContent = saved ? 'bookmark_added' : 'bookmark_add';
            }
            button.classList.toggle('is-saved', saved);
            button.hidden = false;
        });
        link.hidden = !list.ids.length;
        link.href = address(list);
        const count = link.querySelector('.my-list-link__count');
        if (count.textContent !== `(${list.ids.length})`) {
            count.textContent = `(${list.ids.length})`;
        }
        if (copy) {
            copy.dataset.copyText = address(list);
            copy.disabled = !list.ids.length;
        }
    }

    try {
        window.localStorage.getItem(key);
    } catch (e) {
        // The browser keeps nothing for this site: no buttons that would forget.
        return;
    }

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-list-item]');
        if (!button) {
            return;
        }
        const list = read();
        const id = Number(button.dataset.listItem);
        if (list.ids.includes(id)) {
            list.ids = list.ids.filter((other) => other !== id);
        } else if (list.ids.length >= MAX) {
            window.alert(link.dataset.fullMessage);
            return;
        } else {
            list.ids.push(id);
        }
        write(list);
        status.textContent = link.textContent.replace(/\s+/g, ' ').trim();
    });

    if (tools) {
        const shown = validIds(tools.dataset.ids.split(','));
        const own = read().ids;
        const isOwn = shown.length === own.length && shown.every((id) => own.includes(id));
        tools.querySelector(isOwn ? '.resource-list-tools__own' : '.resource-list-tools__shared').hidden = false;

        if (isOwn) {
            nameField.value = read().name;
            nameField.addEventListener('input', () => write({ ...read(), name: nameField.value.trim() }));
        }
        document.getElementById('resource-list-empty').addEventListener('click', () => {
            if (window.confirm(link.dataset.emptyMessage)) {
                write({ ids: [], name: '' });
                nameField.value = '';
            }
        });
        document.getElementById('resource-list-keep').addEventListener('click', () => {
            const list = read();
            const ids = [...new Set([...list.ids, ...shown])];
            if (ids.length > MAX) {
                window.alert(link.dataset.fullMessage);
                return;
            }
            write({ ...list, ids });
            status.textContent = link.textContent.replace(/\s+/g, ' ').trim();
        });
    }

    paint();
    // Another tab changed the list, or the facets brought other results.
    window.addEventListener('storage', (event) => event.key === key && paint());
    new MutationObserver((changes) => {
        const isNew = (node) => node.nodeType === 1
            && (node.matches('[data-list-item]') || node.querySelector('[data-list-item]'));
        if (changes.some((change) => [...change.addedNodes].some(isNew))) {
            paint();
        }
    }).observe(document.body, { childList: true, subtree: true });
})();
