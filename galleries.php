<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/list-sort.php';
require_once __DIR__ . '/includes/pagination.php';
art_require_login();
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    art_error(405, 'Method not allowed', 'Open galleries from the navigation link.');
}
$sortOptions = [
    'name' => ['Gallery name', 'g.GalleryName'],
    'city' => ['City', 'g.GalleryCity', 'g.GalleryName'],
    'country' => ['Country', 'g.GalleryCountry', 'g.GalleryName'],
    'paintings' => ['Painting count', 'PaintingCount', 'g.GalleryName'],
];
[$orderBy, $sortKey, $direction] = art_list_sort($sortOptions, 'g.GalleryID');
[$search, $searchValue] = art_list_search();
[$galleries, $pagination] = art_paginate(art_db(), 'SELECT g.GalleryID, g.GalleryName, g.GalleryCity, g.GalleryCountry,
    COUNT(p.PaintingID) AS PaintingCount
    FROM Galleries g LEFT JOIN Paintings p ON p.GalleryID = g.GalleryID
    WHERE g.GalleryName LIKE ? ESCAPE \'!\'
    GROUP BY g.GalleryID, g.GalleryName, g.GalleryCity, g.GalleryCountry
    ORDER BY ' . $orderBy, 's', [$searchValue]);
art_header('Galleries');
?>
<?php if (art_is_admin()): ?><p><a href="gallery-add.php">ADD gallery</a></p><?php endif; ?>
<form data-live-search class="filters" method="get" action="galleries.php">
    <?php art_search_control($search); ?>
    <?php art_sort_controls($sortOptions, $sortKey, $direction); ?>
    <button type="submit">Search / Sort</button>
</form>
<div id="list-results" aria-live="polite">
<?php art_page_summary($pagination, 'galleries'); ?>
<div class="table-scroll" role="region" aria-label="Collection table" tabindex="0">
<table>
    <thead><tr><th>Name</th><th>City</th><th>Country</th><th>Paintings</th><?php if (art_is_admin()): ?><th>Update</th><th>Delete</th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($galleries as $gallery): ?>
        <tr data-gallery-id="<?= (int) $gallery['GalleryID'] ?>">
            <td><a href="gallery-detail.php?id=<?= (int) $gallery['GalleryID'] ?>"><?= art_h($gallery['GalleryName']) ?></a></td>
            <td><?= art_h($gallery['GalleryCity']) ?></td>
            <td><?= art_h($gallery['GalleryCountry']) ?></td>
            <td><a href="gallery-detail.php?id=<?= (int) $gallery['GalleryID'] ?>"><?= (int) $gallery['PaintingCount'] ?></a></td>
            <?php if (art_is_admin()): ?><td><a href="gallery-update.php?id=<?= (int) $gallery['GalleryID'] ?>">Update</a></td><td><a href="gallery-delete.php?id=<?= (int) $gallery['GalleryID'] ?>&amp;return=<?= rawurlencode(art_current_list()) ?>">Delete</a></td><?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php if (!count($galleries)): ?><p>No galleries found.</p><?php endif; ?>
<?php art_page_links($pagination); ?>
</div>
<script src="assets/list-search.js" defer></script>
<?php art_footer(); ?>
