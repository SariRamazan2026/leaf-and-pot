<?php
// =========================================================
// Rules for names and addresses – used by register, profile, checkout and admin users.
// The SAME pattern is used twice:
//   in the browser:  pattern="..." on the input, printed with e(PATTERN_ZIP)   (quick hint while typing)
//   on the server:   valid_zip($value)                          (the real check – the browser can be skipped)
// \p{L} = any letter, also ä ö ü ß é … (so "Müller" and "St. Pölten" are fine)
// require_once __DIR__ . '/components/validation.php';
// =========================================================

// Names + cities: start with a letter, then letters, spaces, . ' -   (no numbers)
//   ok: Anna-Lena, O'Brien, St. Pölten, Krems an der Donau     not ok: Lena2, 1234, Wien 1
const PATTERN_NAME = "\\p{L}[\\p{L} .'\\-]*";
const PATTERN_CITY = "\\p{L}[\\p{L} .'\\-]*";

// ZIP code: only numbers, 4 digits (Austria, e.g. 1010) or 5 digits (Germany, e.g. 80331)
const PATTERN_ZIP = "[0-9]{4,5}";

// Street: letters AND a house number, e.g. "Mariahilfer Straße 12/3" or "Am Hof 2a"
//   (?=.*\p{L}) = must contain a letter, (?=.*[0-9]) = must contain a number
const PATTERN_STREET = "(?=.*\\p{L})(?=.*[0-9])[\\p{L}0-9 .,'\\/\\-]{3,}";

// Checks a value against one of the patterns above (whole value, letters with accents included).
// clean() turns ' into &#039; – we check the real text, so O'Brien is allowed.
function matches_pattern($value, $pattern)
{
    $text = html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8');
    return preg_match('~^(?:' . $pattern . ')$~u', $text) === 1;
}

function valid_name($value)   { return matches_pattern($value, PATTERN_NAME); }
function valid_city($value)   { return matches_pattern($value, PATTERN_CITY); }
function valid_zip($value)    { return matches_pattern($value, PATTERN_ZIP); }
function valid_street($value) { return matches_pattern($value, PATTERN_STREET); }

// Error messages, the same on every page
const MSG_NAME   = 'Please use letters only (spaces, - and \' are fine).';
const MSG_CITY   = 'Please enter a city with letters only, no numbers.';
const MSG_ZIP    = 'Please enter a ZIP code with 4 or 5 numbers.';
const MSG_STREET = 'Please enter street and house number, e.g. Mariahilfer Straße 12.';
