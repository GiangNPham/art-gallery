<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/pagination.php';
art_require_login();
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    art_error(405, 'Method not allowed', 'Open Painting genres from the navigation link.');
}
[$paintings, $pagination] = art_paginate(art_db(), 'SELECT PaintingID, ImageFileName, Title FROM Paintings ORDER BY Title, PaintingID');
$paintingGenres = [];
$paintingIds = array_map('intval', array_column($paintings, 'PaintingID'));
if ($paintingIds) {
    $assignments = art_db()->query('SELECT DISTINCT pg.PaintingID, g.GenreID, g.GenreName
        FROM PaintingGenres pg INNER JOIN Genres g ON g.GenreID = pg.GenreID
        WHERE pg.PaintingID IN (' . implode(',', $paintingIds) . ')
        ORDER BY g.GenreName, g.GenreID');
    foreach ($assignments as $assignment) {
        $paintingGenres[(int) $assignment['PaintingID']][] = $assignment;
    }
}
art_header('Painting genres');
?>
<h2>Paintings and their genres</h2>
<?php art_page_summary($pagination, 'works'); ?>
<?php if (count($paintings)): ?>
<div class="table-scroll" role="region" aria-label="Painting genre results" tabindex="0">
<table>
    <thead><tr><th scope="col">Image</th><th scope="col">Title</th><th scope="col">Genres</th><?php if (art_is_admin()): ?><th>Update</th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($paintings as $painting): ?>
    <tr data-painting-id="<?= (int) $painting['PaintingID'] ?>">
        <td>
            <a href="art-detail.php?id=<?= (int) $painting['PaintingID'] ?>"><img src="<?= art_h(art_image($painting['ImageFileName'])) ?>" alt="<?= art_h($painting['Title']) ?>" width="80" height="80" loading="lazy"></a>
        </td>
        <td>
            <a href="art-detail.php?id=<?= (int) $painting['PaintingID'] ?>"><?= art_h($painting['Title']) ?></a>
        </td>
        <td>
        <?php $assignedGenres = $paintingGenres[(int) $painting['PaintingID']] ?? []; ?>
        <?php if ($assignedGenres): ?>
        <ul>
            <?php foreach ($assignedGenres as $assignedGenre): ?>
            <li><a href="genre-detail.php?id=<?= (int) $assignedGenre['GenreID'] ?>"><?= art_h(art_label($assignedGenre['GenreName'])) ?></a></li>
            <?php endforeach; ?>
        </ul>
        <?php else: ?><p>No genre assigned.</p><?php endif; ?>
        </td>
        <?php if (art_is_admin()): ?><td><a href="art-update.php?id=<?= (int) $painting['PaintingID'] ?>">Update genres</a></td><?php endif; ?>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php else: ?><p>No paintings found.</p><?php endif; ?>
<?php art_page_links($pagination); ?>
<?php art_footer(); ?>
