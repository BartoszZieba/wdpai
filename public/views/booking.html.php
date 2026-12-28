<?php
$errors = isset($errors) && is_array($errors) ? $errors : [];
$name = isset($name) && is_string($name) ? $name : '';
$email = isset($email) && is_string($email) ? $email : '';
$consent = isset($consent) && $consent === true;
$csrfToken = isset($csrfToken) && is_string($csrfToken) ? $csrfToken : '';
$noteDescribedBy = 'note-counter' . (isset($errors['note']) ? ' note-error' : '');
?>
<main class="booking-page">
    <ol class="stepper" aria-label="<?= $this->e($this->t('booking.steps_aria')) ?>">
        <li aria-current="step"><?= $this->e($this->t('booking.step.slot')) ?></li>
        <li><?= $this->e($this->t('booking.step.data')) ?></li>
        <li><?= $this->e($this->t('booking.step.confirm')) ?></li>
    </ol>

    <section class="booking-summary" aria-labelledby="booking-tutor-title">
        <p class="avatar avatar--online" aria-hidden="true"><?= $this->e($tutor->initials) ?></p>
        <div>
            <h1 id="booking-tutor-title"><?= $this->e($tutor->name) ?></h1>
            <p>
                <?= $this->e($this->d($tutor->level)) ?> ·
                <?= $this->e($this->d($tutor->topics[0] ?? '')) ?> ·
                <?= $this->e($this->t('common.price_hour', ['price' => $tutor->price])) ?> ·
                <?= $this->e($this->t('common.lesson_60')) ?> · <?= $this->e($this->t('common.online')) ?>
            </p>
        </div>
    </section>

    <?php if ($errors !== []): ?>
        <div class="form-alert" id="form-errors" role="alert" tabindex="-1">
            <h2><?= $this->e($this->t('booking.error_title')) ?></h2>
            <ul>
                <?php foreach ($errors as $message): ?>
                    <li><?= $this->e((string) $message) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <p
        class="booking-selected"
        id="booking-selected-status"
        role="status"
        aria-live="polite"
        <?= ($selectedSlot === '' || isset($errors['slot'])) ? 'hidden' : '' ?>
    >
        <?php if ($selectedSlot !== '' && !isset($errors['slot'])): ?>
            <?= $this->e($this->t('booking.selected_prefix')) ?><strong><?= $this->e($this->d($selectedSlot)) ?></strong>
        <?php endif; ?>
    </p>

    <form
        class="booking-form"
        action="/booking"
        method="post"
        data-validate="booking"
        novalidate
        <?= $errors !== [] ? 'aria-describedby="form-errors"' : '' ?>
    >
        <input type="hidden" name="csrf_token" value="<?= $this->e($csrfToken) ?>">
        <input type="hidden" name="tutor" value="<?= $tutor->id ?>">

        <fieldset <?= isset($errors['slot']) ? 'aria-describedby="slot-error"' : '' ?>>
            <legend><?= $this->e($this->t('booking.form.slot')) ?></legend>
            <p><?= $this->e($this->t('booking.form.timezone')) ?></p>

            <?php if ($tutor->slots === []): ?>
                <p><?= $this->e($this->t('booking.form.no_slots')) ?></p>
            <?php else: ?>
                <ul class="slot-list">
                    <?php foreach ($tutor->slots as $index => $slot): ?>
                        <li>
                            <input
                                type="radio"
                                id="slot-<?= (int) $index ?>"
                                name="slot"
                                value="<?= $this->e($slot) ?>"
                                <?= $selectedSlot === $slot ? 'checked' : '' ?>
                                required
                            >
                            <label for="slot-<?= (int) $index ?>"><?= $this->e($this->d($slot)) ?></label>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if (isset($errors['slot'])): ?>
                <p class="field-error" id="slot-error"><?= $this->e($errors['slot']) ?></p>
            <?php endif; ?>
        </fieldset>

        <section class="booking-account" aria-label="<?= $this->e($this->t('booking.account_aria')) ?>">
            <p class="eyebrow"><?= $this->e($this->t('booking.account_as')) ?></p>
            <p>
                <strong><?= $this->e($name) ?></strong>
                <span><?= $this->e($email) ?></span>
            </p>
            <p class="field-hint">
                <?= $this->e($this->t('booking.account_hint')) ?>
                <a href="/dashboard"><?= $this->e($this->t('booking.account_link')) ?></a>.
            </p>
        </section>

        <div class="field">
            <label for="note"><?= $this->e($this->t('booking.note_label')) ?></label>
            <textarea
                id="note"
                name="note"
                rows="4"
                maxlength="300"
                placeholder="<?= $this->e($this->t('booking.note_placeholder')) ?>"
                aria-describedby="<?= $this->e($noteDescribedBy) ?>"
                <?= isset($errors['note']) ? 'aria-invalid="true"' : '' ?>
            ><?= $this->e($note) ?></textarea>
            <?php if (isset($errors['note'])): ?>
                <p class="field-error" id="note-error"><?= $this->e($errors['note']) ?></p>
            <?php endif; ?>
            <p class="field-hint field-hint--counter" id="note-counter" aria-live="polite">
                <span data-note-count><?= function_exists('mb_strlen') ? mb_strlen($note) : strlen($note) ?></span><?= $this->e($this->t('booking.note_counter_suffix')) ?>
            </p>
        </div>

        <div class="checkbox-field">
            <input
                type="checkbox"
                id="consent"
                name="consent"
                value="1"
                <?= $consent ? 'checked' : '' ?>
                required
                <?= isset($errors['consent']) ? 'aria-invalid="true" aria-describedby="consent-error"' : '' ?>
            >
            <label for="consent"><?= $this->e($this->t('booking.consent')) ?></label>
        </div>
        <?php if (isset($errors['consent'])): ?>
            <p class="field-error" id="consent-error"><?= $this->e($errors['consent']) ?></p>
        <?php endif; ?>

        <section aria-labelledby="summary-title">
            <h2 id="summary-title"><?= $this->e($this->t('booking.summary.title')) ?></h2>
            <dl>
                <div id="booking-summary-slot" hidden>
                    <dt><?= $this->e($this->t('booking.summary.slot')) ?></dt>
                    <dd id="booking-summary-slot-value"></dd>
                </div>
                <div>
                    <dt><?= $this->e($this->t('common.lesson_60')) ?></dt>
                    <dd><?= $this->e($this->t('common.price', ['price' => $tutor->price])) ?></dd>
                </div>
                <div>
                    <dt><?= $this->e($this->t('booking.summary.payment')) ?></dt>
                    <dd><?= $this->e($this->t('booking.summary.after')) ?></dd>
                </div>
            </dl>
            <p><?= $this->e($this->t('booking.summary.no_fees')) ?></p>
        </section>

        <button
            class="button button--primary"
            type="submit"
            <?= $tutor->slots === [] ? 'disabled' : '' ?>
        >
            <?= $this->e($this->t('booking.submit')) ?>
        </button>
        <p><?= $this->e($this->t('booking.footer_note')) ?></p>
    </form>
</main>
