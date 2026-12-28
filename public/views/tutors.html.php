<main class="tutors-page">
    <nav aria-label="<?= $this->e($this->t('tutors.breadcrumb_aria')) ?>">
        <ol>
            <li><a href="/"><?= $this->e($this->t('tutors.breadcrumb_home')) ?></a></li>
            <li aria-current="page"><?= $this->e($this->t('tutors.breadcrumb')) ?></li>
        </ol>
    </nav>

    <header class="page-header">
        <h1><?= $this->e($this->t('tutors.title')) ?></h1>
        <p><?= $this->e($this->plural('tutors.count', (int) $resultCount)) ?></p>
    </header>

    <form class="filters" action="/tutors" method="get">
        <div class="field">
            <label for="filter-level"><?= $this->e($this->t('tutors.filter.level')) ?></label>
            <select id="filter-level" name="level">
                <option value=""><?= $this->e($this->t('tutors.filter.any_level')) ?></option>
                <?php foreach ($levels as $level): ?>
                    <option value="<?= $this->e($level) ?>" <?= $filters['level'] === $level ? 'selected' : '' ?>>
                        <?= $this->e($this->d($level)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="filter-topic"><?= $this->e($this->t('tutors.filter.topic')) ?></label>
            <select id="filter-topic" name="topic">
                <option value=""><?= $this->e($this->t('tutors.filter.any_topic')) ?></option>
                <?php foreach ($topics as $topic): ?>
                    <option value="<?= $this->e($topic) ?>" <?= $filters['topic'] === $topic ? 'selected' : '' ?>>
                        <?= $this->e($this->d($topic)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit"><?= $this->e($this->t('tutors.filter.submit')) ?></button>
        <a href="/tutors"><?= $this->e($this->t('tutors.filter.clear')) ?></a>
    </form>

    <?php if ($filters['level'] !== '' || $filters['topic'] !== ''): ?>
        <ul class="active-filters" aria-label="<?= $this->e($this->t('tutors.active_aria')) ?>">
            <?php if ($filters['level'] !== ''): ?>
                <li>
                    <?= $this->e($this->d($filters['level'])) ?>
                    <a href="/tutors?<?= $this->e(http_build_query(['topic' => $filters['topic']])) ?>"
                       aria-label="<?= $this->e($this->t('tutors.remove_level')) ?>">×</a>
                </li>
            <?php endif; ?>

            <?php if ($filters['topic'] !== ''): ?>
                <li>
                    <?= $this->e($this->d($filters['topic'])) ?>
                    <a href="/tutors?<?= $this->e(http_build_query(['level' => $filters['level']])) ?>"
                       aria-label="<?= $this->e($this->t('tutors.remove_topic')) ?>">×</a>
                </li>
            <?php endif; ?>

            <li><a href="/tutors"><?= $this->e($this->t('tutors.clear_filters')) ?></a></li>
        </ul>
    <?php endif; ?>

    <p class="results-count"><strong><?= $this->e($this->plural('tutors.results', (int) $resultCount)) ?></strong></p>

    <?php if ($tutors === []): ?>
        <section aria-labelledby="empty-title">
            <h2 id="empty-title"><?= $this->e($this->t('tutors.empty_title')) ?></h2>
            <p><?= $this->e($this->t('tutors.empty_text')) ?></p>
            <a class="button button--primary" href="/tutors"><?= $this->e($this->t('tutors.clear_filters')) ?></a>
        </section>
    <?php else: ?>
        <h2 class="visually-hidden"><?= $this->e($this->t('tutors.list_aria')) ?></h2>
        <ul class="tutor-grid">
            <?php foreach ($tutors as $tutor): ?>
                <li>
                    <?php require __DIR__ . '/partials/tutor-card.html.php'; ?>
                </li>
            <?php endforeach; ?>
        </ul>

        <p>
            <button type="button"><?= $this->e($this->t('tutors.show_more')) ?></button>
        </p>
        <p><?= $this->e($this->t('tutors.reviews_note')) ?></p>
    <?php endif; ?>
</main>
