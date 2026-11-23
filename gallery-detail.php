<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/pagination.php';
art_require_login();
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    art_error(405, 'Method not allowed', 'Choose a gallery from the Galleries page.');
}
$id = art_id($_GET['id'] ?? null);
if (!$id) art_error(400, 'Choose a gallery', 'Choose a gallery from the Galleries page.');
$stmt = art_db()->prepare('SELECT GalleryID, GalleryName, GalleryNativeName, GalleryCity, GalleryCountry,
    Latitude, Longitude, GalleryWebSite FROM Galleries WHERE GalleryID = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$gallery = $stmt->get_result()->fetch_assoc();
if (!$gallery) art_error(404, 'Gallery not found', 'This gallery may have been removed.');
[$paintings, $pagination] = art_paginate(art_db(), 'SELECT p.PaintingID, p.ArtistID, p.Title, p.ImageFileName, p.YearOfWork, a.FirstName, a.LastName
    FROM Paintings p LEFT JOIN Artists a ON a.ArtistID = p.ArtistID
    WHERE p.GalleryID = ? ORDER BY p.Title, p.PaintingID', 'i', [$id]);
$website = (string) ($gallery['GalleryWebSite'] ?? '');
$safeWebsite = filter_var($website, FILTER_VALIDATE_URL)
    && in_array(strtolower(parse_url($website, PHP_URL_SCHEME) ?: ''), ['http', 'https'], true);
art_header($gallery['GalleryName']);
?>
<a class="detail-back" href="galleries.php">Back to Galleries</a>
<section class="taxonomy-overview" aria-labelledby="gallery-heading">
    <div>
        <p class="eyebrow">Gallery</p>
        <h2 id="gallery-heading">About this gallery</h2>
        <?php if ($gallery['GalleryNativeName']): ?><p class="gallery-native-name"><?= art_h($gallery['GalleryNativeName']) ?></p><?php endif; ?>
        <?php $location = implode(', ', array_filter([$gallery['GalleryCity'], $gallery['GalleryCountry']])); ?>
        <?php if ($location !== ''): ?><p class="gallery-location"><?= art_h($location) ?></p><?php endif; ?>
        <p class="taxonomy-description">Explore the paintings in our collection associated with this gallery. Select a work below to discover its artist and details.</p>
        <?php if ($safeWebsite): ?><p class="gallery-website"><a class="text-link" href="<?= art_h($website) ?>">Visit the gallery website</a></p><?php endif; ?>
    </div>
    <aside class="taxonomy-facts" aria-label="Gallery information">
        <dl>
            <dt>Works in the collection</dt><dd><?= number_format($pagination['total']) ?></dd>
            <?php if ($gallery['GalleryCity']): ?><dt>City</dt><dd><?= art_h($gallery['GalleryCity']) ?></dd><?php endif; ?>
            <?php if ($gallery['GalleryCountry']): ?><dt>Country</dt><dd><?= art_h($gallery['GalleryCountry']) ?></dd><?php endif; ?>
            <?php if ($gallery['Latitude'] !== null && $gallery['Longitude'] !== null): ?>
                <dt>Coordinates</dt><dd><?= art_h($gallery['Latitude']) ?>, <?= art_h($gallery['Longitude']) ?></dd>
            <?php endif; ?>
            <dt>Gallery ID</dt><dd><?= $id ?></dd>
        </dl>
        <?php if (art_is_admin()): ?><div class="detail-actions"><a href="gallery-update.php?id=<?= $id ?>">Update gallery</a></div><a class="danger-link" href="gallery-delete.php?id=<?= $id ?>">Delete gallery</a><?php endif; ?>
    </aside>
</section>
<section class="related-works" aria-labelledby="works-heading">
    <div class="results-heading"><h2 id="works-heading">Paintings in this gallery</h2><?php art_page_summary($pagination, 'works'); ?></div>
    <?php if ($paintings): ?>
        <?php require __DIR__ . '/includes/related-paintings.php'; ?>
    <?php else: ?><div class="empty-results"><p>No paintings are linked to this gallery.</p></div><?php endif; ?>
    <?php art_page_links($pagination); ?>
</section>
<?php art_footer(); ?>
