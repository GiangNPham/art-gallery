<?php
require_once __DIR__ . '/includes/painting-subjects.php';
art_require_admin();
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    art_error(405, 'Method not allowed', 'Use the update artwork form.');
}
$id = art_id($_GET['id'] ?? null);
if (!$id) art_error(400, 'Choose an artwork', 'Use the Update link beside an artwork.');
$db = art_db();
$painting = art_painting($id);
if (!$painting) art_error(404, 'Artwork not found', 'This artwork may have been removed.');
$artists = $db->query('SELECT ArtistID, FirstName, LastName FROM Artists ORDER BY LastName, FirstName')->fetch_all(MYSQLI_ASSOC);
$galleries = $db->query('SELECT GalleryID, GalleryName FROM Galleries ORDER BY GalleryName')->fetch_all(MYSQLI_ASSOC);
$genres = $db->query('SELECT GenreID, GenreName FROM Genres ORDER BY GenreName')->fetch_all(MYSQLI_ASSOC);
$subjects = art_subject_options($db);
$artistOptions = array_column($artists, null, 'ArtistID');
$galleryOptions = array_column($galleries, null, 'GalleryID');
$genreOptions = array_column($genres, null, 'GenreID');
$values = ['title' => $painting['Title'], 'year' => $painting['YearOfWork'] ?: '',
    'medium' => $painting['Medium'] ?? '', 'description' => $painting['Description'] ?? '',
    'excerpt' => $painting['Excerpt'] ?? '', 'wiki_link' => $painting['WikiLink'] ?? '',
    'artist_id' => (string) ($painting['ArtistID'] ?? ''), 'gallery_id' => (string) ($painting['GalleryID'] ?? ''),
    'width' => $painting['Width'] ?: '', 'height' => $painting['Height'] ?: ''];
