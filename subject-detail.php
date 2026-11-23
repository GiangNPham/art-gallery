<?php
require_once __DIR__ . '/includes/painting-subjects.php';
require_once __DIR__ . '/includes/pagination.php';
art_require_login();
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    art_error(405, 'Method not allowed', 'Choose a subject from Subjects.');
}
$id = art_id($_GET['id'] ?? null);
if (!$id) art_error(400, 'Choose a subject', 'Choose a subject from Subjects.');
$db = art_db();
if (!art_subjects_have_ids($db)) art_error(503, 'Subjects setup required', 'Follow the Subjects setup instructions in README.md.');
$stmt = $db->prepare('SELECT SubjectID, SubjectName FROM Subjects WHERE SubjectID = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$subject = $stmt->get_result()->fetch_assoc();
if (!$subject) art_error(404, 'Subject not found', 'This subject may have been removed.');
[$paintings, $pagination] = art_paginate($db, 'SELECT DISTINCT p.PaintingID, p.ArtistID, p.Title, p.ImageFileName, p.YearOfWork, a.FirstName, a.LastName FROM PaintingSubjects ps
    INNER JOIN Paintings p ON p.PaintingID = ps.PaintingID LEFT JOIN Artists a ON a.ArtistID = p.ArtistID WHERE ps.SubjectID = ? ORDER BY p.Title, p.PaintingID', 'i', [$id]);
art_header(art_label($subject['SubjectName']));
?>
<a class="detail-back" href="subjects.php">Back to Subjects</a>
<section class="taxonomy-overview" aria-labelledby="about-heading">
    <div><p class="eyebrow">Subject</p><h2 id="about-heading">Explore this subject</h2>
    <p class="taxonomy-description">Discover works in the collection linked to <?= art_h(art_label($subject['SubjectName'])) ?>. Select a painting to explore its details.</p></div>
    <aside class="taxonomy-facts" aria-label="Subject information">
        <dl><dt>Subject ID</dt><dd><?= (int) $subject['SubjectID'] ?></dd>
        <dt>Works with this subject</dt><dd><?= number_format($pagination['total']) ?></dd></dl>
        <?php if (art_is_admin()): ?><div class="detail-actions"><a href="subject-update.php?id=<?= $id ?>">Update subject</a></div><a class="danger-link" href="subject-delete.php?id=<?= $id ?>">Delete subject</a><?php endif; ?>
    </aside>
</section>
<section class="related-works" aria-labelledby="works-heading">
    <div class="results-heading"><h2 id="works-heading">Paintings in this subject</h2><?php art_page_summary($pagination, 'works'); ?></div>
    <?php if ($paintings): ?>
    <?php require __DIR__ . '/includes/related-paintings.php'; ?>
    <?php else: ?><div class="empty-results"><p>No paintings are linked to this subject.</p></div><?php endif; ?>
<?php art_page_links($pagination); ?>
</section>
<?php art_footer(); ?>
