<?php
// =========================================================
// Plant care scale 1–5: how easy, how much water, how much sun
// Used on the product page (shows the scale) and in the admin product form (dropdowns).
// Pots and tools have no values (NULL in the database) → no scale is shown.
// require_once __DIR__ . '/components/care-scale.php';
// =========================================================

// column in the products table => label, Bootstrap icon, and the word for every level
const CARE_SCALES = [
    'care_level'  => ['label' => 'Easy care', 'icon' => 'star',
                      'words' => [1 => 'For experts', 2 => 'Needs attention', 3 => 'Medium', 4 => 'Easy', 5 => 'Very easy']],
    'water_level' => ['label' => 'Water',     'icon' => 'droplet',
                      'words' => [1 => 'Very little', 2 => 'Little', 3 => 'Medium', 4 => 'Regular', 5 => 'A lot']],
    'sun_level'   => ['label' => 'Sun',       'icon' => 'sun',
                      'words' => [1 => 'Shade', 2 => 'Half shade', 3 => 'Bright, no direct sun', 4 => 'Bright, some sun', 5 => 'Full sun']],
];

// One line of the scale, e.g.  Water  ●●●○○  3 of 5 · Medium
// The text "3 of 5 · Medium" is always shown, so the meaning is not only in the icons.
function care_scale($field, $value)
{
    $scale = CARE_SCALES[$field];
    $value = (int) $value;

    $icons = '';
    for ($i = 1; $i <= 5; $i++) {
        $icons .= $i <= $value
            ? '<i class="bi bi-' . $scale['icon'] . '-fill"></i>'
            : '<i class="bi bi-' . $scale['icon'] . ' care-off"></i>';
    }

    return '<div class="care-row">'
         . '<span class="care-label">' . e($scale['label']) . '</span>'
         . '<span class="care-icons care-' . $scale['icon'] . '" aria-hidden="true">' . $icons . '</span>'
         . '<span class="care-text">' . $value . ' of 5 · ' . e($scale['words'][$value]) . '</span>'
         . '</div>';
}

// Does this product have any care values? (plants yes, pots and tools no)
function has_care_info($product)
{
    foreach (CARE_SCALES as $field => $scale) {
        if (($product[$field] ?? null) !== null) {
            return true;
        }
    }
    return false;
}
