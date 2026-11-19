/* Shop pages only (no Turbo); needs window.Dusk from dusk.js. */
(function () {
    'use strict';

    // Mall's filter chips are click-driven <div>s; make them keyboard-operable
    document.addEventListener('keydown', function (e) {
        if ((e.key === 'Enter' || e.key === ' ') && e.target.classList.contains('js-mall-filter')) {
            e.preventDefault();
            e.target.click();
        }
    });
    // Bubble phase on document: Mall flips the hidden checkbox in a delegated body handler, which runs first
    document.addEventListener('click', function (e) {
        var chip = e.target.closest('.js-mall-filter');
        if (!chip) return;
        var box = chip.querySelector('input[type="checkbox"]');
        if (box) chip.setAttribute('aria-checked', box.checked ? 'true' : 'false');
    });

    // noUiSlider handles carry aria-value* but no name; sliders are re-created on every filter update.
    function labelSliderHandles() {
        document.querySelectorAll('.mall-slider-handles').forEach(function (slider) {
            var scope = slider.closest('.mall-property') || slider.closest('.mall-property-group');
            var label = scope && scope.querySelector('.mall-property__label, .mall-property-group__name');
            var name = label ? label.textContent.replace(/\s+/g, ' ').trim() : '';
            slider.querySelectorAll('.noUi-handle').forEach(function (handle) {
                if (!handle.hasAttribute('aria-label')) {
                    handle.setAttribute('aria-label', name + (handle.classList.contains('noUi-handle-lower') ? ' (min)' : ' (max)'));
                }
            });
        });
    }
    var labelQueued = false;
    function queueLabel() {
        if (labelQueued) return;
        labelQueued = true;
        requestAnimationFrame(function () { labelQueued = false; labelSliderHandles(); });
    }
    var filterPanel = document.getElementById('mall-filter');
    labelSliderHandles();
    if (filterPanel) new MutationObserver(queueLabel).observe(filterPanel, { childList: true, subtree: true });
})();

(function () {
    'use strict';

    var panel = document.getElementById('mall-filter');
    var toggle = document.querySelector('[data-mall-filter-open]');
    var backdrop = document.querySelector('.mall-filter-backdrop');
    if (!panel || !toggle) return;

    var desktop = window.matchMedia('(min-width: 64rem)');

    var drawer = window.Dusk.createDrawer({
        panel: panel,
        toggle: toggle,
        lock: document.documentElement,
        canOpen: function () { return !desktop.matches; },
        focusOnOpen: function () { return panel; },
        setState: function (open) {
            if (open) {
                if (backdrop) backdrop.hidden = false;
                void panel.offsetWidth; // reflow so the transition starts from the closed state
                panel.setAttribute('aria-modal', 'true');
            } else {
                panel.removeAttribute('aria-modal');
            }
            panel.classList.toggle('is-open', open);
            if (backdrop) {
                backdrop.classList.toggle('is-open', open);
                if (!open) backdrop.hidden = true;
            }
        }
    });
    var close = function () { drawer.close(!desktop.matches); };

    toggle.addEventListener('click', drawer.show);
    document.querySelectorAll('[data-mall-filter-close]').forEach(function (el) { el.addEventListener('click', close); });
    // A resize to desktop must not leave the scroll lock behind
    desktop.addEventListener('change', function (e) { if (e.matches) close(); });

    var badge = toggle.querySelector('[data-mall-filter-count]');
    if (!badge) return;

    var activeFilters = function () {
        var form = panel.querySelector('form.mall-products-filter');
        if (!form) return 0;
        var count = form.querySelectorAll('.js-mall-filter input[type="checkbox"]:checked').length;
        form.querySelectorAll('select[name^="filter"]').forEach(function (select) {
            if (select.value) count++;
        });
        var ranges = {};
        form.querySelectorAll('input[data-min], input[data-max]').forEach(function (input) {
            if (input.value) ranges[input.dataset.min || input.dataset.max] = true;
        });
        return count + Object.keys(ranges).length;
    };

    var updateBadge = function () {
        var count = activeFilters();
        badge.textContent = count;
        badge.hidden = count === 0;
    };

    updateBadge();
    panel.addEventListener('change', updateBadge);
    // Mall flips the chip checkbox in a later click handler
    panel.addEventListener('click', function () { setTimeout(updateBadge, 0); });
    // Mall re-renders the form after every AJAX update
    new MutationObserver(updateBadge).observe(panel, { childList: true, subtree: true });
})();
