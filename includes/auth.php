<?php
/**
 * auth.php — Session & Role Check Helpers
 *
 * Purpose:
 *   Provides reusable functions to protect pages based on login state and role.
 *   Include this file at the top of any page that requires authentication.
 *
 * Usage:
 *   require_once __DIR__ . '/../includes/auth.php';
 *
 *   requireLogin();        // Any logged-in user (user or admin)
 *   requireAdmin();        // Admin only
 *   isLoggedIn();          // Returns bool — use for conditional UI rendering
 *   isAdmin();             // Returns bool — use for conditional UI rendering
 *   getCurrentUser();      // Returns session user data as array
 *
 * Dependencies:
 *   - PHP sessions must be startable (no output before this file is included)
 *
 * Environment: XAMPP Portable on localhost
 */

// ---------------------------------------------------------------------------
// Start session if not already started.
// Safe to call multiple times — PHP handles the duplicate check internally.
// ---------------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---------------------------------------------------------------------------
// requireLogin()
//
// Redirects to login.php if the user is not logged in.
// Call at the top of any page that requires authentication.
//
// @return void
// @redirects to login.php if session is missing
// ---------------------------------------------------------------------------
function requireLogin(): void
{
    if (empty($_SESSION['user_id'])) {
        // Redirect to login. exit() ensures no further code runs after redirect.
        header("Location: /login.php");
        exit();
    }
}

// ---------------------------------------------------------------------------
// requireAdmin()
//
// Redirects away if the user is not logged in OR is not an admin.
// Call at the top of admin-only pages.
//
// Checks both conditions separately so the redirect target makes sense:
//   - Not logged in at all → send to login
//   - Logged in but not admin → send to index (access denied)
//
// @return void
// @redirects to login.php or index.php depending on state
// ---------------------------------------------------------------------------
function requireAdmin(): void
{
    if (empty($_SESSION['user_id'])) {
        // Not logged in at all
        header("Location: /login.php");
        exit();
    }

    if ($_SESSION['role'] !== 'admin') {
        // Logged in but not an admin — deny access
        header("Location: /index.php");
        exit();
    }
}

// ---------------------------------------------------------------------------
// isLoggedIn()
//
// Returns true if a user session exists. Use this for rendering conditional
// UI elements (e.g., showing/hiding nav links) without triggering a redirect.
//
// @return bool  true if logged in, false otherwise
// ---------------------------------------------------------------------------
function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

// ---------------------------------------------------------------------------
// isAdmin()
//
// Returns true if the logged-in user has the 'admin' role.
// Always returns false if not logged in.
//
// @return bool  true if role is 'admin', false otherwise
// ---------------------------------------------------------------------------
function isAdmin(): bool
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// ---------------------------------------------------------------------------
// getCurrentUser()
//
// Returns an associative array of the current user's session data.
// Useful for displaying username, role, or user_id in templates.
//
// Returns null if no user is logged in.
//
// @return array|null  ['user_id' => int, 'username' => string, 'role' => string]
//                     or null if not logged in
// ---------------------------------------------------------------------------
function getCurrentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }

    return [
        'user_id'  => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'role'     => $_SESSION['role'],
    ];
}