$selectedGenres = array_column($db->query('SELECT GenreID FROM PaintingGenres WHERE PaintingID = ' . $id)->fetch_all(MYSQLI_ASSOC), 'GenreID');
$selectedSubjects = array_column($db->query('SELECT SubjectID FROM PaintingSubjects WHERE PaintingID = ' . $id)->fetch_all(MYSQLI_ASSOC), 'SubjectID');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) art_error(413, 'Upload too large', 'Choose an image no larger than 5 MB.');
    art_csrf();
    foreach ($values as $field => $_) $values[$field] = art_post($field);
    if ($values['title'] === '' || mb_strlen($values['title']) > 255) $errors[] = 'Enter a title of 1–255 characters.';
    if (!art_valid_optional_year($_POST['year'] ?? '')) $errors[] = 'Painting year must be a whole number from 1 to 9999, or left blank.';
    if (mb_strlen($values['medium']) > 255) $errors[] = 'Use no more than 255 characters for the medium.';
    foreach (['description', 'excerpt'] as $field) {
        if (mb_strlen($values[$field]) > 10000) $errors[] = ucfirst($field) . ' must be no more than 10,000 characters.';
    }
    if ($values['wiki_link'] !== '' && !art_http_link($values['wiki_link'])) $errors[] = 'Enter a valid HTTP or HTTPS wiki link of no more than 255 characters.';
    foreach (['artist_id' => $artistOptions, 'gallery_id' => $galleryOptions] as $field => $options) {
        if ($values[$field] !== '' && (!art_id($values[$field]) || !isset($options[(int) $values[$field]]))) $errors[] = 'Choose an existing artist and gallery, or leave them blank.';
    }
    foreach (['width', 'height'] as $field) {
        if ($values[$field] !== '' && (!preg_match('/\A[1-9][0-9]{0,9}\z/', $values[$field]) || (float) $values[$field] > 2147483647)) $errors[] = ucfirst($field) . ' must be a positive whole number, or left blank.';
    }
    $selected = [];
    foreach (['genres' => $genreOptions, 'subjects' => $subjects] as $field => $options) {
        $selected[$field] = [];
        $submitted = $_POST[$field] ?? [];
        if (!is_array($submitted)) $errors[] = 'Choose valid ' . $field . '.';
        else foreach ($submitted as $value) {
            $choice = art_id($value);
            if (!$choice || !isset($options[$choice])) $errors[] = 'Choose existing ' . $field . '.';
            else $selected[$field][] = $choice;
        }
        $selected[$field] = array_unique($selected[$field]);
    }
    $selectedGenres = $selected['genres'];
    $selectedSubjects = $selected['subjects'];
    $upload = null;
    $file = $_FILES['image'] ?? null;
    if (is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) < 1 || ($file['size'] ?? 0) > 5 * 1024 * 1024 || !is_uploaded_file($file['tmp_name'])) $errors[] = 'Upload a valid image no larger than 5 MB.';
        else {
            $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $size = @getimagesize($file['tmp_name']);
            if (!$size || !isset($types[$mime]) || $size['mime'] !== $mime) $errors[] = 'Upload a JPEG, PNG, GIF, or WebP image.';
            else $upload = ['temporary' => $file['tmp_name'], 'extension' => $types[$mime]];
        }
    }
    if (!$errors) {
        $newPath = null;
        $db->begin_transaction();
        try {
            $lock = $db->prepare('SELECT PaintingID FROM Paintings WHERE PaintingID = ? FOR UPDATE');
            $lock->bind_param('i', $id); $lock->execute();
            if (!$lock->get_result()->fetch_assoc()) throw new RuntimeException('Artwork no longer exists.');
            $imageStem = $painting['ImageFileName'];
            if ($upload) {
                $imageStem = 'added-' . bin2hex(random_bytes(12));
                $newPath = __DIR__ . '/images/art/works/square-medium/' . $imageStem . '.' . $upload['extension'];
                if (!move_uploaded_file($upload['temporary'], $newPath)) throw new RuntimeException('Could not save the uploaded image.');
            }
            $year = $values['year'] === '' ? null : (int) $values['year'];
            $artistId = $values['artist_id'] === '' ? null : (int) $values['artist_id'];
            $galleryId = $values['gallery_id'] === '' ? null : (int) $values['gallery_id'];
            $width = $values['width'] === '' ? null : (int) $values['width'];
            $height = $values['height'] === '' ? null : (int) $values['height'];
            $stmt = $db->prepare('UPDATE Paintings SET Title = ?, YearOfWork = ?, Medium = ?, Description = ?, WikiLink = ?, ArtistID = ?, GalleryID = ?, Width = ?, Height = ?, Excerpt = ?, ImageFileName = ? WHERE PaintingID = ?');
            $stmt->bind_param('sisssiiiissi', $values['title'], $year, $values['medium'], $values['description'], $values['wiki_link'], $artistId, $galleryId, $width, $height, $values['excerpt'], $imageStem, $id);
            $stmt->execute();
            foreach (['PaintingGenres' => ['GenreID', $selectedGenres], 'PaintingSubjects' => ['SubjectID', $selectedSubjects]] as $table => [$column, $choices]) {
                $delete = $db->prepare('DELETE FROM ' . $table . ' WHERE PaintingID = ?');
                $delete->bind_param('i', $id); $delete->execute();
                $insert = $db->prepare('INSERT INTO ' . $table . ' (PaintingID, ' . $column . ') VALUES (?, ?)');
                foreach ($choices as $choice) { $insert->bind_param('ii', $id, $choice); $insert->execute(); }
            }
            $db->commit();
            $_SESSION['flash'] = 'Artwork updated.';
            header('Location: art-detail.php?id=' . $id, true, 303);
            exit;
        } catch (Throwable $error) {
            $db->rollback();
            if ($newPath && is_file($newPath)) unlink($newPath);
            error_log((string) $error);
            $errors[] = 'The artwork could not be saved. Please try again.';
            http_response_code(500);
        }
    } else http_response_code(422);
}
art_header('Update artwork');
?>
<?php if ($errors): ?><div class="error" role="alert"><ul><?php foreach (array_unique($errors) as $error): ?><li><?= art_h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" action="art-update.php?id=<?= $id ?>" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= art_h(art_token()) ?>">
    <p><strong>Painting ID:</strong> <?= $id ?></p>
    <p><label>Title: <input name="title" maxlength="255" required value="<?= art_h($values['title']) ?>"></label></p>
    <p><label>Artist: <select name="artist_id"><option value="">Unknown artist</option>
        <?php foreach ($artists as $artist): ?><option value="<?= (int) $artist['ArtistID'] ?>" <?= (string) $artist['ArtistID'] === $values['artist_id'] ? 'selected' : '' ?>><?= art_h(art_artist($artist)) ?></option><?php endforeach; ?>
    </select></label></p>
    <p><label>Gallery: <select name="gallery_id"><option value="">No gallery</option>
        <?php foreach ($galleries as $gallery): ?><option value="<?= (int) $gallery['GalleryID'] ?>" <?= (string) $gallery['GalleryID'] === $values['gallery_id'] ? 'selected' : '' ?>><?= art_h($gallery['GalleryName']) ?></option><?php endforeach; ?>
    </select></label></p>
    <p><label>Year (optional): <input name="year" inputmode="numeric" pattern="[1-9][0-9]{0,3}" value="<?= art_h($values['year']) ?>"></label></p>
    <p><label>Medium (optional): <input name="medium" maxlength="255" value="<?= art_h($values['medium']) ?>"></label></p>
    <?php foreach (['width' => 'Width', 'height' => 'Height'] as $field => $label): ?>
    <p><label><?= $label ?> (optional): <input name="<?= $field ?>" type="number" min="1" max="2147483647" step="1" value="<?= art_h($values[$field]) ?>"></label></p>
    <?php endforeach; ?>
    <p><label>Description (optional): <textarea name="description" rows="6" maxlength="10000"><?= art_h($values['description']) ?></textarea></label></p>
    <p><label>Excerpt (optional): <textarea name="excerpt" rows="3" maxlength="10000"><?= art_h($values['excerpt']) ?></textarea></label></p>
    <p><label>Wiki link (optional): <input name="wiki_link" type="url" maxlength="255" value="<?= art_h($values['wiki_link']) ?>"></label></p>
    <p><label>Replace artwork image (optional): <input name="image" type="file" accept="image/jpeg,image/png,image/gif,image/webp"></label><span class="help">Leave blank to keep the current image. JPEG, PNG, GIF, or WebP up to 5 MB.</span></p>
    <fieldset><legend>Genres</legend>
        <?php foreach ($genres as $genre): ?><label class="choice-label"><input type="checkbox" name="genres[]" value="<?= (int) $genre['GenreID'] ?>" <?= in_array((int) $genre['GenreID'], $selectedGenres) ? 'checked' : '' ?>> <?= art_h(art_label($genre['GenreName'])) ?></label><?php endforeach; ?>
    </fieldset>
    <fieldset><legend>Subjects</legend>
        <?php foreach ($subjects as $subjectId => $label): ?><label class="choice-label"><input type="checkbox" name="subjects[]" value="<?= $subjectId ?>" <?= in_array($subjectId, $selectedSubjects) ? 'checked' : '' ?>> <?= art_h($label) ?></label><?php endforeach; ?>
    </fieldset>
    <button type="submit">Save changes</button> <a href="art-detail.php?id=<?= $id ?>">Cancel</a>
</form>
<?php art_footer(); ?>
