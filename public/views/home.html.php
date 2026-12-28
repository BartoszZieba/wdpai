<?php $heroTutor = $featuredTutors[0] ?? null; ?>

<main class="home">
    <section class="hero" aria-labelledby="hero-title">
        <div class="hero__content">
        <p class="eyebrow"><?= $this->e($this->t('home.eyebrow')) ?></p>
        <h1 id="hero-title"><?= $this->e($this->t('home.title')) ?></h1>
        <p class="hero__lead">
            <?= $this->e($this->t('home.lead')) ?>
        </p>

        <form class="search-form" action="/tutors" method="get">
            <div class="field">
                <label for="level"><?= $this->e($this->t('home.search.level')) ?></label>
                <select id="level" name="level">
                    <option value=""><?= $this->e($this->t('home.search.level_any')) ?></option>
                    <?php foreach ($levels as $level): ?>
                        <option value="<?= $this->e($level) ?>"><?= $this->e($this->d($level)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="topic"><?= $this->e($this->t('home.search.topic')) ?></label>
                <select id="topic" name="topic">
                    <option value=""><?= $this->e($this->t('home.search.topic_any')) ?></option>
                    <?php foreach ($topics as $topic): ?>
                        <option value="<?= $this->e($topic) ?>"><?= $this->e($this->d($topic)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit">
                <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="18" height="18">
                    <circle cx="11" cy="11" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/>
                    <path d="m16 16 4 4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
                <?= $this->e($this->t('home.search.submit')) ?>
            </button>
        </form>

        <p class="hero__note"><?= $this->e($this->t('home.note')) ?></p>
        </div>

        <?php if ($heroTutor !== null): ?>
            <div class="hero-card" role="group" aria-label="<?= $this->e($this->t('home.hero_aria')) ?>">
                <div class="hero-card__top">
                    <p class="avatar avatar--online" aria-hidden="true"><?= $this->e($heroTutor->initials) ?></p>
                    <div class="hero-card__identity">
                        <p class="hero-card__name">
                            <a href="/tutors/<?= $heroTutor->id ?>"><?= $this->e($heroTutor->name) ?></a>
                        </p>
                        <p class="hero-card__meta">
                            <?= $this->e($this->d($heroTutor->level)) ?> · <?= $this->e($this->t('common.price_hour', ['price' => $heroTutor->price])) ?>
                        </p>
                    </div>
                    <p class="rating">
                        <span aria-hidden="true">★</span>
                        <?= $this->e((string) $heroTutor->rating) ?>
                    </p>
                </div>

                <p class="hero-card__topic"><?= $this->e($this->d($heroTutor->topics[0] ?? '')) ?></p>

                <ul class="hero-card__slots" aria-label="<?= $this->e($this->t('home.hero_slots_aria')) ?>">
                    <?php foreach (array_slice($heroTutor->slots, 0, 2) as $slot): ?>
                        <li><?= $this->e($this->d($slot)) ?></li>
                    <?php endforeach; ?>
                </ul>

                <a class="hero-card__link" href="/tutors/<?= $heroTutor->id ?>">
                    <?= $this->e($this->t('home.hero_view_profile')) ?> <span aria-hidden="true">→</span>
                </a>
            </div>
        <?php endif; ?>
    </section>

    <section class="trust" aria-label="<?= $this->e($this->t('home.trust_aria')) ?>">
        <ul>
            <li>
                <h2><?= $this->e($this->t('home.trust.1.title')) ?></h2>
                <p><?= $this->e($this->t('home.trust.1.text')) ?></p>
            </li>
            <li>
                <h2><?= $this->e($this->t('home.trust.2.title')) ?></h2>
                <p><?= $this->e($this->t('home.trust.2.text')) ?></p>
            </li>
            <li>
                <h2><?= $this->e($this->t('home.trust.3.title')) ?></h2>
                <p><?= $this->e($this->t('home.trust.3.text')) ?></p>
            </li>
        </ul>
    </section>

    <section id="jak-to-dziala" class="how" aria-labelledby="how-title">
        <p class="eyebrow"><?= $this->e($this->t('home.how.eyebrow')) ?></p>
        <h2 id="how-title"><?= $this->e($this->t('home.how.title')) ?></h2>

        <ol>
            <li>
                <h3><?= $this->e($this->t('home.how.1.title')) ?></h3>
                <p><?= $this->e($this->t('home.how.1.text')) ?></p>
            </li>
            <li>
                <h3><?= $this->e($this->t('home.how.2.title')) ?></h3>
                <p><?= $this->e($this->t('home.how.2.text')) ?></p>
            </li>
            <li>
                <h3><?= $this->e($this->t('home.how.3.title')) ?></h3>
                <p><?= $this->e($this->t('home.how.3.text')) ?></p>
            </li>
        </ol>
    </section>

    <section class="featured" aria-labelledby="featured-title">
        <h2 id="featured-title"><?= $this->e($this->t('home.featured.title')) ?></h2>
        <p><?= $this->e($this->t('home.featured.subtitle')) ?></p>

        <ul class="tutor-grid">
            <?php foreach ($featuredTutors as $tutor): ?>
                <li>
                    <?php require __DIR__ . '/partials/tutor-card.html.php'; ?>
                </li>
            <?php endforeach; ?>
        </ul>

        <a href="/tutors"><?= $this->e($this->t('home.featured.all')) ?></a>
    </section>

    <section class="benefits" aria-labelledby="benefits-title">
        <h2 id="benefits-title"><?= $this->e($this->t('home.benefits.title')) ?></h2>

        <ul>
            <li>
                <h3><?= $this->e($this->t('home.benefits.1.title')) ?></h3>
                <p><?= $this->e($this->t('home.benefits.1.text')) ?></p>
            </li>
            <li>
                <h3><?= $this->e($this->t('home.benefits.2.title')) ?></h3>
                <p><?= $this->e($this->t('home.benefits.2.text')) ?></p>
            </li>
            <li>
                <h3><?= $this->e($this->t('home.benefits.3.title')) ?></h3>
                <p><?= $this->e($this->t('home.benefits.3.text')) ?></p>
            </li>
        </ul>
    </section>

    <section id="dla-korepetytorow" class="tutor-cta" aria-labelledby="tutor-cta-title">
        <h2 id="tutor-cta-title"><?= $this->e($this->t('home.cta.title')) ?></h2>
        <p><?= $this->e($this->t('home.cta.text')) ?></p>
        <a class="button button--primary" href="/register?role=tutor"><?= $this->e($this->t('home.cta.button')) ?></a>
        <a href="#jak-to-dziala"><?= $this->e($this->t('home.cta.link')) ?></a>
    </section>
</main>
