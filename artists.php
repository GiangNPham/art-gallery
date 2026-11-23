<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/list-sort.php';
require_once __DIR__ . '/includes/pagination.php';
art_require_login();
$sortOptions = [
    'name' => ['Last name', 'a.LastName', 'a.FirstName'],
    'nationality' => ['Nationality', 'a.Nationality', 'a.LastName', 'a.FirstName'],
    'birth' => ['Birth year', 'a.YearOfBirth', 'a.LastName', 'a.FirstName'],
    'paintings' => ['Painting count', 'PaintingCount', 'a.LastName', 'a.FirstName'],
];
[$orderBy, $sortKey, $direction] = art_list_sort($sortOptions, 'a.ArtistID');
[$artists, $pagination] = art_paginate(art_db(), 'SELECT a.ArtistID, a.FirstName, a.LastName, a.Nationality,
    a.YearOfBirth, a.YearOfDeath, COUNT(p.PaintingID) AS PaintingCount
    FROM Artists a LEFT JOIN Paintings p ON p.ArtistID = a.ArtistID
    GROUP BY a.ArtistID, a.FirstName, a.LastName, a.Nationality, a.YearOfBirth, a.YearOfDeath
    ORDER BY ' . $orderBy);
art_header('Artists');
?>
<?php if (art_is_admin()): ?><p><a href="artist-add.php">ADD artist</a></p><?php endif; ?>
<form class="filters" method="get" action="artists.php">
    <?php art_sort_controls($sortOptions, $sortKey, $direction); ?>
    <button type="submit">Sort</button>
</form>
<?php art_page_summary($pagination, 'artists'); ?>
<div class="table-scroll" role="region" aria-label="Collection table" tabindex="0">
<table>
    <thead><tr><th>Name</th><th>Nationality</th><th>Born</th><th>Died</th><th>Paintings</th><?php if (art_is_admin()): ?><th>Update</th><th>Delete</th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($artists as $artist): ?>
        <tr data-artist-id="<?= (int) $artist['ArtistID'] ?>">
            <td><?= art_h(art_artist($artist)) ?></td>
            <td><?= art_h($artist['Nationality']) ?></td>
            <td><?= (int) $artist['YearOfBirth'] ?: '' ?></td>
            <td><?= (int) $artist['YearOfDeath'] ?: '' ?></td>
            <td><a href="art-main.php?id=<?= (int) $artist['ArtistID'] ?>"><?= (int) $artist['PaintingCount'] ?></a></td>
            <?php if (art_is_admin()): ?><td><a href="artist-update.php?id=<?= (int) $artist['ArtistID'] ?>">Update</a></td><?php endif; ?>
            <?php if (art_is_admin()): ?><td><a href="artist-delete.php?id=<?= (int) $artist['ArtistID'] ?>">Delete</a></td><?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php if (!count($artists)): ?><p>No artists found.</p><?php endif; ?>
<?php art_page_links($pagination); ?>
<?php art_footer(); ?>
