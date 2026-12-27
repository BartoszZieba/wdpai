<?php
$csrfToken = isset($csrfToken) && is_string($csrfToken) ? $csrfToken : '';
?>
<main class="admin-users-page">
    <div class="admin-users-page__head">
        <div>
            <p class="eyebrow">Panel administratora</p>
            <h1>Użytkownicy</h1>
            <p class="admin-users-page__lead">
                Zarządzaj kontami uczniów, korepetytorów i administratorów. Blokada odcina logowanie,
                a usunięcie konta jest nieodwracalne.
            </p>
        </div>
        <a class="button button--ghost" href="/">Wróć na stronę główną</a>
    </div>

    <section
        class="admin-users"
        data-users-panel
        data-endpoint="/api/users"
        data-csrf-token="<?= $this->e($csrfToken) ?>"
        aria-labelledby="users-list-title"
    >
        <div class="admin-users__toolbar">
            <div>
                <h2 id="users-list-title">Lista kont</h2>
                <p class="admin-users__status" data-users-status role="status" aria-live="polite">
                    Ładowanie użytkowników…
                </p>
            </div>
            <button class="button button--ghost" type="button" data-users-refresh>
                Odśwież listę
            </button>
        </div>

        <div class="admin-users__create">
            <div class="admin-users__create-head">
                <h3 id="create-user-title">Dodaj konto</h3>
                <p class="admin-users__hint">
                    Konto jest aktywne od razu. Hasło musi mieć co najmniej 8 znaków, wielką i małą literę,
                    cyfrę oraz znak specjalny.
                </p>
            </div>

            <form class="user-create" data-user-create aria-labelledby="create-user-title">
                <div class="user-create__grid">
                    <div class="field">
                        <label for="create-user-name">Imię i nazwisko</label>
                        <input
                            id="create-user-name"
                            name="name"
                            type="text"
                            required
                            minlength="3"
                            maxlength="80"
                            autocomplete="off"
                        >
                    </div>

                    <div class="field">
                        <label for="create-user-email">Adres e-mail</label>
                        <input
                            id="create-user-email"
                            name="email"
                            type="email"
                            required
                            maxlength="254"
                            autocomplete="off"
                        >
                    </div>

                    <div class="field">
                        <label for="create-user-role">Rola</label>
                        <select id="create-user-role" name="role">
                            <option value="student">Uczeń</option>
                            <option value="tutor">Korepetytor</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="create-user-password">Hasło</label>
                        <input
                            id="create-user-password"
                            name="password"
                            type="password"
                            required
                            minlength="8"
                            maxlength="72"
                            autocomplete="new-password"
                            aria-describedby="create-user-password-hint"
                        >
                        <p class="field-hint" id="create-user-password-hint">
                            Min. 8 znaków, wielka i mała litera, cyfra oraz znak specjalny.
                        </p>
                    </div>

                    <div class="field">
                        <label for="create-user-password-confirm">Powtórz hasło</label>
                        <input
                            id="create-user-password-confirm"
                            name="password_confirm"
                            type="password"
                            required
                            minlength="8"
                            maxlength="72"
                            autocomplete="new-password"
                        >
                    </div>
                </div>

                <p
                    class="user-create__feedback"
                    data-user-create-feedback
                    role="status"
                    aria-live="polite"
                    tabindex="-1"
                ></p>

                <div class="user-create__actions">
                    <button class="button button--primary" type="submit" data-user-create-submit>
                        Dodaj konto
                    </button>
                </div>
            </form>
        </div>

        <div class="admin-users__list" data-users-list aria-live="polite"></div>
    </section>
</main>
