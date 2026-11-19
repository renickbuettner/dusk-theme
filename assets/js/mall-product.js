(function () {
    'use strict';

    var desktop = window.matchMedia('(min-width: 768px)');
    var lastSelected = null;

    function tabsOf(root) {
        return Array.prototype.slice.call(root.querySelectorAll('[role="tab"]'));
    }

    function select(root, tab, focus) {
        var tabsMode = desktop.matches;
        tabsOf(root).forEach(function (t) {
            var active = t === tab;
            var panel = document.getElementById(t.getAttribute('aria-controls'));
            t.setAttribute('aria-selected', active ? 'true' : 'false');
            t.tabIndex = active ? 0 : -1;
            if (!panel) return;
            panel.hidden = tabsMode && !active;
            if (tabsMode) panel.tabIndex = 0; else panel.removeAttribute('tabindex');
        });
        lastSelected = tab.id;
        if (focus) tab.focus();
    }

    function apply(root) {
        var tabs = tabsOf(root);
        if (!tabs.length) return;
        root.setAttribute('data-mall-tabs-ready', desktop.matches ? 'tabs' : 'stack');
        var current = tabs.filter(function (t) { return t.id === lastSelected; })[0]
            || tabs.filter(function (t) { return t.getAttribute('aria-selected') === 'true'; })[0]
            || tabs[0];
        select(root, current, false);
    }

    function applyAll() {
        document.querySelectorAll('[data-mall-tabs]').forEach(apply);
    }

    document.addEventListener('click', function (e) {
        var tab = e.target.closest('[data-mall-tabs] [role="tab"]');
        if (tab) select(tab.closest('[data-mall-tabs]'), tab, false);
    });

    document.addEventListener('keydown', function (e) {
        var tab = e.target.closest('[data-mall-tabs] [role="tab"]');
        if (!tab) return;
        var root = tab.closest('[data-mall-tabs]');
        var next = window.Dusk.tabTarget(e, tabsOf(root), tab, false);
        if (!next) return;
        e.preventDefault();
        select(root, next, true);
    });

    // Mall replaces the innerHTML of .mall-product__info on variant change
    document.querySelectorAll('.mall-product__info').forEach(function (info) {
        new MutationObserver(applyAll).observe(info, { childList: true });
    });

    desktop.addEventListener('change', applyAll);
    applyAll();
})();

(function () {
    'use strict';

    var forwarding = false;

    // Capture phase keeps GLightbox's thumbnail handler from firing on a swap
    document.addEventListener('click', function (e) {
        var thumb = e.target.closest('[data-mall-gallery-thumb]');
        if (!thumb || forwarding) return;
        var gallery = thumb.closest('[data-mall-gallery]');
        var main = gallery && gallery.querySelector('[data-mall-gallery-main]');
        var img = main && main.querySelector('img');
        if (!img) return;
        e.preventDefault();
        e.stopPropagation();
        img.src = thumb.getAttribute('data-large') || thumb.href;
        img.alt = thumb.getAttribute('aria-label') || '';
        main.href = thumb.href;
        main.setAttribute('aria-label', img.alt);
        gallery.querySelectorAll('[data-mall-gallery-thumb]').forEach(function (t) {
            var active = t === thumb;
            t.classList.toggle('is-active', active);
            if (active) t.setAttribute('aria-current', 'true'); else t.removeAttribute('aria-current');
        });
    }, true);

    document.addEventListener('click', function (e) {
        var main = e.target.closest('[data-mall-gallery-main]');
        if (!main) return;
        var active = main.closest('[data-mall-gallery]').querySelector('[data-mall-gallery-thumb].is-active');
        if (!active) return;
        e.preventDefault();
        forwarding = true;
        active.click();
        forwarding = false;
    });
})();
