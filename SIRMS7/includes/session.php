<?php
// includes/session.php — start (or continue) the session.
// It must run BEFORE any HTML is sent to the browser.

ini_set('session.use_strict_mode', '1');    // refuse made-up session IDs
ini_set('session.cookie_httponly', '1');    // JavaScript cannot read the cookie
ini_set('session.cookie_samesite', 'Lax'); // not sent with other sites' forms

session_start();

// Week 9: one secret CSRF token per session, sent with every POST form
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}