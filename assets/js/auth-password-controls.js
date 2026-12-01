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

    function ensureFeedbackElement(confirmInput, customSelector) {
        if (customSelector) {
            var explicitEl = document.querySelector(customSelector);
            if (explicitEl) {
                return explicitEl;
            }
        }

        var parent =
            confirmInput.closest('.form-label-group, .form-group, .col-md-6, .col-12') || confirmInput.parentElement;
        if (!parent) {
            return null;
        }

        var existing = parent.querySelector('[data-password-match-feedback]');
        if (existing) {
            return existing;
        }

        var el = document.createElement('small');
        el.setAttribute('data-password-match-feedback', '1');
        el.className = 'd-block mt-25 small';
        el.setAttribute('aria-live', 'polite');
        parent.appendChild(el);
        return el;
    }

    function evaluateMatch(passwordInput, confirmInput, feedbackEl, showWhenEmpty) {
        var pw = passwordInput.value;
        var cpw = confirmInput.value;

        confirmInput.classList.remove('is-valid', 'is-invalid');
        confirmInput.setCustomValidity('');

        if (cpw === '' && !showWhenEmpty) {
            feedbackEl.textContent = '';
            feedbackEl.className = 'd-block small';
            return true;
        }

        if (cpw === '' && pw !== '') {
            feedbackEl.textContent = 'Please confirm your password.';
            feedbackEl.className = 'd-block small text-danger';
            confirmInput.setCustomValidity('Passwords do not match.');
            return false;
        }

        if (pw !== '' && pw === cpw) {
            feedbackEl.textContent = 'Password match';
            feedbackEl.className = 'd-block small text-success font-weight-semibold';
            confirmInput.setCustomValidity('');
            return true;
        }

        feedbackEl.textContent = 'Password do not match';
        feedbackEl.className = 'd-block small text-danger font-weight-semibold';
        confirmInput.setCustomValidity('Password do not match.');
        return false;
    }

    function bindPasswordConfirmation(confirmInput) {
        if (!confirmInput || confirmInput.dataset.passwordConfirmBound === '1') {
            return;
        }

        var passwordSelector = confirmInput.getAttribute('data-password-match');
        var passwordInput = passwordSelector ? document.querySelector(passwordSelector) : null;
        if (!passwordInput) {
            return;
        }

        confirmInput.dataset.passwordConfirmBound = '1';

        var feedbackSelector = confirmInput.getAttribute('data-password-feedback');
        var feedbackEl = ensureFeedbackElement(confirmInput, feedbackSelector);
        var form = confirmInput.closest('form');

        function updateStatus(forceShow) {
            if (!feedbackEl) {
                return true;
            }
            return evaluateMatch(passwordInput, confirmInput, feedbackEl, Boolean(forceShow));
        }

        confirmInput.addEventListener('input', function () {
            updateStatus(false);
        });
        passwordInput.addEventListener('input', function () {
            if (confirmInput.value !== '') {
                updateStatus(false);
            }
        });
        confirmInput.addEventListener('blur', function () {
            if (confirmInput.value !== '') {
                updateStatus(true);
            }
        });

        if (form && form.dataset.passwordMatchSubmitBound !== '1') {
            form.dataset.passwordMatchSubmitBound = '1';
            form.addEventListener('submit', function (event) {
                var matched = evaluateMatch(passwordInput, confirmInput, feedbackEl, true);
                if (!matched) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    confirmInput.focus();
                }
            });
        }
    }

    function initPasswordConfirmations(root) {
        var scope = root && typeof root.querySelectorAll === 'function' ? root : document;
        var confirmInputs = scope.querySelectorAll('[data-password-match]');
        confirmInputs.forEach(bindPasswordConfirmation);
    }

    function initAll(root) {
        initPasswordToggles(root);
        initPasswordConfirmations(root);
    }

    window.AuthPasswordControls = {
        init: initAll,
        initToggles: initPasswordToggles,
        bindToggle: bindToggle,
        initConfirmations: initPasswordConfirmations,
        bindConfirmation: bindPasswordConfirmation,
    };

    // Keep backward compatibility if anything still calls window.PasswordToggle
    window.PasswordToggle = {
        init: initPasswordToggles,
        bind: bindToggle,
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initAll(document);
        });
    } else {
        initAll(document);
    }
})(window, document);
