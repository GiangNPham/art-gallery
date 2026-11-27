<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/pagination.php';
art_require_login();

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    art_error(405, 'Method not allowed', 'Choose an artist from the Artists page.');
}
$id = art_id($_GET['id'] ?? null);
if (!$id) art_error(400, 'Choose an artist', 'Choose a valid artist from the Artists page.');

$db = art_db();
$stmt = $db->prepare('SELECT ArtistID, FirstName, LastName, Nationality, YearOfBirth, YearOfDeath,
    Details, ArtistLink FROM Artists WHERE ArtistID = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$artist = $stmt->get_result()->fetch_assoc();
if (!$artist) art_error(404, 'Artist not found', 'This artist may have been removed.');

[$paintings, $pagination] = art_paginate($db, 'SELECT p.PaintingID, p.ArtistID, p.Title,
    p.ImageFileName, p.YearOfWork, a.FirstName, a.LastName
    FROM Paintings p INNER JOIN Artists a ON a.ArtistID = p.ArtistID
    WHERE p.ArtistID = ? ORDER BY p.Title, p.PaintingID', 'i', [$id]);
$name = art_artist($artist);
$biography = trim(art_text($artist['Details'] ?? ''));
$reference = trim((string) ($artist['ArtistLink'] ?? ''));
$nationality = trim((string) ($artist['Nationality'] ?? ''));

art_header($name);
?>
<nav class="breadcrumbs" aria-label="Breadcrumb">
    <a href="art-main.php">Home</a><span aria-hidden="true"> / </span>
    <a href="artists.php">Artists</a><span aria-hidden="true"> / </span>
    <span aria-current="page"><?= art_h($name) ?></span>
</nav>
<section class="taxonomy-overview artist-profile" aria-labelledby="profile-heading">
    <div>
        <p class="eyebrow">Artist profile</p>
        <h2 id="profile-heading">About <?= art_h($name) ?></h2>
        <?php if ($nationality !== '' || (int) $artist['YearOfBirth'] > 0 || (int) $artist['YearOfDeath'] > 0): ?>
        <dl class="artist-metadata">
            <?php if ($nationality !== ''): ?><dt>Nationality</dt><dd><?= art_h($nationality) ?></dd><?php endif; ?>
            <?php if ((int) $artist['YearOfBirth'] > 0): ?><dt>Born</dt><dd><?= (int) $artist['YearOfBirth'] ?></dd><?php endif; ?>
            <?php if ((int) $artist['YearOfDeath'] > 0): ?><dt>Died</dt><dd><?= (int) $artist['YearOfDeath'] ?></dd><?php endif; ?>
        </dl>
        <?php endif; ?>
        <h3>Biography</h3>
        <?php if ($biography !== ''): ?>
            <p class="artist-biography"><?= nl2br(art_h($biography)) ?></p>
        <?php else: ?><p>A biography is not available for this artist.</p><?php endif; ?>
        <?php if (art_http_link($reference)): ?>
            <p class="artist-reference"><a class="text-link" href="<?= art_h($reference) ?>">Read the artist reference</a></p>
        <?php endif; ?>
    </div>
    <aside class="taxonomy-facts" aria-label="Artist collection information">
        <dl><dt>Works in the collection</dt><dd><?= number_format($pagination['total']) ?></dd></dl>
        <p class="artist-gallery-link"><a href="art-main.php?id=<?= $id ?>">View gallery filtered by <?= art_h($name) ?></a></p>
        <?php if (art_is_admin()): ?>
            <div class="detail-actions"><a href="artist-update.php?id=<?= $id ?>">Update artist</a></div>
            <a class="danger-link" href="artist-delete.php?id=<?= $id ?>">Delete artist</a>
        <?php endif; ?>
    </aside>
</section>
<section class="related-works" aria-labelledby="works-heading">
    <div class="results-heading"><h2 id="works-heading">Works in the Collection</h2><?php art_page_summary($pagination, 'works'); ?></div>
    <?php if ($paintings): ?>
        <?php require __DIR__ . '/includes/related-paintings.php'; ?>
    <?php else: ?><div class="empty-results"><p>No paintings are linked to this artist.</p></div><?php endif; ?>
    <?php art_page_links($pagination); ?>
</section>
<?php art_footer(); ?>
