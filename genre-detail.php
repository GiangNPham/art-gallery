<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/pagination.php';
art_require_login();
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    art_error(405, 'Method not allowed', 'Choose a genre from the Painting genres page.');
}
$id = art_id($_GET['id'] ?? null);
if (!$id) art_error(400, 'Choose a genre', 'Choose a genre from the Painting genres page.');
$stmt = art_db()->prepare('SELECT GenreID, GenreName, Description, Link FROM Genres WHERE GenreID = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$genre = $stmt->get_result()->fetch_assoc();
if (!$genre) art_error(404, 'Genre not found', 'This genre may have been removed.');
[$paintings, $pagination] = art_paginate(art_db(), 'SELECT DISTINCT p.PaintingID, p.ArtistID, p.Title, p.ImageFileName, p.YearOfWork, a.FirstName, a.LastName FROM PaintingGenres pg
    INNER JOIN Paintings p ON p.PaintingID = pg.PaintingID LEFT JOIN Artists a ON a.ArtistID = p.ArtistID WHERE pg.GenreID = ? ORDER BY p.Title, p.PaintingID', 'i', [$id]);
$link = $genre['Link'] ?? '';
$safeLink = filter_var($link, FILTER_VALIDATE_URL)
    && in_array(strtolower(parse_url($link, PHP_URL_SCHEME) ?: ''), ['http', 'https'], true);
art_header(art_label($genre['GenreName']));
?>
<a class="detail-back" href="painting-genres.php">Back to Painting genres</a>
<section class="taxonomy-overview" aria-labelledby="about-heading">
    <div><p class="eyebrow">Genre</p><h2 id="about-heading">About this genre</h2>
    <p class="taxonomy-description"><?= nl2br(art_h(art_text($genre['Description'] ?? ''))) ?: 'No description provided.' ?></p></div>
    <aside class="taxonomy-facts" aria-label="Genre information">
        <dl><dt>Genre ID</dt><dd><?= (int) $genre['GenreID'] ?></dd>
        <dt>Works in this genre</dt><dd><?= number_format($pagination['total']) ?></dd>
        <dt>Reference</dt><dd><?php if ($safeLink): ?><a href="<?= art_h($link) ?>">Read more about this genre</a><?php else: ?>No reference link available.<?php endif; ?></dd></dl>
        <?php if (art_is_admin()): ?><div class="detail-actions"><a href="genre-update.php?id=<?= $id ?>">Update genre</a></div><a class="danger-link" href="genre-delete.php?id=<?= $id ?>">Delete genre</a><?php endif; ?>
    </aside>
</section>
<section class="related-works" aria-labelledby="works-heading">
    <div class="results-heading"><h2 id="works-heading">Paintings in this genre</h2><?php art_page_summary($pagination, 'works'); ?></div>
    <?php if ($paintings): ?>
    <?php require __DIR__ . '/includes/related-paintings.php'; ?>
    <?php else: ?><div class="empty-results"><p>No paintings are linked to this genre.</p></div><?php endif; ?>
<?php art_page_links($pagination); ?>
</section>
<?php art_footer(); ?>
