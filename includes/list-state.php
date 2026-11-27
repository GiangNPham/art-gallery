<?php
// Keep return destinations inside the known collection lists.
function art_current_list(): string
{
    $query = [];
    foreach (['q', 'sort', 'direction', 'page', 'id', 'title', 'year'] as $key) {
        if (isset($_GET[$key]) && is_string($_GET[$key])) $query[$key] = $_GET[$key];
    }
    return basename($_SERVER['SCRIPT_NAME']) . ($query ? '?' . http_build_query($query) : '');
}

function art_return_list(string $fallback): string
{
    $value = $_POST['return'] ?? $_GET['return'] ?? '';
    if (!is_string($value) || preg_match('/[\x00-\x20\x7f]/', $value)) return $fallback;
    $parts = parse_url($value);
    $allowed = ['art-main.php', 'artists.php', 'galleries.php', 'eras.php', 'genres.php',
        'subjects.php', 'painting-genres.php', 'painting-subjects.php'];
    if (!$parts || isset($parts['scheme']) || isset($parts['host'])
        || isset($parts['fragment']) || !in_array($parts['path'] ?? '', $allowed, true)) return $fallback;
    parse_str($parts['query'] ?? '', $input);
    $query = [];
    foreach (['q', 'sort', 'direction', 'page', 'id', 'title', 'year'] as $key) {
        if (isset($input[$key]) && is_string($input[$key])) $query[$key] = $input[$key];
    }
    return $parts['path'] . ($query ? '?' . http_build_query($query) : '');
}

function art_list_search(): array
{
    $search = $_GET['q'] ?? '';
    if (!is_string($search) || mb_strlen($search) > 255) {
        art_error(400, 'Invalid search', 'Enter a name of no more than 255 characters.');
    }
    $search = trim($search);
    return [$search, '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%'];
}

function art_search_control(string $search): void
{
    echo '<label>Search by name <input type="search" name="q" maxlength="255" value="'
        . art_h($search) . '" placeholder="Type a name" autocomplete="off"></label>';
}
