(() => {
    const t = (key, params) => (window.MK && typeof window.MK.t === 'function' ? window.MK.t(key, params) : key);
    const panel = document.querySelector('[data-users-panel]');

    if (!(panel instanceof HTMLElement)) {
        return;
    }

    const endpoint = panel.dataset.endpoint || '/api/users';
    const csrfToken = panel.dataset.csrfToken || '';
    const list = panel.querySelector('[data-users-list]');
    const status = panel.querySelector('[data-users-status]');
    const refreshButton = panel.querySelector('[data-users-refresh]');
    const createForm = panel.querySelector('[data-user-create]');
    const createFeedback = panel.querySelector('[data-user-create-feedback]');
    const createSubmit = panel.querySelector('[data-user-create-submit]');

    if (!(list instanceof HTMLElement) || !(status instanceof HTMLElement)) {
        return;
    }

    const roleLabels = {
        student: t('users.role.student'),
        tutor: t('users.role.tutor'),
        admin: t('users.role.admin'),
    };

    function icon(name) {
        const paths = {
            lock: ['M7 11V8a5 5 0 0 1 10 0v3', 'M6 11h12v9H6z'],
            'lock-open': ['M7 11V8a5 5 0 0 1 9.5-2', 'M6 11h12v9H6z'],
            trash: ['M4 7h16', 'M9 7V5h6v2', 'M7 7l1 13h8l1-13', 'M10 11v6M14 11v6'],
        };
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '2');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');
        svg.classList.add('user-action__icon');

        (paths[name] || []).forEach((d) => {
            const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            path.setAttribute('d', d);
            svg.append(path);
        });

        return svg;
    }

    function setStatus(message, tone = 'info') {
        status.textContent = message;
        status.dataset.tone = tone;
    }

    function setCreateFeedback(message, tone = 'info') {
        if (!(createFeedback instanceof HTMLElement)) {
            return;
        }

        createFeedback.textContent = message;
        createFeedback.dataset.tone = tone;
    }

    function clearCreateErrors() {
        if (!(createForm instanceof HTMLFormElement)) {
            return;
        }

        createForm.querySelectorAll('[aria-invalid]').forEach((field) => {
            field.removeAttribute('aria-invalid');
        });
    }

    function markCreateErrors(errors) {
        if (!(createForm instanceof HTMLFormElement) || !errors || typeof errors !== 'object') {
            return;
        }

        Object.keys(errors).forEach((name) => {
            const field = createForm.elements.namedItem(name);
            if (field instanceof HTMLElement) {
                field.setAttribute('aria-invalid', 'true');
            }
        });
    }

    function usersLabel(count) {
        if (count === 1) {
            return t('users.loaded.one');
        }

        const mod10 = count % 10;
        const mod100 = count % 100;
        const suffix = mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14) ? 'few' : 'many';

        return t(`users.loaded.${suffix}`, { count });
    }

    function setBusy(row, busy) {
        row.dataset.busy = busy ? 'true' : 'false';
        row.querySelectorAll('button').forEach((button) => {
            button.disabled = busy;
        });
    }

    function setButtonContent(button, iconName, label) {
        const labelElement = document.createElement('span');
        labelElement.textContent = label;
        button.replaceChildren(icon(iconName), labelElement);
    }

    function createRow(user) {
        const row = document.createElement('article');
        row.className = 'user-row';
        row.dataset.userRow = '';
        row.dataset.userId = String(user.id);
        row.dataset.blocked = String(user.isBlocked);
        row.dataset.userRole = user.role;

        const main = document.createElement('div');
        main.className = 'user-row__main';

        const name = document.createElement('h3');
        name.className = 'user-row__name';
        name.textContent = user.name;

        const email = document.createElement('p');
        email.className = 'user-row__email';
        email.textContent = user.email;

        const meta = document.createElement('div');
        meta.className = 'user-row__meta';

        const role = document.createElement('span');
        role.className = 'user-badge';
        role.textContent = roleLabels[user.role] || user.role;

        const accountStatus = document.createElement('span');
        accountStatus.dataset.userStatus = '';
        accountStatus.className = `status ${user.isBlocked ? 'status--blocked' : 'status--accepted'}`;
        accountStatus.textContent = user.isBlocked ? t('users.status.blocked') : t('users.status.active');

        meta.append(role, accountStatus);
        main.append(name, email, meta);

        const actions = document.createElement('div');
        actions.className = 'user-row__actions';

        const toggleButton = document.createElement('button');
        toggleButton.type = 'button';
        toggleButton.className = 'button button--ghost user-action';
        toggleButton.dataset.action = 'toggle-block';
        toggleButton.setAttribute(
            'aria-label',
            user.isBlocked ? t('users.aria.unblock', { name: user.name }) : t('users.aria.block', { name: user.name }),
        );
        setButtonContent(toggleButton, user.isBlocked ? 'lock-open' : 'lock', user.isBlocked ? t('users.action.unblock') : t('users.action.block'));

        const deleteButton = document.createElement('button');
        deleteButton.type = 'button';
        deleteButton.className = 'button button--ghost user-action user-action--danger';
        deleteButton.dataset.action = 'delete';
        deleteButton.setAttribute('aria-label', t('users.aria.delete', { name: user.name }));
        setButtonContent(deleteButton, 'trash', t('users.action.delete'));

        actions.append(toggleButton, deleteButton);
        row.append(main, actions);

        return row;
    }

    function updateRow(row, user) {
        row.dataset.blocked = String(user.isBlocked);

        const accountStatus = row.querySelector('[data-user-status]');
        if (accountStatus instanceof HTMLElement) {
            accountStatus.className = `status ${user.isBlocked ? 'status--blocked' : 'status--accepted'}`;
            accountStatus.textContent = user.isBlocked ? t('users.status.blocked') : t('users.status.active');
        }

        const toggleButton = row.querySelector('[data-action="toggle-block"]');
        if (toggleButton instanceof HTMLButtonElement) {
            toggleButton.setAttribute(
                'aria-label',
                user.isBlocked ? t('users.aria.unblock', { name: user.name }) : t('users.aria.block', { name: user.name }),
            );
            setButtonContent(
                toggleButton,
                user.isBlocked ? 'lock-open' : 'lock',
                user.isBlocked ? t('users.action.unblock') : t('users.action.block'),
            );
        }
    }

    function renderEmpty(message, isError = false) {
        const empty = document.createElement('p');
        empty.className = `admin-users__empty${isError ? ' admin-users__empty--error' : ''}`;
        empty.textContent = message;
        list.replaceChildren(empty);
    }

    function renderUsers(users) {
        if (users.length === 0) {
            renderEmpty(t('users.empty'));
            return;
        }

        const fragment = document.createDocumentFragment();
        users.forEach((user) => fragment.append(createRow(user)));
        list.replaceChildren(fragment);
    }

    async function apiRequest(url, options = {}) {
        const headers = new Headers(options.headers || {});
        headers.set('Accept', 'application/json');

        const response = await fetch(url, { ...options, headers });

        if (response.status === 204) {
            return null;
        }

        let payload = null;
        const contentType = response.headers.get('content-type') || '';

        if (contentType.includes('application/json')) {
            try {
                payload = await response.json();
            } catch {
                payload = null;
            }
        }

        if (!response.ok) {
            const message = payload && typeof payload.error === 'string'
                ? payload.error
                : t('users.error_server', { status: response.status });
            const error = new Error(message);
            error.errors = payload?.errors;
            throw error;
        }

        return payload;
    }

    function errorMessage(error) {
        if (error instanceof TypeError) {
            return t('users.error_connection');
        }

        return error instanceof Error ? error.message : t('users.error_unexpected');
    }

    async function loadUsers() {
        setStatus(t('users.loading'));
        list.setAttribute('aria-busy', 'true');
        if (refreshButton instanceof HTMLButtonElement) {
            refreshButton.disabled = true;
        }

        try {
            const payload = await apiRequest(endpoint);
            const users = Array.isArray(payload?.data) ? payload.data : [];
            renderUsers(users);
            setStatus(usersLabel(users.length), 'success');
        } catch (error) {
            const message = errorMessage(error);
            if (list.children.length === 0) {
                renderEmpty(message, true);
            }
            setStatus(message, 'error');
        } finally {
            list.removeAttribute('aria-busy');
            if (refreshButton instanceof HTMLButtonElement) {
                refreshButton.disabled = false;
            }
        }
    }

    async function toggleBlock(row, button) {
        const userId = row.dataset.userId;
        const name = row.querySelector('.user-row__name')?.textContent || t('users.user_fallback');
        const isBlocked = row.dataset.blocked === 'true';
        const nextValue = !isBlocked;

        setBusy(row, true);
        setStatus(nextValue ? t('users.blocking', { name }) : t('users.unblocking', { name }));

        try {
            const payload = await apiRequest(`${endpoint}/${encodeURIComponent(userId)}/block`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify({ isBlocked: nextValue }),
            });
            const blocked = Boolean(payload?.data?.isBlocked);
            updateRow(row, { name, isBlocked: blocked });
            setStatus(
                blocked ? t('users.blocked_done', { name }) : t('users.unblocked_done', { name }),
                'success',
            );
        } catch (error) {
            setStatus(errorMessage(error), 'error');
        } finally {
            setBusy(row, false);
            button.focus();
        }
    }

    async function deleteUser(row, button) {
        const userId = row.dataset.userId;
        const name = row.querySelector('.user-row__name')?.textContent || t('users.this_user');

        if (!window.confirm(t('users.confirm_delete', { name }))) {
            return;
        }

        setBusy(row, true);
        setStatus(t('users.deleting', { name }));

        try {
            await apiRequest(`${endpoint}/${encodeURIComponent(userId)}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-Token': csrfToken },
            });
            row.remove();
            const remaining = list.querySelectorAll('[data-user-row]').length;
            if (remaining === 0) {
                renderEmpty(t('users.empty'));
            }
            setStatus(t('users.deleted_done', { name }), 'success');
        } catch (error) {
            setStatus(errorMessage(error), 'error');
            setBusy(row, false);
            button.focus();
        }
    }

    async function createUser() {
        if (!(createForm instanceof HTMLFormElement) || !(createSubmit instanceof HTMLButtonElement)) {
            return;
        }

        const formData = new FormData(createForm);
        const payload = Object.fromEntries(formData.entries());

        clearCreateErrors();
        createSubmit.disabled = true;
        setCreateFeedback(t('users.creating'));

        try {
            const response = await apiRequest(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify(payload),
            });
            const user = response?.data;

            if (user && typeof user.name === 'string') {
                const empty = list.querySelector('.admin-users__empty');
                if (empty) {
                    empty.remove();
                }

                list.append(createRow(user));
                createForm.reset();
                setCreateFeedback(t('users.created_done', { name: user.name }), 'success');
                setStatus(t('users.new_added'), 'success');
            } else {
                setCreateFeedback(t('users.created_incomplete'), 'error');
            }
        } catch (error) {
            const message = errorMessage(error);
            markCreateErrors(error instanceof Error ? error.errors : null);
            setCreateFeedback(message, 'error');
            createFeedback?.focus();
        } finally {
            createSubmit.disabled = false;
        }
    }

    if (createForm instanceof HTMLFormElement) {
        createForm.addEventListener('submit', (event) => {
            event.preventDefault();
            createUser();
        });
    }

    list.addEventListener('click', (event) => {
        const button = event.target instanceof Element
            ? event.target.closest('button[data-action]')
            : null;

        if (!(button instanceof HTMLButtonElement)) {
            return;
        }

        const row = button.closest('[data-user-row]');
        if (!(row instanceof HTMLElement) || row.dataset.busy === 'true') {
            return;
        }

        if (button.dataset.action === 'toggle-block') {
            toggleBlock(row, button);
        } else if (button.dataset.action === 'delete') {
            deleteUser(row, button);
        }
    });

    if (refreshButton instanceof HTMLButtonElement) {
        refreshButton.addEventListener('click', loadUsers);
    }

    loadUsers();
})();
