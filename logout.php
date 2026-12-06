<?php
// =========================================================
// Logout (US-R02)
// Ends the login completely and sends the user to the home page
// =========================================================
require_once __DIR__ . '/components/functions.php';

// 1. Remove everything from the session (user id, role, name, cart info …)
$_SESSION = [];

// 2. Throw away the old session and get a brand-new session id.
//    "true" deletes the old session on the server, so the old id is useless now.
session_regenerate_id(true);

// 3. The new, empty session is only used to show the message on the next page
set_flash('success', 'You have been logged out. See you soon!');

redirect('index.php');
