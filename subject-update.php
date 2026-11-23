<?php
require_once __DIR__ . '/includes/painting-subjects.php';
art_require_admin();
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    art_error(405, 'Method not allowed', 'Use the update subject form.');
}
$db = art_db();
if (!art_subjects_have_ids($db)) art_error(503, 'Subjects setup required', 'Follow the Subjects setup instructions in README.md.');
$id = art_id($_GET['id'] ?? null);
if (!$id) art_error(400, 'Choose a subject', 'Use the Update link beside a subject.');
$stmt = $db->prepare('SELECT SubjectName FROM Subjects WHERE SubjectID = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$subject = $stmt->get_result()->fetch_assoc();
if (!$subject) art_error(404, 'Subject not found', 'This subject may have been removed.');
$name = art_label($subject['SubjectName']);
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    art_csrf();
    $name = art_label(art_post('name'));
    if ($name === '' || mb_strlen($name) > 255) $errors[] = 'Enter a subject name of 1–255 characters.';
    if (!$errors) {
        $stmt = $db->prepare('SELECT SubjectID FROM Subjects WHERE SubjectName = ? AND SubjectID <> ? LIMIT 1');
        $stmt->bind_param('si', $name, $id);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc() && $name !== art_label($subject['SubjectName'])) $errors[] = 'A subject with this name already exists.';
        else {
            $stmt = $db->prepare('UPDATE Subjects SET SubjectName = ? WHERE SubjectID = ?');
            $stmt->bind_param('si', $name, $id);
            $stmt->execute();
            $_SESSION['flash'] = 'Subject updated.';
            header('Location: subject-detail.php?id=' . $id, true, 303);
            exit;
        }
    }
    http_response_code(422);
}
art_header('Update subject');
?>
<?php foreach ($errors as $error): ?><p class="error" role="alert"><?= art_h($error) ?></p><?php endforeach; ?>
<form method="post" action="subject-update.php?id=<?= $id ?>">
    <input type="hidden" name="csrf" value="<?= art_h(art_token()) ?>">
    <p><label>Subject name: <input name="name" maxlength="255" required value="<?= art_h($name) ?>"></label></p>
    <button type="submit">Save changes</button> <a href="subjects.php">Cancel</a>
</form>
<?php art_footer(); ?>
