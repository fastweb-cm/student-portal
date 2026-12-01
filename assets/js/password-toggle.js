(function (window, document) {
    'use strict';

    function resolveInput(toggleEl) {
        var targetSelector = toggleEl.getAttribute('data-target');
        if (targetSelector) {
            return document.querySelector(targetSelector);
        }

        var container = toggleEl.closest('.form-label-group, .form-group, .input-group') || toggleEl.parentElement;
        return container ? container.querySelector('input[type="password"], input[type="text"]') : null;
    }

    function setState(toggleEl, inputEl, visible) {
        inputEl.type = visible ? 'text' : 'password';
        toggleEl.setAttribute('aria-pressed', visible ? 'true' : 'false');
        toggleEl.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');

        var icon = toggleEl.querySelector('i');
        if (icon) {
            icon.classList.toggle('icon-eye', !visible);
            icon.classList.toggle('icon-eye-off', visible);
        }
    }

    function bindToggle(toggleEl) {
        if (!toggleEl || toggleEl.dataset.passwordToggleBound === '1') {
            return;
        }
        toggleEl.dataset.passwordToggleBound = '1';

        var inputEl = resolveInput(toggleEl);
        if (!inputEl) {
            return;
        }

        var isInitiallyVisible = inputEl.type === 'text';
        setState(toggleEl, inputEl, isInitiallyVisible);

        function handleToggle() {
            var nextVisible = inputEl.type === 'password';
            setState(toggleEl, inputEl, nextVisible);
        }

        toggleEl.addEventListener('click', handleToggle);
        toggleEl.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                handleToggle();
            }
        });
    }

    function initPasswordToggles(root) {
        var scope = root && typeof root.querySelectorAll === 'function' ? root : document;
        var toggles = scope.querySelectorAll('[data-toggle="password"]');
        toggles.forEach(bindToggle);
    }

    window.PasswordToggle = {
        init: initPasswordToggles,
        bind: bindToggle,
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initPasswordToggles(document);
        });
    } else {
        initPasswordToggles(document);
    }
})(window, document);
