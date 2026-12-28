(() => {
    'use strict';

    const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const t = (key, params) => (window.MK && typeof window.MK.t === 'function' ? window.MK.t(key, params) : key);
    const forms = document.querySelectorAll('form[data-validate]');

    if (forms.length === 0) {
        return;
    }

    const messages = {
        name: t('forms.name'),
        email: t('forms.email'),
        password: t('forms.password'),
        password_confirm: t('forms.password_confirm'),
        role: t('forms.role'),
        slot: t('forms.slot'),
        note: t('forms.note'),
        consent: t('forms.consent'),
    };

    function describedBy(element, errorId, enabled) {
        const ids = (element.getAttribute('aria-describedby') || '')
            .split(/\s+/)
            .filter(Boolean)
            .filter((id) => id !== errorId);

        if (enabled) {
            ids.push(errorId);
        }

        if (ids.length > 0) {
            element.setAttribute('aria-describedby', ids.join(' '));
        } else {
            element.removeAttribute('aria-describedby');
        }
    }

    function serverErrorId(element) {
        if (!element.id) {
            return null;
        }

        return `${element.id}-error`;
    }

    function hideServerError(element) {
        const id = serverErrorId(element);
        const node = id ? document.getElementById(id) : null;

        if (node) {
            node.hidden = true;
        }
    }

    function errorNodeFor(element) {
        const id = `${element.id || element.name}-client-error`;
        let node = document.getElementById(id);

        if (node) {
            return node;
        }

        node = document.createElement('p');
        node.className = 'field-error';
        node.id = id;
        node.hidden = true;

        if (element.type === 'checkbox') {
            const wrapper = element.closest('.checkbox-field');
            if (wrapper) {
                wrapper.insertAdjacentElement('afterend', node);
            } else {
                element.insertAdjacentElement('afterend', node);
            }
        } else {
            const wrapper = element.closest('.field') || element.parentElement;
            wrapper.appendChild(node);
        }

        return node;
    }

    function setFieldError(element, message) {
        const node = errorNodeFor(element);

        if (!message) {
            node.hidden = true;
            node.textContent = '';
            element.removeAttribute('aria-invalid');
            describedBy(element, node.id, false);
            return;
        }

        hideServerError(element);
        node.textContent = message;
        node.hidden = false;
        element.setAttribute('aria-invalid', 'true');
        describedBy(element, node.id, true);
    }

    function groupErrorNode(groupName, fieldset) {
        const id = `${groupName}-client-error`;
        let node = document.getElementById(id);

        if (node) {
            return node;
        }

        node = document.createElement('p');
        node.className = 'field-error';
        node.id = id;
        node.hidden = true;
        fieldset.appendChild(node);

        return node;
    }

    function setGroupError(groupName, fieldset, message) {
        if (!fieldset) {
            return;
        }

        const node = groupErrorNode(groupName, fieldset);
        const serverNode = document.getElementById(`${groupName}-error`)
            || document.getElementById(`register-${groupName}-error`);

        if (serverNode) {
            serverNode.hidden = true;
        }

        if (!message) {
            node.hidden = true;
            node.textContent = '';
            fieldset.removeAttribute('aria-invalid');
            describedBy(fieldset, node.id, false);
            return;
        }

        node.textContent = message;
        node.hidden = false;
        fieldset.setAttribute('aria-invalid', 'true');
        describedBy(fieldset, node.id, true);
    }

    function passwordMessage(value) {
        if (value.length === 0) {
            return t('forms.password_required');
        }

        if (value.length < 8) {
            return t('forms.password_min');
        }

        if (value.length > 72) {
            return t('forms.password_max');
        }

        const strong = /[\p{Lu}]/u.test(value)
            && /[\p{Ll}]/u.test(value)
            && /\d/.test(value)
            && /[^\p{L}\p{N}\s]/u.test(value);

        return strong ? '' : messages.password;
    }

    function validateField(form, element) {
        const value = element.type === 'checkbox' ? element.checked : element.value;
        const text = typeof value === 'string' ? value.trim() : '';
        let message = '';

        if (element.name === 'consent') {
            message = value ? '' : messages.consent;
        } else if (element.name === 'name') {
            message = text.length >= 3 && text.length <= 80 ? '' : messages.name;
        } else if (element.name === 'email') {
            message = EMAIL_PATTERN.test(text) ? '' : messages.email;
        } else if (element.name === 'password') {
            if (form.dataset.validate === 'login') {
                if (value.length === 0) {
                    message = t('forms.password_required');
                } else if (value.length > 72) {
                    message = t('forms.password_max');
                }
            } else {
                message = passwordMessage(value);
            }
        } else if (element.name === 'password_confirm') {
            const password = form.elements.namedItem('password');
            message = value.length > 0 && password && value === password.value
                ? ''
                : messages.password_confirm;
        } else if (element.name === 'note') {
            message = value.length <= 300 ? '' : messages.note;
        } else if (element.required && text === '') {
            message = t('forms.required');
        }

        setFieldError(element, message);
        return message;
    }

    function validateSlot(form) {
        const radios = Array.from(form.querySelectorAll('input[name="slot"]'));
        if (radios.length === 0) {
            return [];
        }

        const fieldset = radios[0].closest('fieldset');
        const selected = radios.find((radio) => radio.checked);
        setGroupError('slot', fieldset, selected ? '' : messages.slot);

        return selected ? [] : [{ element: radios[0], message: messages.slot }];
    }

    function validateRole(form) {
        const radios = Array.from(form.querySelectorAll('input[name="role"]'));
        if (radios.length === 0) {
            return [];
        }

        const fieldset = radios[0].closest('fieldset');
        const selected = radios.find((radio) => radio.checked);
        setGroupError('role', fieldset, selected ? '' : messages.role);

        return selected ? [] : [{ element: radios[0], message: messages.role }];
    }

    function validateAll(form) {
        const errors = [];
        const fields = form.querySelectorAll('input:not([type="hidden"]):not([type="radio"]):not([type="submit"]):not([type="button"]), textarea, select');

        fields.forEach((element) => {
            if (!element.name || element.name === 'csrf_token') {
                return;
            }

            const message = validateField(form, element);
            if (message) {
                errors.push({ element, message });
            }
        });

        errors.push(...validateSlot(form));
        errors.push(...validateRole(form));

        return errors;
    }

    function summaryFor(form) {
        let summary = form.querySelector('[data-client-errors]');

        if (!summary) {
            summary = document.createElement('div');
            summary.className = 'form-alert';
            summary.id = `${form.dataset.validate}-client-errors`;
            summary.setAttribute('data-client-errors', '');
            summary.setAttribute('role', 'alert');
            summary.tabIndex = -1;
            form.prepend(summary);
        }

        return summary;
    }

    function renderSummary(form, errors) {
        const summary = summaryFor(form);

        if (errors.length === 0) {
            summary.hidden = true;
            summary.replaceChildren();
            return;
        }

        const heading = document.createElement('h2');
        heading.textContent = t('forms.summary_heading');

        const list = document.createElement('ul');
        errors.forEach(({ message }) => {
            const item = document.createElement('li');
            item.textContent = message;
            list.appendChild(item);
        });

        summary.replaceChildren(heading, list);
        summary.hidden = false;
        summary.focus();
    }

    function initForm(form) {
        const touched = new Set();
        let submitted = false;

        form.addEventListener('blur', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLElement) || !target.matches('input, textarea, select')) {
                return;
            }

            if (target.type === 'radio' || target.type === 'hidden') {
                return;
            }

            touched.add(target.name);
            validateField(form, target);
        }, true);

        form.addEventListener('input', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLElement) || !target.matches('input, textarea, select')) {
                return;
            }

            if (target.name === 'password') {
                const confirm = form.elements.namedItem('password_confirm');
                if (confirm && (touched.has('password_confirm') || confirm.getAttribute('aria-invalid') === 'true')) {
                    validateField(form, confirm);
                }
            }

            if (!submitted && !touched.has(target.name) && target.getAttribute('aria-invalid') !== 'true') {
                return;
            }

            if (target.type !== 'radio') {
                validateField(form, target);
            }
        });

        form.addEventListener('change', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLElement)) {
                return;
            }

            if (target.name === 'slot') {
                touched.add(target.name);
                validateSlot(form);
            } else if (target.name === 'role') {
                touched.add(target.name);
                validateRole(form);
            } else if (target.name === 'consent') {
                touched.add(target.name);
                validateField(form, target);
            }
        });

        form.addEventListener('submit', (event) => {
            touched.clear();
            form.querySelectorAll('input, textarea, select').forEach((element) => {
                if (element.name) {
                    touched.add(element.name);
                }
            });

            submitted = true;
            const errors = validateAll(form);

            if (errors.length > 0) {
                event.preventDefault();
                renderSummary(form, errors);
            }
        });
    }

    function initBookingExtras(form) {
        if (form.dataset.validate !== 'booking') {
            return;
        }

        const note = form.querySelector('#note');
        const counter = form.querySelector('[data-note-count]');
        const status = document.getElementById('booking-selected-status');
        const summaryRow = document.getElementById('booking-summary-slot');
        const summaryValue = document.getElementById('booking-summary-slot-value');

        function updateCounter() {
            if (note && counter) {
                counter.textContent = String(note.value.length);
            }
        }

        function updateSelectedSlot() {
            const selected = form.querySelector('input[name="slot"]:checked');

            if (status) {
                status.hidden = !selected;
                if (selected) {
                    const label = document.createElement('strong');
                    label.textContent = window.MK && typeof window.MK.data === 'function' ? window.MK.data(selected.value) : selected.value;
                    status.replaceChildren(document.createTextNode(t('forms.selected_prefix')), label);
                } else {
                    status.replaceChildren();
                }
            }

            if (summaryRow) {
                summaryRow.hidden = !selected;
            }

            if (summaryValue) {
                summaryValue.textContent = selected
                    ? (window.MK && typeof window.MK.data === 'function' ? window.MK.data(selected.value) : selected.value)
                    : '';
            }
        }

        if (note) {
            note.addEventListener('input', updateCounter);
            updateCounter();
        }

        form.querySelectorAll('input[name="slot"]').forEach((radio) => {
            radio.addEventListener('change', updateSelectedSlot);
        });

        updateSelectedSlot();
    }

    forms.forEach((form) => {
        initForm(form);
        initBookingExtras(form);
    });
})();
