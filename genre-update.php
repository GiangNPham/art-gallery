<?php
require_once __DIR__ . '/includes/app.php';
art_require_admin();
$id = art_id($_GET['id'] ?? null);
if (!$id) art_error(400, 'Choose a genre', 'Use the Update link beside a genre.');
$db = art_db();
$stmt = $db->prepare('SELECT GenreName, Description, Link FROM Genres WHERE GenreID = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$genre = $stmt->get_result()->fetch_assoc();
if (!$genre) art_error(404, 'Genre not found', 'This genre may have been removed.');
$name = art_label($genre['GenreName']);
$description = $genre['Description'] ?? '';
$link = $genre['Link'] ?? '';
$errors = [];
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    art_error(405, 'Method not allowed', 'Use the update genre form.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    art_csrf();
    $name = art_label(art_post('name'));
    $description = art_post('description');
    $link = art_post('link');
    if ($link !== '' && (mb_strlen($link) > 255 || !filter_var($link, FILTER_VALIDATE_URL)
        || !in_array(strtolower(parse_url($link, PHP_URL_SCHEME) ?: ''), ['http', 'https'], true))) {
        $errors[] = 'Enter a valid HTTP or HTTPS link of no more than 255 characters.';
    }
    if ($name === '' || mb_strlen($name) > 50) $errors[] = 'Enter a genre name of 1–50 characters.';
    if (mb_strlen($description) > 10000) $errors[] = 'Use no more than 10,000 characters for the description.';
    if (!$errors) {
        try {
            $stmt = $db->prepare('UPDATE Genres SET GenreName = ?, Description = ?, Link = ? WHERE GenreID = ?');
            $stmt->bind_param('sssi', $name, $description, $link, $id);
            $stmt->execute();
            $_SESSION['flash'] = 'Genre updated.';
            header('Location: genre-detail.php?id=' . $id, true, 303);
            exit;
        } catch (mysqli_sql_exception $exception) {
            if ($exception->getCode() !== 1062) throw $exception;
            $errors[] = 'A genre with this name already exists. Choose another name.';
        }
    }
    http_response_code(422);
}
art_header('Update genre');
?>
<?php if ($errors): ?><div class="error" role="alert"><ul>
    <?php foreach ($errors as $error): ?><li><?= art_h($error) ?></li><?php endforeach; ?>
</ul></div><?php endif; ?>
<form method="post" action="genre-update.php?id=<?= $id ?>">
    <input type="hidden" name="csrf" value="<?= art_h(art_token()) ?>">
    <p><label>Genre name: <input name="name" maxlength="50" required value="<?= art_h($name) ?>"></label></p>
    <p><label>Description (optional):<br><textarea name="description" rows="6" cols="60" maxlength="10000"><?= art_h($description) ?></textarea></label></p>
    <p><label>Reference link (optional): <input type="url" name="link" maxlength="255" value="<?= art_h($link) ?>" placeholder="https://example.com"></label></p>
    <button type="submit">Save changes</button> <a href="genre-detail.php?id=<?= $id ?>">Cancel</a>
</form>
<?php art_footer(); ?>
