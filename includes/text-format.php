<?php
// Use consistent capitalization for category labels, without changing prose or names.
function art_label(string $value): string
{
    return mb_convert_case(trim(preg_replace('/\s+/u', ' ', $value)), MB_CASE_TITLE, 'UTF-8');
}
