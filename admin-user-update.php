<?php
require_once __DIR__ . '/includes/app.php';
art_require_admin();
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    art_error(405, 'Method not allowed', 'Use the update user form.');
}
$id = art_id($_GET['id'] ?? null);
if (!$id) art_error(400, 'Choose a user', 'Use the Update link in User management.');
$db = art_db();
$stmt = $db->prepare('SELECT c.FirstName, c.LastName, c.Email, c.Phone, c.Address, c.City, c.Region, c.Country, c.Postal, l.UserName, l.DateJoined
    FROM Customers c INNER JOIN CustomerLogon l ON l.CustomerID = c.CustomerID WHERE c.CustomerID = ?');
$stmt->bind_param('i', $id); $stmt->execute();
$record = $stmt->get_result()->fetch_assoc();
if (!$record) art_error(404, 'User not found', 'This account may have been removed.');
$fields = ['userid' => ['User ID', 'UserName'], 'first_name' => ['First name', 'FirstName'],
    'last_name' => ['Last name', 'LastName'], 'email' => ['Email', 'Email'], 'phone' => ['Phone', 'Phone'],
    'address' => ['Address', 'Address'], 'city' => ['City', 'City'], 'region' => ['State / province', 'Region'],
    'country' => ['Country', 'Country'], 'postal' => ['ZIP / postal code', 'Postal']];
$values = [];
foreach ($fields as $field => [$label, $column]) $values[$field] = (string) ($record[$column] ?? '');
$values['joined'] = $record['DateJoined'] ? substr($record['DateJoined'], 0, 10) : '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    art_csrf();
    foreach ($values as $field => $_) $values[$field] = art_post($field);
    foreach ($fields as $field => [$label, $column]) {
        if (mb_strlen($values[$field]) > 255) $errors[] = $label . ' must be no more than 255 characters.';
    }
    foreach (['userid', 'first_name', 'last_name'] as $field) {
        if ($values[$field] === '') $errors[] = $fields[$field][0] . ' is required.';
    }
    if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if ($values['phone'] !== '' && (!preg_match('/\A[0-9+() .\-]{7,25}\z/', $values['phone']) || preg_match_all('/[0-9]/', $values['phone']) < 7)) $errors[] = 'Enter a phone number with at least 7 digits.';
    if ($values['postal'] !== '' && !preg_match('/\A[A-Za-z0-9][A-Za-z0-9 \-]{0,19}\z/', $values['postal'])) $errors[] = 'ZIP / postal code must use up to 20 letters, numbers, spaces or hyphens.';
    $date = DateTime::createFromFormat('!Y-m-d', $values['joined']);
    if ($values['joined'] !== '' && (!$date || $date->format('Y-m-d') !== $values['joined'])) $errors[] = 'Choose a valid joined date.';
    if (!$errors) {
        $joined = $values['joined'] === '' ? null : $values['joined'] . ' ' . ($record['DateJoined'] ? substr($record['DateJoined'], 11) : '00:00:00');
        $db->begin_transaction();
        try {
            $stmt = $db->prepare('UPDATE CustomerLogon SET UserName = ?, DateJoined = ?, DateLastModified = NOW() WHERE CustomerID = ?');
            $stmt->bind_param('ssi', $values['userid'], $joined, $id); $stmt->execute();
            $optional = static fn(string $value): ?string => $value === '' ? null : $value;
            $phone = $optional($values['phone']); $address = $optional($values['address']);
            $city = $optional($values['city']); $region = $optional($values['region']);
            $country = $optional($values['country']); $postal = $optional($values['postal']);
            $stmt = $db->prepare('UPDATE Customers SET FirstName = ?, LastName = ?, Email = ?, Phone = ?, Address = ?, City = ?, Region = ?, Country = ?, Postal = ? WHERE CustomerID = ?');
            $stmt->bind_param('sssssssssi', $values['first_name'], $values['last_name'], $values['email'], $phone, $address, $city, $region, $country, $postal, $id); $stmt->execute();
            $db->commit();
            if ((int) art_customer()['customer_id'] === $id) {
                $_SESSION['customer']['userid'] = $values['userid'];
                $_SESSION['customer']['first_name'] = $values['first_name'];
                $_SESSION['customer']['last_name'] = $values['last_name'];
            }
            $_SESSION['flash'] = 'User details updated.';
            header('Location: admin-users.php', true, 303); exit;
        } catch (mysqli_sql_exception $error) {
            $db->rollback();
            if ($error->getCode() !== 1062) throw $error;
            $errors[] = 'That user ID is already in use. Choose another one.';
        }
    }
    http_response_code(422);
}
art_header('Update user');
?>
<p><a href="admin-users.php">Back to User management</a></p>
<?php foreach ($errors as $error): ?><p class="error" role="alert"><?= art_h($error) ?></p><?php endforeach; ?>
<form method="post" action="admin-user-update.php?id=<?= $id ?>">
    <input type="hidden" name="csrf" value="<?= art_h(art_token()) ?>">
    <p><strong>Customer ID:</strong> <?= $id ?></p>
    <?php foreach ($fields as $field => [$label, $column]): ?>
    <p><label><?= art_h($label) ?>: <input name="<?= $field ?>" type="<?= $field === 'email' ? 'email' : 'text' ?>" maxlength="<?= $field === 'postal' ? 20 : ($field === 'phone' ? 25 : 255) ?>" <?= in_array($field, ['userid', 'first_name', 'last_name'], true) ? 'required' : '' ?> value="<?= art_h($values[$field]) ?>"></label></p>
    <?php endforeach; ?>
    <p><label>Joined date (optional): <input name="joined" type="date" value="<?= art_h($values['joined']) ?>"></label></p>
    <p class="help">Change account roles and enabled status in User management.</p>
    <button type="submit">Save changes</button> <a href="admin-users.php">Cancel</a>
</form>
<?php art_footer(); ?>
