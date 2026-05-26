<?php
/**
 * logout.php — Session Termination
 *
 * Purpose:
 *   Safely destroys the current user session and redirects to index.php.
 *   Handles all three steps required for a complete session teardown:
 *     1. Clear all session variables
 *     2. Destroy the session data on the server
 *     3. Expire the session cookie in the browser
 *
 * Usage:
 *   Link to /logout.php from the navbar.
 *   No form needed — a plain GET request is sufficient.
 *
 * Dependencies:
 *   - includes/auth.php  (session_start via auth.php)
 *
 * Environment: XAMPP Portable on localhost
 */

require_once __DIR__ . '/includes/auth.php';

// ---------------------------------------------------------------------------
// Step 1: Clear all session variables from the $_SESSION superglobal.
// This removes the data from the active session array in memory.
// ---------------------------------------------------------------------------
$_SESSION = [];

// ---------------------------------------------------------------------------
// Step 2: Expire the session cookie in the browser.
// Without this, the browser keeps the old session ID cookie.
// Even though the server-side data is gone, a stale cookie is bad practice.
// ---------------------------------------------------------------------------
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,        // Set expiry in the past to immediately expire it
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// ---------------------------------------------------------------------------
// Step 3: Destroy the session data stored on the server.
// ---------------------------------------------------------------------------
session_destroy();

// ---------------------------------------------------------------------------
// Redirect to landing page. exit() prevents any further code execution.
// ---------------------------------------------------------------------------
header("Location: /index.php");
exit();