<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/list-sort.php';
art_require_login();
$db = art_db();
$artist = isset($_GET['id']) && $_GET['id'] !== '' ? art_id($_GET['id']) : null;
if (isset($_GET['id']) && $_GET['id'] !== '' && !$artist) art_error(400, 'Invalid artist', 'Choose an artist from the list.');
$title = isset($_GET['title']) && is_string($_GET['title']) ? trim($_GET['title']) : '';
if (isset($_GET['title']) && (!is_string($_GET['title']) || mb_strlen($title) > 255)) {
    art_error(400, 'Invalid title', 'Enter a title of no more than 255 characters.');
}
$yearText = isset($_GET['year']) && is_string($_GET['year']) ? trim($_GET['year']) : '';
if ((isset($_GET['year']) && !is_string($_GET['year']))
    || ($yearText !== '' && !preg_match('/\A[1-9][0-9]{0,3}\z/', $yearText))
) {
    art_error(400, 'Invalid year', 'Enter a year between 1 and 9999.');
}
$year = $yearText === '' ? 0 : (int) $yearText;
$sortOptions = [
    'title' => ['Painting title', 'p.Title'],
    'artist' => ['Artist last name', 'a.LastName', 'a.FirstName', 'p.Title'],
    'year' => ['Year', 'p.YearOfWork', 'p.Title'],
];
[$orderBy, $sortKey, $direction] = art_list_sort($sortOptions, 'p.PaintingID');
$pageText = $_GET['page'] ?? '1';
if (!is_string($pageText) || !preg_match('/\A[1-9][0-9]{0,8}\z/', $pageText)) {
    art_error(400, 'Invalid page', 'Choose a valid page number.');
}
$page = (int) $pageText;
$pageSize = 20;
$artists = $db->query('SELECT ArtistID, FirstName, LastName FROM Artists ORDER BY LastName, FirstName')->fetch_all(MYSQLI_ASSOC);
$where = ' FROM Paintings p LEFT JOIN Artists a ON p.ArtistID = a.ArtistID
    WHERE (? = 0 OR p.ArtistID = ?)
      AND (? = \'\' OR p.Title LIKE CONCAT(\'%\', ?, \'%\'))
      AND (? = 0 OR p.YearOfWork = ?)';
$artistId = $artist ?? 0;
$countStmt = $db->prepare('SELECT COUNT(*) AS total' . $where);
$countStmt->bind_param('iissii', $artistId, $artistId, $title, $title, $year, $year);
$countStmt->execute();
$total = (int) $countStmt->get_result()->fetch_assoc()['total'];
$pageCount = max(1, (int) ceil($total / $pageSize));
if ($page > $pageCount) $page = $pageCount;
$offset = ($page - 1) * $pageSize;
$sql = 'SELECT p.PaintingID, p.ArtistID, p.ImageFileName, p.Title, p.YearOfWork, a.FirstName, a.LastName
    ' . $where . ' ORDER BY ' . $orderBy . ' LIMIT ? OFFSET ?';
$stmt = $db->prepare($sql);
$stmt->bind_param('iissiiii', $artistId, $artistId, $title, $title, $year, $year, $pageSize, $offset);
$stmt->execute();
$paintings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$pageUrl = static function (int $number) use ($artist, $title, $yearText, $sortKey, $direction): string {
    return 'art-main.php?' . http_build_query([
        'id' => $artist ?? '', 'title' => $title, 'year' => $yearText,
        'sort' => $sortKey, 'direction' => $direction, 'page' => $number,
    ]);
};

// Keep the carousel in sync with the filtered, sorted gallery page.
$featured = $paintings;


art_header('Art Collection');
?>

<section class="collection-intro" aria-label="About the collection">
    <p>Discover the collection through the artists, ideas, and moments that shaped it.</p>
    <p>Explore paintings across different eras and artistic traditions. Browse the works below, or use the filters to find an artist, a title, or a year.</p>
    <a class="text-link" href="collection-summary.php">Explore the collection summary</a>
</section>

<?php if ($featured): ?>
<link rel="stylesheet" href="assets/carousel.css">
<section class="carousel" aria-roledescription="carousel" aria-label="Featured paintings">
    <h2>From your results</h2>
    <div class="carousel-frame">
        <button type="button" class="carousel-btn carousel-prev" aria-label="Previous paintings">&#10094;</button>
        <div class="carousel-viewport">
            <ul class="carousel-track">
                <?php foreach ($featured as $item): ?>
                    <li class="carousel-item">
                        <a href="art-detail.php?id=<?= (int) $item['PaintingID'] ?>">
                            <img src="<?= art_h(art_image($item['ImageFileName'])) ?>" alt="<?= art_h($item['Title']) ?>" loading="lazy">
                            <span class="carousel-caption"><?= art_h($item['Title']) ?></span>
                        </a>
                        <small class="carousel-artist"><?= art_artist_link($item) ?></small>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <button type="button" class="carousel-btn carousel-next" aria-label="Next paintings">&#10095;</button>
    </div>
    <div class="carousel-controls"><button type="button" class="carousel-toggle" aria-pressed="false">Pause</button></div>
</section>
<script src="assets/carousel.js" defer></script>
<?php endif; ?>


<div class="collection-layout">
<aside class="collection-sidebar" aria-labelledby="filter-heading">
<h2 id="filter-heading">Filter by</h2>
<form class="filters collection-filters" method="get" action="art-main.php">
    <label for="artist">Artist:
        <select id="artist" name="id">
            <option value="">All artists</option>
            <?php foreach ($artists as $row): ?>
                <option value="<?= (int) $row['ArtistID'] ?>" <?= $artist === (int) $row['ArtistID'] ? 'selected' : '' ?>><?= art_h(art_artist($row)) ?></option>
            <?php endforeach; ?>
        </select></label>
    <div class="title-filter">
        <label for="title">Title:
            <input id="title" name="title" value="<?= art_h($title) ?>" maxlength="255" placeholder="Start typing a title" autocomplete="off" aria-autocomplete="list" aria-controls="title-suggestions" aria-expanded="false">
        </label>
        <ul id="title-suggestions" class="suggestions" role="listbox" aria-label="Painting title suggestions" hidden></ul>
    </div>
    <label for="year">Year: <input id="year" name="year" type="number" min="1" max="9999" value="<?= art_h($yearText) ?>" placeholder="All years"></label>
    <?php art_sort_controls($sortOptions, $sortKey, $direction); ?>
    <button type="submit">Apply filters</button><a href="art-main.php">Reset filters</a>
</form>
</aside>
<section class="collection-results" aria-label="Painting results">
<div class="results-heading"><h2>Works in the collection</h2>
<p>Showing <strong><?= $total ? number_format($offset + 1) . '–' . number_format($offset + count($paintings)) : '0' ?></strong> of <strong><?= number_format($total) ?></strong> works</p></div>
<div class="artwork-grid">
    <?php foreach ($paintings as $painting): ?>
    <article class="artwork-card" data-painting-id="<?= (int) $painting['PaintingID'] ?>">
        <a class="artwork-link" href="art-detail.php?id=<?= (int) $painting['PaintingID'] ?>">
            <div class="artwork-image"><img src="<?= art_h(art_image($painting['ImageFileName'])) ?>" alt="<?= art_h($painting['Title']) ?>" loading="lazy" width="320" height="320"></div>
            <h3><?= art_h($painting['Title']) ?></h3>
        </a>
        <p class="artwork-artist"><?= art_artist_link($painting) ?></p>
        <?php if ((int) $painting['YearOfWork']): ?><p class="artwork-year"><?= (int) $painting['YearOfWork'] ?></p><?php endif; ?>
        <?php if (art_is_admin()): ?>
        <div class="artwork-actions">
            <a href="art-update.php?id=<?= (int) $painting['PaintingID'] ?>">Update</a>
            <form method="get" action="art-delete.php"><input type="hidden" name="return" value="<?= art_h(art_current_list()) ?>"><input type="hidden" name="id" value="<?= (int) $painting['PaintingID'] ?>"><button type="submit">Delete</button></form>
        </div>
        <?php endif; ?>
    </article>
    <?php endforeach; ?>
</div>
<?php if (!$paintings): ?><div class="empty-results"><h3>No artworks found.</h3><p>Try another artist, title, or year.</p><a href="art-main.php">Reset filters</a></div><?php endif; ?>
<?php if ($pageCount > 1): ?>
<nav class="pagination" aria-label="Painting pages">
    <?php if ($page > 1): ?><a href="<?= art_h($pageUrl($page - 1)) ?>">Previous</a><?php endif; ?>
    <span>Page <?= $page ?> of <?= $pageCount ?></span>
    <?php if ($page < $pageCount): ?><a href="<?= art_h($pageUrl($page + 1)) ?>">Next</a><?php endif; ?>
</nav>
<?php endif; ?>
</section>
</div>
<script src="assets/title-suggestions.js" defer></script>
<?php art_footer(); ?>
