const freedomScripts = () => {

    const body = document.body;
    const mainHeader = document.querySelector('.main-header');
    const mainHeaderTopBar = document.querySelector('.main-header__top-bar');
    const mainHeaderMainBar = document.querySelector('.main-header__main-bar');
    const menuDrawer = document.getElementById('menu-drawer');
    const userBar = document.getElementById('user-bar');

    // Scrolling Events

    let lastKnownScrollPosition = 0;
    let ticking = false;
    let scrollDirection = 'up';

    function onScroll(scrollPos) {
        if (scrollPos > 60 && scrollDirection === 'down') {
            mainHeader.classList.add('header-scrolled');
        } else if (scrollPos === 0) {
            mainHeader.classList.remove('header-scrolled');
        }
        placeMenuDrawer();
    }

    // Right below the header, whose height changes on scroll and between screens.
    function placeMenuDrawer() {
        if (menuDrawer) {
            menuDrawer.style.top = mainHeader.offsetHeight + 'px';
            menuDrawer.style.height = 'calc(100% - ' + mainHeader.offsetHeight + 'px)';
        }
    }

    document.addEventListener('scroll', (event) => {
        scrollDirection = Math.max(lastKnownScrollPosition, window.scrollY) == lastKnownScrollPosition ? 'up': 'down';
        lastKnownScrollPosition = window.scrollY;

        if (!ticking) {
            window.requestAnimationFrame(() => {
                onScroll(lastKnownScrollPosition);
                ticking = false;
            });

            ticking = true;
        }
    });

    // Resize Events

    let userBarHeight = 0;
    let timeout = false;
    const delay = 250;

    onResize();

    function onResize() {
        getUserBarHeight();
        refreshBodyPaddingTop();
        onScroll(lastKnownScrollPosition);
    }

    window.addEventListener('resize', function() {
        clearTimeout(timeout);
        timeout = setTimeout(onResize, delay);
    });

    function refreshBodyPaddingTop() {
        body.style.paddingTop = mainHeader.offsetHeight + 'px';
        document.documentElement.style.scrollPaddingTop = (mainHeaderMainBar.offsetHeight + 20) + 'px';
    }

    if (window.ResizeObserver) {
        new ResizeObserver(() => {
            refreshBodyPaddingTop();
            placeMenuDrawer();
        }).observe(mainHeader);
    }

    function getUserBarHeight() {
        if (userBar) {
            userBarHeight = userBar.offsetHeight;
        }
    }

    // Annotations tooltip position

    const annotationBtns = document.querySelectorAll('.annotation-btn');

    annotationBtns.forEach((annotationBtn) => {
        const annotationTooltip = annotationBtn.querySelector('.annotation-tooltip');
        const annotationTooltipWrapper = annotationTooltip.querySelector('.annotation-tooltip__wrapper');

        const eventList = ['click', 'mouseover'];
        eventList.forEach((event) => {
            annotationBtn.addEventListener(event, setAnnotationTooltipPos);
        });

        function setAnnotationTooltipPos() {
            const annotationBtnOffset = annotationBtn.getBoundingClientRect();
            const { top, left } = annotationBtnOffset;
            const distanceToRightEdge = window.innerWidth - (left + annotationBtn.offsetWidth);
            
            if (distanceToRightEdge < (annotationTooltipWrapper.offsetWidth + 15)) {
                annotationTooltip.style.left = (distanceToRightEdge - annotationTooltipWrapper.offsetWidth - 15) + 'px';
            } else {
                annotationTooltip.style.left = '0px';
            }

            if ((top - mainHeader.offsetHeight - mainHeader.offsetTop) < (annotationTooltipWrapper.offsetHeight + 15)) {
                annotationTooltip.style.bottom = (- annotationTooltipWrapper.offsetHeight - 20) + 'px';
                annotationTooltipWrapper.classList.add('below-button');
            } else {
                annotationTooltip.style.bottom = '10px';
                annotationTooltipWrapper.classList.remove('below-button');

                if (annotationTooltip.style.left == '0px') {
                    annotationTooltip.style.bottom = '5px';
                }
            }
        }
    });

    // Log out without leaving the page. Without JavaScript the link logs out too.
    const logoutButton = document.getElementById('logout-button');
    if (logoutButton) {
        logoutButton.addEventListener('click', (event) => {
            event.preventDefault();
            const logoutUrl = logoutButton.href;
            fetch(logoutUrl, { credentials: 'same-origin' })
                // Reload even on failure: the page then shows the real session state.
                .then(() => window.location.reload())
                .catch(() => { window.location.href = logoutUrl; });
        });
    }

    // Delete confirmation dialog (view/common/delete-confirm-modal.phtml)
    const deleteModal = document.getElementById('delete-confirm-modal');
    if (deleteModal) {
        const deleteConfirm = document.getElementById('delete-confirm');
        const deleteCancel = document.getElementById('delete-cancel');
        const deleteError = document.getElementById('delete-error');
        const { csrfToken, adminBasePath, redirectUrl } = deleteModal.dataset;
        let currentItemId = null;
        let pending = false;

        // A deletion cannot be aborted once sent, so the dialog stays until it ends.
        const setPending = (value) => {
            pending = value;
            deleteConfirm.disabled = value;
            deleteCancel.disabled = value;
        };

        document.querySelectorAll('[data-delete-item]').forEach((button) => {
            button.addEventListener('click', (event) => {
                event.preventDefault();
                if (pending) {
                    return;
                }
                currentItemId = button.dataset.deleteItem;
                document.getElementById('delete-item-title').textContent = button.dataset.itemTitle;
                deleteError.hidden = true;
                // Firefox keeps the disabled state of buttons across a reload.
                setPending(false);
                deleteModal.showModal();
            });
        });

        const closeModal = () => {
            if (!pending) {
                deleteModal.close();
            }
        };
        deleteCancel.addEventListener('click', closeModal);
        deleteModal.querySelector('.delete-confirm-modal__overlay').addEventListener('click', closeModal);
        deleteModal.addEventListener('cancel', (event) => {
            if (pending) {
                event.preventDefault();
            }
        });

        deleteConfirm.addEventListener('click', async () => {
            const itemUrl = adminBasePath + '/item/' + encodeURIComponent(currentItemId);
            setPending(true);
            try {
                await fetch(itemUrl + '/delete', {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: new URLSearchParams({ confirmform_csrf: csrfToken })
                });
                // Omeka answers a rejected token with the same redirect as a deletion,
                // so ask for the item: only a missing one was deleted.
                const check = await fetch(itemUrl, { credentials: 'same-origin', cache: 'no-store' });
                if (check.status !== 404) {
                    throw new Error('Item not deleted');
                }
                if (redirectUrl) {
                    window.location.assign(redirectUrl);
                } else {
                    window.location.reload();
                }
            } catch (error) {
                setPending(false);
                deleteError.hidden = false;
                // Browsers may let a second Escape close the dialog anyway.
                if (!deleteModal.open) {
                    deleteModal.showModal();
                }
            }
        });
    }

    // The AdvancedResourceTemplate metadata block prints the term only as
    // "(dcterms:relation)" text. Expose it as data-term, like
    // common/resource-values does, so styles can target a property, and keep
    // the dcterms-relation class the item page styles use.
    const properties = document.querySelectorAll('.property');

    properties.forEach((property) => {
        const fieldTerm = property.querySelector('dt .field-term');
        if (!fieldTerm) {
            return;
        }
        const term = fieldTerm.textContent.trim().replace(/^\(|\)$/g, '');
        if (!property.hasAttribute('data-term')) {
            property.setAttribute('data-term', term);
        }
        if (term === 'dcterms:relation') {
            property.classList.add('dcterms-relation');
        }
    });

    // The item hero already shows the display title. Hide the metadata title
    // only when it repeats exactly that: a single value equal to the h1.
    // Further titles, or a template that takes its title from another
    // property, stay visible. Without JavaScript the title simply repeats.
    // Same for the REA seal: the hero pill already says it, so hide the
    // schema:additionalType row when its single value is the seal.
    const normalizeText = (text) => text.replace(/\s+/g, ' ').trim();
    const hideHeroDuplicate = (heroElement, term) => {
        if (!heroElement) {
            return;
        }
        const shown = normalizeText(heroElement.textContent);
        document.querySelectorAll('.block-metadata .property[data-term="' + term + '"]').forEach((property) => {
            // .value is a dd or li; .value-content leaves out the locale tag.
            const values = property.querySelectorAll('.value');
            const content = values.length === 1 ? (values[0].querySelector('.value-content') || values[0]) : null;
            if (content && normalizeText(content.textContent) === shown) {
                property.classList.add('is-hero-duplicate');
            }
        });
    };
    hideHeroDuplicate(document.querySelector('.item-hero .rea-seal'), 'schema:additionalType');
    hideHeroDuplicate(document.querySelector('.item-hero__title'), 'dcterms:title');

    // Small screens: the search row folds behind a button, so the header takes one line.
    const searchToggle = document.querySelector('.main-header__search-toggle');
    const searchArea = document.getElementById('header-search-mobile');
    if (searchToggle && searchArea) {
        const setSearchOpen = (open) => {
            mainHeader.classList.toggle('search-open', open);
            searchToggle.setAttribute('aria-expanded', String(open));
        };
        const isInside = (node) => searchArea.contains(node) || searchToggle.contains(node);

        mainHeader.classList.add('has-search-toggle');
        searchToggle.hidden = false;
        searchToggle.addEventListener('click', () => {
            const open = !mainHeader.classList.contains('search-open');
            setSearchOpen(open);
            if (open) {
                searchArea.querySelector('input').focus();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && mainHeader.classList.contains('search-open')) {
                setSearchOpen(false);
                searchToggle.focus();
            }
        });
        // It covers the page: close it when the visitor goes on with something else.
        ['focusin', 'click'].forEach((name) => document.addEventListener(name, (event) => {
            if (!isInside(event.target)) {
                setSearchOpen(false);
            }
        }));
    }

    // Prevent empty search form submission
    document.querySelectorAll('.main-header__search-form form').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            const input = form.querySelector('input[type="search"], input[name="fulltextsearch"]');
            if (input && !input.value.trim()) {
                e.preventDefault();
                input.focus();
            }
        });
    });

    // Collapsible facet groups
    document.querySelectorAll('.search-facets li.facet').forEach(function(facet) {
        const heading = facet.querySelector('h4');
        if (!heading) return;

        const key = 'ate-facet-' + heading.textContent.trim();
        if (sessionStorage.getItem(key) === '1') {
            facet.classList.add('facet-collapsed');
        }

        heading.addEventListener('click', function() {
            facet.classList.toggle('facet-collapsed');
            sessionStorage.setItem(key, facet.classList.contains('facet-collapsed') ? '1' : '0');
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', freedomScripts);
} else {
    freedomScripts();
}
