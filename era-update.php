<?php
require_once __DIR__ . '/includes/app.php';
art_require_admin();

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    art_error(405, 'Method not allowed', 'Use the update era form.');
}
$name = isset($_GET['name']) && is_string($_GET['name']) ? trim($_GET['name']) : '';
if ($name === '' || mb_strlen($name) > 255) art_error(400, 'Choose an era', 'Use the Update link beside an era.');

$db = art_db();
$stmt = $db->prepare('SELECT EraName, EraYears FROM Eras WHERE EraName = ?');
$stmt->bind_param('s', $name);
$stmt->execute();
$era = $stmt->get_result()->fetch_assoc();
if (!$era) art_error(404, 'Era not found', 'This era may have been removed.');

$updatedName = $era['EraName'];
$years = $era['EraYears'] ?? '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    art_csrf();
    $updatedName = art_post('name');
    if ($updatedName === '' || mb_strlen($updatedName) > 255) $errors[] = 'Enter an era name of 1–255 characters.';
    $years = art_post('years');
    if ($years === '' || mb_strlen($years) > 255) $errors[] = 'Enter era years of 1–255 characters.';
    if (!$errors && $updatedName !== $name) {
        $check = $db->prepare('SELECT EraName FROM Eras WHERE EraName = ? AND EraName <> ?');
        $check->bind_param('ss', $updatedName, $name);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) $errors[] = 'An era with this name already exists.';
    }
    if (!$errors) {
        $stmt = $db->prepare('UPDATE Eras SET EraName = ?, EraYears = ? WHERE EraName = ?');
        $stmt->bind_param('sss', $updatedName, $years, $name);
        $stmt->execute();
        $_SESSION['flash'] = 'Era updated.';
        header('Location: era-detail.php?name=' . rawurlencode($updatedName), true, 303);
        exit;
    }
    http_response_code(422);
}
art_header('Update era');
?>
<?php if ($errors): ?><div class="error" role="alert"><ul>
    <?php foreach ($errors as $error): ?><li><?= art_h($error) ?></li><?php endforeach; ?>
</ul></div><?php endif; ?>
<form method="post" action="era-update.php?name=<?= rawurlencode($name) ?>">
    <input type="hidden" name="csrf" value="<?= art_h(art_token()) ?>">
    <p><label>Era name: <input name="name" maxlength="255" required value="<?= art_h($updatedName) ?>"></label></p>
    <p><label>Era years: <input name="years" maxlength="255" required value="<?= art_h($years) ?>"></label></p>
    <button type="submit">Update era</button> <a href="era-detail.php?name=<?= rawurlencode($name) ?>">Cancel</a>
</form>
<?php art_footer(); ?>
