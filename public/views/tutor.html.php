<main class="tutor-page">
    <nav aria-label="<?= $this->e($this->t('tutor.breadcrumb_aria')) ?>">
        <ol>
            <li><a href="/tutors"><?= $this->e($this->t('tutor.breadcrumb')) ?></a></li>
            <li aria-current="page"><?= $this->e($tutor->name) ?></li>
        </ol>
    </nav>

    <article class="profile">
        <header class="profile__header">
            <p class="avatar avatar--large avatar--online" aria-hidden="true"><?= $this->e($tutor->initials) ?></p>

            <div>
                <h1><?= $this->e($tutor->name) ?></h1>
                <p><?= $this->e($this->d($tutor->headline)) ?></p>
                <p>
                    <span aria-hidden="true">★</span>
                    <?= $this->e((string) $tutor->rating) ?>
                    (<?= $this->e($tutor->reviewsLabel()) ?>)
                </p>
                <p><?= $this->e($this->d($tutor->level)) ?> · <?= $this->e($this->t('common.online')) ?></p>

                <ul class="tag-list">
                    <?php foreach ($tutor->topics as $topic): ?>
                        <li><?= $this->e($this->d($topic)) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="profile__action">
                <p><strong><?= $this->e($this->t('common.price_hour', ['price' => $tutor->price])) ?></strong></p>
                <a class="button button--primary" href="/booking?tutor=<?= $tutor->id ?>">
                    <?= $this->e($this->t('tutor.book')) ?>
                </a>
            </div>
        </header>

        <dl class="stats">
            <div>
                <dt><?= $this->e($this->t('tutor.stats.lessons')) ?></dt>
                <dd><?= $tutor->lessons ?></dd>
            </div>
            <div>
                <dt><?= $this->e($this->t('tutor.stats.rating')) ?></dt>
                <dd><?= $this->e((string) $tutor->rating) ?></dd>
            </div>
            <div>
                <dt><?= $this->e($this->t('tutor.stats.reviews')) ?></dt>
                <dd><?= $tutor->reviewsCount ?></dd>
            </div>
            <div>
                <dt><?= $this->e($this->t('tutor.stats.experience')) ?></dt>
                <dd><?= $this->e($this->plural('tutor.experience_years', $tutor->experience)) ?></dd>
            </div>
        </dl>

        <section aria-labelledby="about-title">
            <h2 id="about-title"><?= $this->e($this->t('tutor.about')) ?></h2>
            <p><?= $this->e($this->d($tutor->bio)) ?></p>
        </section>

        <section aria-labelledby="education-title">
            <h2 id="education-title"><?= $this->e($this->t('tutor.education')) ?></h2>
            <p><?= $this->e($this->d($tutor->education)) ?></p>
        </section>

        <section aria-labelledby="topics-title">
            <h2 id="topics-title"><?= $this->e($this->t('tutor.topics')) ?></h2>
            <p><?= $this->e($this->t('tutor.topics_hint')) ?></p>
            <ul class="tag-list">
                <?php foreach ($tutor->topics as $topic): ?>
                    <li><?= $this->e($this->d($topic)) ?></li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section aria-labelledby="reviews-title">
            <h2 id="reviews-title"><?= $this->e($this->t('tutor.reviews')) ?></h2>

            <?php if ($tutor->reviews === []): ?>
                <p><?= $this->e($this->t('tutor.no_reviews')) ?></p>
            <?php else: ?>
                <ul class="review-list">
                    <?php foreach ($tutor->reviews as $review): ?>
                        <li>
                            <article>
                                <header>
                                    <h3><?= $this->e($this->d($review['author'])) ?></h3>
                                    <p>
                                        <span aria-hidden="true">★</span>
                                        <?= $this->e((string) $review['rating']) ?>
                                    </p>
                                </header>
                                <p><?= $this->e($this->d($review['comment'])) ?></p>
                                <p><time><?= $this->e($this->d($review['date'])) ?></time></p>
                            </article>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a href="#"><?= $this->e($this->t('tutor.all_reviews')) ?></a>
            <?php endif; ?>
        </section>

        <aside class="booking-card" aria-labelledby="booking-title">
            <h2 id="booking-title"><?= $this->e($this->t('tutor.slots')) ?></h2>
            <p><?= $this->e($this->t('tutor.slots_hint')) ?></p>

            <ul class="slot-list">
                <?php foreach ($tutor->slots as $slot): ?>
                    <li>
                        <a href="/booking?<?= $this->e(http_build_query(['tutor' => $tutor->id, 'slot' => $slot])) ?>">
                            <?= $this->e($this->d($slot)) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <p><strong><?= $this->e($this->t('tutor.price_lesson', ['price' => $tutor->price])) ?></strong></p>
            <a class="button button--primary" href="/booking?tutor=<?= $tutor->id ?>">
                <?= $this->e($this->t('tutor.book')) ?>
            </a>

            <ul>
                <li><?= $this->e($this->t('tutor.feature.1')) ?></li>
                <li><?= $this->e($this->t('tutor.feature.2')) ?></li>
                <li><?= $this->e($this->t('tutor.feature.3')) ?></li>
            </ul>
        </aside>
    </article>
</main>
