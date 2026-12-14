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

        <div class="admin-users__list" data-users-list aria-live="polite"></div>
    </section>
</main>
