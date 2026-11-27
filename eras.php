<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/pagination.php';
art_require_login();

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    art_error(405, 'Method not allowed', 'Open eras from the navigation link.');
}

[$search, $searchValue] = art_list_search();
[$eras, $pagination] = art_paginate(art_db(), 'SELECT EraName, EraYears FROM Eras WHERE EraName LIKE ? ESCAPE \'!\' ORDER BY EraName', 's', [$searchValue]);
art_header('Eras');
?>
<?php if (art_is_admin()): ?><p><a href="era-add.php">ADD era</a></p><?php endif; ?>
<form data-live-search class="filters" method="get" action="eras.php">
    <?php art_search_control($search); ?>
    <button type="submit">Search</button>
</form>
<div id="list-results" aria-live="polite">
<?php art_page_summary($pagination, 'eras'); ?>
<div class="table-scroll" role="region" aria-label="Collection table" tabindex="0">
<table>
    <thead><tr><th>Name</th><th>Years</th><?php if (art_is_admin()): ?><th>Update</th><th>Delete</th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($eras as $era): ?>
        <tr>
            <td><a href="era-detail.php?name=<?= rawurlencode($era['EraName']) ?>"><?= art_h($era['EraName']) ?></a></td>
            <td><?= art_h($era['EraYears']) ?></td>
            <?php if (art_is_admin()): ?><td><a href="era-update.php?name=<?= rawurlencode($era['EraName']) ?>">Update</a></td><?php endif; ?>
            <?php if (art_is_admin()): ?><td><a href="era-delete.php?name=<?= rawurlencode($era['EraName']) ?>&amp;return=<?= rawurlencode(art_current_list()) ?>">Delete</a></td><?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php if (!count($eras)): ?><p>No eras found.</p><?php endif; ?>
<?php art_page_links($pagination); ?>
</div>
<script src="assets/list-search.js" defer></script>
<?php art_footer(); ?>
