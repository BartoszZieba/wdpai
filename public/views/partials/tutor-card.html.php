<article class="tutor-card">
    <header class="tutor-card__header">
        <p class="avatar avatar--online" aria-hidden="true"><?= $this->e($tutor->initials) ?></p>
        <div>
            <h3>
                <a href="/tutors/<?= $tutor->id ?>"><?= $this->e($tutor->name) ?></a>
            </h3>
            <p><?= $this->e($this->d($tutor->headline)) ?></p>
            <p>
                <span aria-hidden="true">★</span>
                <?= $this->e((string) $tutor->rating) ?>
                (<?= $this->e($tutor->reviewsLabel()) ?>)
            </p>
        </div>
    </header>

    <p class="tutor-card__level"><?= $this->e($this->d($tutor->level)) ?></p>

    <ul class="tag-list">
        <?php foreach ($tutor->topics as $topic): ?>
            <li><?= $this->e($this->d($topic)) ?></li>
        <?php endforeach; ?>
    </ul>

    <p class="tutor-card__price"><?= $this->e($this->t('common.price_hour', ['price' => $tutor->price])) ?></p>
    <p><?= $this->e($this->t('tutor_card.next_slot')) ?> <time><?= $this->e($this->d($tutor->nextSlot)) ?></time></p>

    <a href="/tutors/<?= $tutor->id ?>"><?= $this->e($this->t('tutor_card.view_profile')) ?></a>
</article>
