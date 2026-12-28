<main class="booking-page">
    <ol class="stepper" aria-label="<?= $this->e($this->t('booking.steps_aria')) ?>">
        <li><?= $this->e($this->t('booking.step.slot')) ?></li>
        <li><?= $this->e($this->t('booking.step.data')) ?></li>
        <li aria-current="step"><?= $this->e($this->t('booking.step.confirm')) ?></li>
    </ol>

    <section class="success-card" aria-labelledby="success-title">
        <p class="success-card__icon" aria-hidden="true">✓</p>
        <p class="eyebrow"><?= $this->e($this->t('success.eyebrow')) ?></p>
        <h1 id="success-title"><?= $this->e($this->t('success.title')) ?></h1>
        <p class="success-card__lead">
            <?= $this->e($this->t('success.lead', ['name' => $booking->studentName])) ?>
        </p>

        <dl class="success-details">
            <div>
                <dt><?= $this->e($this->t('success.number')) ?></dt>
                <dd><?= $this->e($booking->id) ?></dd>
            </div>
            <div>
                <dt><?= $this->e($this->t('success.tutor')) ?></dt>
                <dd><?= $this->e($booking->tutorName) ?></dd>
            </div>
            <div>
                <dt><?= $this->e($this->t('success.slot')) ?></dt>
                <dd><?= $this->e($this->d($booking->slot)) ?></dd>
            </div>
            <div>
                <dt><?= $this->e($this->t('success.cost')) ?></dt>
                <dd><?= $this->e($this->t('common.price', ['price' => $booking->price])) ?></dd>
            </div>
            <div>
                <dt><?= $this->e($this->t('success.status')) ?></dt>
                <dd><span class="status status--<?= $this->e($booking->status) ?>"><?= $this->e($booking->statusLabel()) ?></span></dd>
            </div>
            <div>
                <dt><?= $this->e($this->t('success.contact')) ?></dt>
                <dd><?= $this->e($booking->email) ?></dd>
            </div>
        </dl>

        <?php if ($booking->note !== ''): ?>
            <div class="success-note">
                <h2><?= $this->e($this->t('success.note')) ?></h2>
                <p><?= nl2br($this->e($booking->note)) ?></p>
            </div>
        <?php endif; ?>

        <div class="success-actions">
            <a class="button button--primary" href="/dashboard"><?= $this->e($this->t('success.dashboard')) ?></a>
            <a class="button button--ghost" href="/tutors/<?= $booking->tutorId ?>"><?= $this->e($this->t('success.back_profile')) ?></a>
        </div>

        <p class="success-card__note">
            <?= $this->e($this->t('success.footer_note')) ?>
        </p>
    </section>
</main>
