/* Turbo re-evaluates body scripts on every visit: element listeners rebind each time, window/document ones bind once. */
(function () {
    'use strict';

    var root = document.documentElement;
    var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), [tabindex]:not([tabindex="-1"])';

    function trapTab(container, e) {
        var items = Array.prototype.filter.call(container.querySelectorAll(FOCUSABLE), function (el) {
            return el.offsetParent !== null;
        });
        if (!items.length) { return; }
        var first = items[0];
        var last = items[items.length - 1];
        var active = document.activeElement;
        if (e.shiftKey && (active === first || active === container)) {
            e.preventDefault();
            last.focus();
        } else if (!e.shiftKey && active === last) {
            e.preventDefault();
            first.focus();
        }
    }

    // Shared by the nav and the Mall filter drawer; the caller owns the open/closed markup via setState.
    function createDrawer(o) {
        var open = false;
        var onKeydown = function (e) {
            if (e.key === 'Escape') {
                if (o.onEscape ? o.onEscape(e) : true) { close(true); }
            } else if (e.key === 'Tab') {
                trapTab(o.panel, e);
            }
        };
        function show() {
            if (open || (o.canOpen && !o.canOpen())) { return; }
            open = true;
            o.setState(true);
            o.toggle.setAttribute('aria-expanded', 'true');
            o.lock.style.overflow = 'hidden';
            document.addEventListener('keydown', onKeydown);
            o.focusOnOpen().focus();
        }
        function close(restoreFocus) {
            if (!open) { return; }
            open = false;
            o.setState(false);
            o.toggle.setAttribute('aria-expanded', 'false');
            o.lock.style.overflow = '';
            document.removeEventListener('keydown', onKeydown);
            if (restoreFocus) { o.toggle.focus({ preventScroll: true }); }
        }
        return { show: show, close: close, isOpen: function () { return open; } };
    }

    function tabTarget(e, tabs, current, vertical) {
        var last = tabs.length - 1;
        var i = tabs.indexOf(current);
        switch (e.key) {
            case 'ArrowRight': return tabs[i === last ? 0 : i + 1];
            case 'ArrowLeft': return tabs[i === 0 ? last : i - 1];
            case 'ArrowDown': return vertical ? tabs[i === last ? 0 : i + 1] : null;
            case 'ArrowUp': return vertical ? tabs[i === 0 ? last : i - 1] : null;
            case 'Home': return tabs[0];
            case 'End': return tabs[last];
            default: return null;
        }
    }

    window.Dusk = { createDrawer: createDrawer, tabTarget: tabTarget };

    function initModeToggle() {
        document.querySelectorAll('[data-dusk-mode-toggle]').forEach(function (btn) {
            var sync = function () {
                btn.setAttribute('aria-pressed', root.getAttribute('data-mode') === 'dark' ? 'true' : 'false');
            };
            sync();
            btn.addEventListener('click', function () {
                var next = root.getAttribute('data-mode') === 'dark' ? 'light' : 'dark';
                root.setAttribute('data-mode', next);
                try { localStorage.setItem('dusk-mode', next); } catch (e) {}
                document.querySelectorAll('[data-dusk-mode-toggle]').forEach(function (b) {
                    b.setAttribute('aria-pressed', next === 'dark' ? 'true' : 'false');
                });
            });
        });
    }

    function syncHeader() {
        var header = document.querySelector('[data-dusk-header]');
        if (header) { header.toggleAttribute('data-scrolled', window.scrollY > 8); }
    }

    function initNav() {
        var toggle = document.querySelector('[data-dusk-nav-toggle]');
        var menu = document.getElementById('dusk-nav-menu');
        var backdrop = document.querySelector('[data-dusk-nav-backdrop]');
        if (!toggle || !menu) { return; }
        var closeBtn = menu.querySelector('[data-dusk-nav-close]');
        var desktop = window.matchMedia('(min-width: 64rem)');
        var syncInert = function () { menu.toggleAttribute('inert', !desktop.matches && !drawer.isOpen()); };
        var hideTimer;

        var drawer = createDrawer({
            panel: menu,
            toggle: toggle,
            lock: document.body,
            // A nested mega panel closes before the drawer.
            onEscape: function (e) { return !e.defaultPrevented && !openMega(); },
            focusOnOpen: function () { return closeBtn || menu.querySelector(FOCUSABLE); },
            setState: function (open) {
                window.clearTimeout(hideTimer);
                if (open) {
                    if (backdrop) { backdrop.hidden = false; }
                    void menu.offsetWidth; // reflow so the transition starts from the closed state
                }
                menu.toggleAttribute('data-open', open);
                if (backdrop) { backdrop.toggleAttribute('data-open', open); }
                syncInert();
                if (!open && backdrop) {
                    hideTimer = window.setTimeout(function () { backdrop.hidden = true; }, 300);
                }
            }
        });
        var close = function () { drawer.close(true); };

        // The toggle is hidden from lg up, so a resize must unlock without focusing it.
        var onBreakpoint = function () {
            if (desktop.matches) { drawer.close(false); }
            syncInert();
        };
        desktop.addEventListener('change', onBreakpoint);
        document.addEventListener('page:before-render', function () {
            drawer.close(false);
            desktop.removeEventListener('change', onBreakpoint);
        }, { once: true });
        syncInert();

        toggle.addEventListener('click', function () { drawer.isOpen() ? close() : drawer.show(); });
        if (closeBtn) { closeBtn.addEventListener('click', close); }
        if (backdrop) { backdrop.addEventListener('click', close); }
        menu.querySelectorAll('a').forEach(function (a) { a.addEventListener('click', close); });
    }

    function setMega(btn, open) {
        var panel = document.getElementById(btn.getAttribute('aria-controls'));
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (panel) { panel.toggleAttribute('data-open', open); }
    }

    function openMega() {
        return document.querySelector('[data-dusk-mega-toggle][aria-expanded="true"]');
    }

    function initMega() {
        document.querySelectorAll('[data-dusk-mega-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                var wasOpen = btn.getAttribute('aria-expanded') === 'true';
                var current = openMega();
                if (current && current !== btn) { setMega(current, false); }
                setMega(btn, !wasOpen);
            });
        });
    }

    function bindOnce() {
        // === true: an element with id="__duskBound" would be truthy as window.__duskBound
        if (window.__duskBound === true) { return; }
        window.__duskBound = true;

        window.addEventListener('scroll', syncHeader, { passive: true });

        // Editing mode swaps block markup in place; it never fires for visitors.
        document.addEventListener('rc:content-replaced', function (e) {
            ((e.detail && e.detail.roots) || []).forEach(function (root) { initReveal(root); initHeroVideo(root); });
        });

        var outside = function (e) {
            var current = openMega();
            if (current && !(e.target.closest && e.target.closest('[data-dusk-mega]'))) { setMega(current, false); }
        };
        document.addEventListener('click', outside);
        // Only the floating desktop panel closes on focus: in the drawer the panel is inline, and collapsing it on
        // mousedown shifts the link below it away before the click lands.
        var floating = window.matchMedia('(min-width: 64rem)');
        document.addEventListener('focusin', function (e) { if (floating.matches) { outside(e); } });
        // Hiding the fields shrinks the page and the browser clamps the scroll, which can leave the result above the viewport.
        // Observes <html>, not <body>: Turbo replaces the body element.
        new MutationObserver(function (records) {
            records.forEach(function (r) {
                var form = r.target;
                if (!form.classList || !form.classList.contains('rc-form-sent')) { return; }
                var note = form.querySelector('.rc-form-success');
                if (!note) { return; }
                var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                note.scrollIntoView({ block: 'start', behavior: reduce ? 'auto' : 'smooth' });
            });
        }).observe(root, { subtree: true, attributes: true, attributeFilter: ['class'] });
        document.addEventListener('keydown', function (e) {
            var current = openMega();
            if (e.key === 'Escape' && current) {
                e.preventDefault();
                setMega(current, false);
                current.focus();
            }
        });
    }

    function initReveal(scope) {
        var els = (scope || document).querySelectorAll('.dusk-reveal:not(.is-in)');
        var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduce || !('IntersectionObserver' in window)) {
            els.forEach(function (el) { el.classList.add('is-in'); });
            return;
        }
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-in');
                    io.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
        els.forEach(function (el) { io.observe(el); });
    }

    function initHeroVideo(scope) {
        (scope || document).querySelectorAll('[data-dusk-hero-video]:not([data-dusk-bound])').forEach(function (video) {
            video.setAttribute('data-dusk-bound', '');
            var toggle = video.parentElement.querySelector('[data-dusk-hero-video-toggle]');
            if (!toggle) { return; }
            var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var onPlay = function () {
                if (!video.dataset.userPlay && reduce) { video.pause(); } else { toggle.dataset.playing = ''; }
            };
            video.addEventListener('play', onPlay);
            video.addEventListener('pause', function () { delete toggle.dataset.playing; });
            toggle.addEventListener('click', function () {
                video.dataset.userPlay = '1';
                if (video.paused) { video.play(); } else { video.pause(); }
            });
            if (!video.paused) { onPlay(); }
        });
    }

    function initSkipLink() {
        // Turbo treats #main as a visit and leaves focus on the link.
        var link = document.querySelector('.dusk-skip-link');
        var main = document.getElementById('main');
        if (!link || !main) { return; }
        link.addEventListener('click', function (e) {
            e.preventDefault();
            main.focus({ preventScroll: true });
            main.scrollIntoView();
        });
    }

    bindOnce();
    initModeToggle();
    syncHeader();
    initNav();
    initMega();
    initReveal();
    initHeroVideo();
    initSkipLink();
})();
