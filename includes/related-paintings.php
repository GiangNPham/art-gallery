<div class="artwork-grid">
    <?php foreach ($paintings as $painting): ?>
    <article class="artwork-card" data-painting-id="<?= (int) $painting['PaintingID'] ?>">
        <a class="artwork-link" href="art-detail.php?id=<?= (int) $painting['PaintingID'] ?>">
            <div class="artwork-image"><img src="<?= art_h(art_image($painting['ImageFileName'])) ?>" alt="<?= art_h($painting['Title']) ?>" width="320" height="320" loading="lazy"></div>
            <h3><?= art_h($painting['Title']) ?></h3>
        </a>
        <p class="artwork-artist"><?= art_artist_link($painting) ?></p>
        <?php if ((int) $painting['YearOfWork']): ?><p class="artwork-year"><?= (int) $painting['YearOfWork'] ?></p><?php endif; ?>
    </article>
    <?php endforeach; ?>
</div>
