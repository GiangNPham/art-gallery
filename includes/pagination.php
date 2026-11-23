<?php
// Page one SQL result at a time; callers supply validated SQL and bound values.
function art_paginate(mysqli $db, string $sql, string $types = '', array $values = []): array
{
    $pageText = $_GET['page'] ?? '1';
    if (!is_string($pageText) || !preg_match('/\A[1-9][0-9]{0,8}\z/', $pageText)) {
        art_error(400, 'Invalid page', 'Choose a valid page number.');
    }
    $count = $db->prepare('SELECT COUNT(*) FROM (' . $sql . ') AS page_results');
    if ($types !== '') $count->bind_param($types, ...$values);
    $count->execute();
    $total = (int) $count->get_result()->fetch_column();
    $size = 20;
    $pages = max(1, (int) ceil($total / $size));
    $page = min((int) $pageText, $pages);
    $offset = ($page - 1) * $size;
    $stmt = $db->prepare($sql . ' LIMIT ? OFFSET ?');
    $values[] = $size;
    $values[] = $offset;
    $stmt->bind_param($types . 'ii', ...$values);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    return [$rows, ['total' => $total, 'page' => $page, 'pages' => $pages,
        'offset' => $offset, 'shown' => count($rows)]];
}

function art_page_summary(array $pagination, string $label): void
{
    $range = $pagination['total']
        ? number_format($pagination['offset'] + 1) . '–' . number_format($pagination['offset'] + $pagination['shown']) : '0';
    echo '<p class="page-summary">Showing <strong>' . $range . '</strong> of <strong>'
        . number_format($pagination['total']) . '</strong> ' . art_h($label) . '</p>';
}

function art_page_links(array $pagination): void
{
    if ($pagination['pages'] <= 1) return;
    $query = [];
    foreach (['id', 'name', 'sort', 'direction', 'q'] as $key) {
        if (isset($_GET[$key]) && is_string($_GET[$key])) $query[$key] = $_GET[$key];
    }
    $path = basename($_SERVER['SCRIPT_NAME']);
    $url = static function (int $page) use ($path, $query): string {
        return $path . '?' . http_build_query(array_merge($query, ['page' => $page]));
    };
    echo '<nav class="pagination" aria-label="Result pages">';
    if ($pagination['page'] > 1) echo '<a href="' . art_h($url($pagination['page'] - 1)) . '">Previous</a>';
    echo '<span>Page ' . $pagination['page'] . ' of ' . $pagination['pages'] . '</span>';
    if ($pagination['page'] < $pagination['pages']) echo '<a href="' . art_h($url($pagination['page'] + 1)) . '">Next</a>';
    echo '</nav>';
}
