<main class="dashboard-page">
    <h1><?= $this->e($this->t('dashboard.title')) ?></h1>
    <p><?= $this->e($this->t('dashboard.subtitle')) ?></p>

    <nav aria-label="<?= $this->e($this->t('dashboard.tabs_aria')) ?>">
        <ul>
            <li>
                <a href="/dashboard?tab=upcoming" <?= $tab === 'upcoming' ? 'aria-current="page"' : '' ?>>
                    <?= $this->e($this->t('dashboard.tab.upcoming')) ?> (<?= (int) $counts['upcoming'] ?>)
                </a>
            </li>
            <li>
                <a href="/dashboard?tab=history" <?= $tab === 'history' ? 'aria-current="page"' : '' ?>>
                    <?= $this->e($this->t('dashboard.tab.history')) ?> (<?= (int) $counts['history'] ?>)
                </a>
            </li>
            <li>
                <a href="/dashboard?tab=reviews" <?= $tab === 'reviews' ? 'aria-current="page"' : '' ?>>
                    <?= $this->e($this->t('dashboard.tab.reviews')) ?> (<?= (int) $counts['reviews'] ?>)
                </a>
            </li>
        </ul>
    </nav>

    <?php if ($lessons === []): ?>
        <section aria-labelledby="empty-title">
            <h2 id="empty-title">
                <?= $this->e($tab === 'history' ? $this->t('dashboard.empty.history') : $this->t('dashboard.empty.default')) ?>
            </h2>
            <p><?= $this->e($this->t('dashboard.empty.text')) ?></p>
            <a class="button button--primary" href="/tutors"><?= $this->e($this->t('dashboard.find_tutor')) ?></a>
        </section>
    <?php else: ?>
        <ul class="lesson-list">
            <?php foreach ($lessons as $lesson): ?>
                <li>
                    <article>
                        <header>
                            <h2><?= $this->e($this->d($lesson['tutor'])) ?> — <?= $this->e($this->d($lesson['topic'])) ?></h2>
                            <p><time><?= $this->e($this->d($lesson['date'])) ?> · <?= $this->e($lesson['time']) ?></time></p>
                        </header>

                        <p><?= $this->e($this->t('common.price', ['price' => $lesson['price']])) ?></p>
                        <p><strong class="status status--<?= $this->e($lesson['status']) ?>"><?= $this->e($lesson['status_label']) ?></strong></p>

                        <footer>
                            <?php if ($lesson['can_cancel']): ?>
                                <button type="button"><?= $this->e($this->t('dashboard.cancel')) ?></button>
                            <?php endif; ?>

                            <?php if ($lesson['can_review']): ?>
                                <a href="/dashboard?tab=reviews#review-form"><?= $this->e($this->t('dashboard.review')) ?></a>
                            <?php endif; ?>
                        </footer>
                    </article>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($tab === 'reviews' && $reviewLesson !== null): ?>
        <section id="review-form" aria-labelledby="review-form-title">
            <h2 id="review-form-title"><?= $this->e($this->t('dashboard.review_title')) ?></h2>
            <p><?= $this->e($this->t('dashboard.lesson', [
                'tutor' => $this->d($reviewLesson['tutor']),
                'topic' => $this->d($reviewLesson['topic']),
            ])) ?></p>

            <form action="/dashboard" method="get">
                <input type="hidden" name="tab" value="reviews">

                <fieldset>
                    <legend><?= $this->e($this->t('dashboard.rating_legend')) ?></legend>
                    <?php for ($rating = 1; $rating <= 5; $rating++): ?>
                        <label>
                            <input type="radio" name="rating" value="<?= $rating ?>">
                            <?= $rating ?>
                        </label>
                    <?php endfor; ?>
                </fieldset>

                <div class="field">
                    <label for="comment"><?= $this->e($this->t('dashboard.comment_label')) ?></label>
                    <textarea id="comment" name="comment" rows="4"
                              placeholder="<?= $this->e($this->t('dashboard.comment_placeholder')) ?>"></textarea>
                </div>

                <button class="button button--primary" type="submit"><?= $this->e($this->t('dashboard.submit_review')) ?></button>
            </form>
        </section>
    <?php endif; ?>
</main>
