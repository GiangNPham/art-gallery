<?php
require_once __DIR__ . '/text-format.php';
require_once __DIR__ . '/list-state.php';
// The gallery is self-contained so the artwork folder can be copied to htdocs.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
function art_db(): mysqli
{
    static $db;
    if ($db instanceof mysqli) return $db;
    $config = require __DIR__ . '/../config.php';
    try {
        $db = new mysqli($config['host'], $config['username'], $config['password'], $config['database'], $config['port']);
        $db->set_charset('utf8mb4');
        return $db;
    } catch (mysqli_sql_exception $error) {
        error_log($error->getMessage());
        art_error(503, 'The collection is unavailable', 'Start MySQL and follow the gallery README to import the Lab14 art database.');
    }
}
function art_h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function art_text($value): string
{
    return html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}
function art_http_link(string $link): bool
{
    return mb_strlen($link) <= 255 && filter_var($link, FILTER_VALIDATE_URL)
        && in_array(strtolower(parse_url($link, PHP_URL_SCHEME) ?: ''), ['http', 'https'], true);
}
function art_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('artwork_session');
        session_start([
            'use_strict_mode' => 1,
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
        ]);
    }
}
function art_customer(): ?array
{
    art_session();
    $customer = $_SESSION['customer'] ?? null;
    return is_array($customer) && isset($customer['customer_id'], $customer['userid'], $customer['first_name'], $customer['last_name'])
        ? $customer : null;
}
function art_require_login(): void
{
    $customer = art_customer();
    if ($customer) {
        // Task 10: re-check the account on every request, so a role change or a disabled
        // account takes effect immediately instead of waiting for the person to sign out.
        $accountId = (int) $customer['customer_id'];
        $stmt = art_db()->prepare('SELECT l.Role, l.State, l.UserName, c.FirstName, c.LastName
            FROM CustomerLogon l INNER JOIN Customers c ON c.CustomerID = l.CustomerID WHERE l.CustomerID = ?');
        $stmt->bind_param('i', $accountId);
        $stmt->execute();
        $fresh = $stmt->get_result()->fetch_assoc();
        if ($fresh && (int) $fresh['State'] === 1) {
            $_SESSION['customer']['role'] = $fresh['Role'] === 'admin' ? 'admin' : 'client';
            $_SESSION['customer']['userid'] = (string) $fresh['UserName'];
            $_SESSION['customer']['first_name'] = (string) $fresh['FirstName'];
            $_SESSION['customer']['last_name'] = (string) $fresh['LastName'];
            return;
        }
        unset($_SESSION['customer']);
        $_SESSION['flash'] = 'You were signed out because your account is no longer active.';
    }
    header('Cache-Control: no-store');
    header('Location: art-login.php', true, 303);
    exit;
}
// Task 10: roles. A missing role (e.g. an old session) counts as a client.
function art_is_admin(): bool
{
    $customer = art_customer();
    return $customer !== null && ($customer['role'] ?? 'client') === 'admin';
}
function art_require_admin(): void
{
    art_require_login();
    if (!art_is_admin()) {
        art_error(403, 'Admin access only', 'Your account does not have permission to change the collection.');
    }
}
function art_token(): string
{
    art_session();
    return $_SESSION['csrf'] ?? ($_SESSION['csrf'] = bin2hex(random_bytes(32)));
}
function art_post(string $name): string
{
    return isset($_POST[$name]) && is_string($_POST[$name]) ? trim($_POST[$name]) : '';
}
function art_valid_optional_year($value): bool
{
    return is_string($value) && ($value === '' || preg_match('/\A[1-9][0-9]{0,3}\z/', $value) === 1);
}
function art_csrf(): void
{
    if (!hash_equals(art_token(), art_post('csrf'))) {
        art_error(403, 'Please reload the form', 'The form has expired. Return to the collection and try again.');
    }
}
function art_id($value): ?int
{
    if (!is_string($value) || !preg_match('/\A[1-9][0-9]{0,9}\z/', $value)) return null;
    $id = (int) $value;
    return $id <= 2147483647 ? $id : null;
}
function art_image($stem): string
{
    if (is_string($stem) && preg_match('/\A[a-zA-Z0-9_-]{1,50}\z/', $stem)) {
        foreach (['jpg', 'png', 'gif', 'webp'] as $extension) {
            if (is_file(__DIR__ . '/../images/art/works/square-medium/' . $stem . '.' . $extension)) {
                return 'images/art/works/square-medium/' . rawurlencode($stem) . '.' . $extension;
            }
        }
    }
    return 'assets/image-unavailable.svg';
}
function art_artist(array $row): string
{
    return trim(($row['FirstName'] ?? '') . ' ' . ($row['LastName'] ?? '')) ?: 'Unknown artist';
}
function art_artist_link(array $row): string
{
    $name = art_h(art_artist($row));
    return !empty($row['ArtistID']) && trim(($row['FirstName'] ?? '') . ' ' . ($row['LastName'] ?? '')) !== ''
        ? '<a href="artist-detail.php?id=' . (int) $row['ArtistID'] . '">' . $name . '</a>' : $name;
}
function art_header(string $title, string $active = 'collection'): void
{
    art_session();
    $customer = art_customer();
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1"><title>' . art_h($title)
        . '</title><link rel="stylesheet" href="assets/gallery.css"></head><body><a class="skip-link" href="#main-content">Skip to content</a>'
        . '<header class="site-header"><a class="site-brand" href="art-main.php">Art Gallery<span>Explore the collection</span></a>'
        . '<nav aria-label="Main navigation">';
    if ($customer) {
        $links = [
            'art-main.php' => 'Collection', 'artists.php' => 'Artists', 'galleries.php' => 'Galleries',
            'eras.php' => 'Eras', 'genres.php' => 'Genres', 'subjects.php' => 'Subjects',
            'painting-genres.php' => 'Painting genres', 'painting-subjects.php' => 'Painting subjects',
            'collection-summary.php' => 'Collection summary', 'profile.php' => 'My profile',
        ];
        if (art_is_admin()) $links['admin.php'] = 'Admin';
        $currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
        if ($currentPage === 'artist-detail.php') $currentPage = 'artists.php';
        echo '<div class="nav-links">';
        foreach ($links as $url => $label) {
            echo '<a href="' . art_h($url) . '"' . ($currentPage === $url ? ' aria-current="page"' : '') . '>' . art_h($label) . '</a>';
        }
        echo '</div>'
            . '<div class="nav-account">' . (art_is_admin() ? '<form class="logout-form" action="art-add.php" method="get"><button type="submit">Add artwork</button></form>' : '') . '<span>'
            . art_h($customer['first_name'] . ' ' . $customer['last_name'])
            . ' (' . art_h($customer['userid']) . ')</span>'
            . '<form class="logout-form" action="logout.php" method="post"><input type="hidden" name="csrf" value="' . art_h(art_token()) . '">'
            . '<button type="submit">Sign out</button></form></div>';
    } else {
        echo '<div class="nav-links"><a href="art-login.php">Sign in</a><a href="register.php">Create an account</a></div>';
    }
    echo '</nav></header><main id="main-content"><div class="page-heading"><p class="eyebrow">Art / Discover</p><h1>' . art_h($title) . '</h1></div>';
    if (isset($_SESSION['flash'])) {
        echo '<div class="notice" role="status">' . art_h($_SESSION['flash']) . '</div>';
        unset($_SESSION['flash']);
    }
}
function art_footer(): void
{
    echo '</main><footer class="site-footer"><span>Art Gallery</span><span>A place to discover art.</span></footer></body></html>';
}
function art_error(int $code, string $title, string $message): never
{
    http_response_code($code);
    art_header($title);
    echo '<p>' . art_h($message) . '</p><a href="art-main.php">Back to Art Gallery</a>';
    art_footer();
    exit;
}
function art_painting(int $id): ?array
{
    $stmt = art_db()->prepare('SELECT p.*, a.FirstName, a.LastName
        FROM Paintings p LEFT JOIN Artists a ON p.ArtistID = a.ArtistID
        WHERE p.PaintingID = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}
// page for SQL failures, keeping server details in the error log
set_exception_handler(function (Throwable $error): void {
    error_log((string) $error);
    if (!headers_sent()) art_error(500, 'We could not complete that request', 'Please try again. Check the gallery database setup if the problem continues.');
    echo '<p class="error" role="alert">The request could not be completed. Please try again.</p>';
});
