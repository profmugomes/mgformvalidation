// Copyright (c) 2024-2026 Murilo Gomes <profmugomes.com.br>. All Rights Reserved.

// Licensed under the PolyForm Perimeter License 1.0.1.
// See LICENSE.md for details.

(function () {
    'use strict';

    function init() {
        document.querySelectorAll('form[data-mgformvalidation]').forEach(function (form) {
            if (form.getAttribute('data-mgformvalidation-ready') === '1') {
                return;
            }
            form.setAttribute('data-mgformvalidation-ready', '1');

            const timers = {};
            let submitting = false;

            const defaultEvent = form.getAttribute('data-mgformvalidation-event') || 'input';

            const debounceRaw = parseInt(form.getAttribute('data-mgformvalidation-debounce'), 10);
            const debounce = (!isNaN(debounceRaw) && debounceRaw >= 0) ? debounceRaw : 250;

            const errorMessage = form.getAttribute('data-mgformvalidation-error-message')
                || 'Erro ao processar requisição.';

            const successMode = (window.MGFormValidation && window.MGFormValidation.jsonSuccessHTML)
                ? 'innerHTML'
                : 'innerText';

            function findErrorElement(fieldName) {
                const nodes = form.querySelectorAll('[data-error]');
                for (let i = 0; i < nodes.length; i++) {
                    if (nodes[i].getAttribute('data-error') === fieldName) {
                        return nodes[i];
                    }
                }
                return null;
            }

            function findField(fieldName) {
                const nodes = form.querySelectorAll('input[name], textarea[name], select[name]');
                for (let i = 0; i < nodes.length; i++) {
                    if (nodes[i].name === fieldName && nodes[i].type !== 'hidden') {
                        return nodes[i];
                    }
                }
                return null;
            }

            function ensureErrorAria(field, errorEl) {
                if (!field || !errorEl) {
                    return;
                }
                if (!errorEl.id) {
                    errorEl.id = 'mgfv-error-'
                        + (field.name || 'field')
                        + '-'
                        + Math.random().toString(36).slice(2, 10);
                }
                field.setAttribute('aria-describedby', errorEl.id);
            }

            function showFieldError(fieldName, message) {
                const errorEl = findErrorElement(fieldName);
                const field = findField(fieldName);

                if (errorEl) {
                    errorEl.innerText = message || '';
                }

                if (field) {
                    if (errorEl && message) {
                        ensureErrorAria(field, errorEl);
                    }
                    if (message) {
                        field.setAttribute('aria-invalid', 'true');
                    } else {
                        field.removeAttribute('aria-invalid');
                    }
                }

                return errorEl;
            }

            function clearErrors() {
                form.querySelectorAll('[data-error]').forEach(function (el) {
                    el.innerText = '';
                });
                form.querySelectorAll('[aria-invalid]').forEach(function (field) {
                    field.removeAttribute('aria-invalid');
                });
            }

            function focusFirstInvalid() {
                const firstInvalid = form.querySelector('[aria-invalid="true"]:not([type="hidden"])');
                if (firstInvalid && typeof firstInvalid.focus === 'function') {
                    firstInvalid.focus();
                }
            }

            function emit(name, detail) {
                form.dispatchEvent(new CustomEvent(name, {
                    bubbles: true,
                    detail: detail
                }));
            }

            async function validateField(field) {
                const errorEl = findErrorElement(field.name);
                if (!errorEl) {
                    return;
                }

                const data = new FormData();
                data.append('_mgformvalidation_field', field.name);
                data.append(field.name, field.value);

                const token = form.querySelector('input[name="__token"]');
                if (token) {
                    data.append('__token', token.value);
                }

                try {
                    const response = await fetch(form.action || window.location.href, {
                        method: form.method,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: new URLSearchParams(data)
                    });

                    const json = await response.json();

                    if (json.error !== undefined) {
                        showFieldError(field.name, json.error || '');

                        const globalEl = form.querySelector('[data-global-error]');
                        if (globalEl && !json.error) {
                            globalEl.innerText = '';
                        }
                    } else if (json.errors) {
                        let message = '';

                        if (typeof json.errors === 'string') {
                            message = json.errors;
                        } else if (typeof json.errors === 'object') {
                            const errors = json.errors;
                            const pick = function (key) {
                                return Object.prototype.hasOwnProperty.call(errors, key) ? errors[key] : '';
                            };
                            message = pick(field.name)
                                || pick('__token')
                                || pick('_rate')
                                || pick('_mgformvalidation_field')
                                || Object.values(errors)[0]
                                || '';
                        }

                        const globalEl = form.querySelector('[data-global-error]');
                        const successEl = form.querySelector('[data-success]');

                        if (globalEl) {
                            globalEl.innerText = message;
                            if (successEl) {
                                successEl.innerText = '';
                            }
                        } else if (successEl) {
                            successEl.innerText = message;
                        } else {
                            showFieldError(field.name, message);
                        }
                    }
                } catch (e) {
                    const globalEl = form.querySelector('[data-global-error]');
                    if (globalEl) {
                        globalEl.innerText = errorMessage;
                        const successEl = form.querySelector('[data-success]');
                        if (successEl) {
                            successEl.innerText = '';
                        }
                    } else {
                        showFieldError(field.name, '');
                    }
                }
            }

            form.querySelectorAll('input[name], textarea[name], select[name]').forEach(function (field) {
                const mode = field.getAttribute('data-mgformvalidation-live')
                    || field.getAttribute('mgformvalidation-live')
                    || defaultEvent;

                if (mode !== 'blur') {
                    field.addEventListener(mode, function () {
                        clearTimeout(timers[field.name]);

                        timers[field.name] = setTimeout(function () {
                            validateField(field);
                        }, debounce);
                    });
                }

                field.addEventListener('blur', function () {
                    clearTimeout(timers[field.name]);
                    validateField(field);
                });
            });

            form.addEventListener('submit', async function (e) {
                e.preventDefault();

                if (submitting) {
                    return;
                }
                submitting = true;

                form.setAttribute('aria-busy', 'true');
                form.classList.add('mgformvalidation-loading');

                const submitButtons = Array.prototype.slice.call(
                    form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]')
                );
                const previousDisabled = submitButtons.map(function (button) {
                    return button.disabled;
                });
                submitButtons.forEach(function (button) {
                    button.disabled = true;
                });

                Object.keys(timers).forEach(function (name) {
                    clearTimeout(timers[name]);
                });

                clearErrors();

                const success = form.querySelector('[data-success]');
                if (success) {
                    success.innerText = '';
                }

                const globalError = form.querySelector('[data-global-error]');
                if (globalError) {
                    globalError.innerText = '';
                }

                try {
                    const response = await fetch(form.action || window.location.href, {
                        method: form.method,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: new URLSearchParams(new FormData(form))
                    });

                    const newToken = response.headers.get('X-CSRF-Token');
                    if (newToken) {
                        const tokenInput = form.querySelector('input[name="__token"]');
                        if (tokenInput) {
                            tokenInput.value = newToken;
                            tokenInput.setAttribute('value', newToken);
                        }
                    }

                    const json = await response.json();

                    if (json.errors) {
                        Object.keys(json.errors).forEach(function (field) {
                            const errorEl = showFieldError(field, json.errors[field]);
                            if (!errorEl) {
                                const globalTarget = globalError || success;
                                if (globalTarget) {
                                    globalTarget.innerText = json.errors[field];
                                }
                            }
                        });
                        focusFirstInvalid();
                        emit('mgformvalidation:error', json);
                        return;
                    }

                    if (json.success && success) {
                        success[successMode] = json.success;
                        form.reset();
                        clearErrors();
                    }

                    emit('mgformvalidation:success', json);
                } catch (e) {
                    const errorTarget = globalError || success;
                    if (errorTarget) {
                        errorTarget.innerText = errorMessage;
                    }
                    emit('mgformvalidation:networkerror', { error: e });
                } finally {
                    form.removeAttribute('aria-busy');
                    form.classList.remove('mgformvalidation-loading');
                    submitButtons.forEach(function (button, index) {
                        button.disabled = previousDisabled[index];
                    });
                    submitting = false;
                }
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
