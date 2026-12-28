<footer class="site-footer">
    <section aria-labelledby="footer-brand">
        <h2 id="footer-brand">MaturaKorki</h2>
        <p><?= $this->e($this->t('footer.about')) ?></p>
    </section>

    <nav aria-label="<?= $this->e($this->t('footer.for_students')) ?>">
        <h3><?= $this->e($this->t('footer.students')) ?></h3>
        <ul>
            <li><a href="/tutors"><?= $this->e($this->t('footer.find_tutor')) ?></a></li>
            <li><a href="/#jak-to-dziala"><?= $this->e($this->t('footer.how')) ?></a></li>
            <li><a href="/tutors"><?= $this->e($this->t('footer.reviews')) ?></a></li>
        </ul>
    </nav>

    <nav aria-label="<?= $this->e($this->t('footer.for_tutors')) ?>">
        <h3><?= $this->e($this->t('footer.tutors')) ?></h3>
        <ul>
            <li><a href="/register?role=tutor"><?= $this->e($this->t('footer.become_tutor')) ?></a></li>
            <li><a href="#"><?= $this->e($this->t('footer.rules')) ?></a></li>
        </ul>
    </nav>

    <section aria-labelledby="footer-contact">
        <h3 id="footer-contact"><?= $this->e($this->t('footer.contact')) ?></h3>
        <p><a href="mailto:kontakt@maturakorki.pl">kontakt@maturakorki.pl</a></p>
        <ul>
            <li><a href="#"><?= $this->e($this->t('footer.terms')) ?></a></li>
            <li><a href="#"><?= $this->e($this->t('footer.privacy')) ?></a></li>
        </ul>
    </section>

    <p class="site-footer__legal">
        <small><?= $this->e($this->t('footer.legal')) ?></small>
    </p>
</footer>
