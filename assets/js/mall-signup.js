(function () {
    'use strict';

    var TABBED = window.matchMedia('(max-width: 767.98px)');

    function initSignupTabs(root) {
        var tabs = Array.prototype.slice.call(root.querySelectorAll('.mall-signup__tab'));
        if (tabs.length < 2) return;

        var panels = tabs.map(function (tab) {
            return document.getElementById(tab.getAttribute('aria-controls'));
        });
        if (panels.some(function (panel) { return !panel; })) return;

        var fromHash = function () { return /^#(signup|register)$/.test(location.hash) ? 1 : 0; };
        var current = fromHash();

        function select(index, focus) {
            current = index;
            tabs.forEach(function (tab, i) {
                var active = i === index;
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
                tab.tabIndex = active ? 0 : -1;
                panels[i].hidden = !active;
            });
            root.setAttribute('data-tab', index === 0 ? 'signin' : 'signup');
            if (focus) tabs[index].focus();
        }

        function apply() {
            if (TABBED.matches) {
                select(current, false);
                return;
            }
            root.removeAttribute('data-tab');
            panels.forEach(function (panel) { panel.hidden = false; });
        }

        tabs.forEach(function (tab, i) {
            tab.addEventListener('click', function () { select(i, false); });
            tab.addEventListener('keydown', function (event) {
                var next = window.Dusk.tabTarget(event, tabs, tab, true);
                if (!next) return;
                event.preventDefault();
                select(tabs.indexOf(next), true);
            });
        });

        TABBED.addEventListener('change', apply);
        window.addEventListener('hashchange', function () { current = fromHash(); apply(); });
        apply();
    }

    function init() {
        document.querySelectorAll('.mall-signup').forEach(initSignupTabs);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
