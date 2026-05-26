<?php
/**
 * includes/navbar.php — Shared Navigation Bar
 *
 * Purpose:
 *   Renders the Bootstrap 5 top navigation bar on every page.
 *   Shows different links depending on login state and role.
 *
 * Link Logic (from architecture.md):
 *   Guest              → Home · Login · Register
 *   Logged in (user)   → Home · Profile · Logout
 *   Logged in (admin)  → Home · Admin Dashboard · Profile · Logout
 *
 * Usage:
 *   <?php require_once __DIR__ . '/includes/navbar.php'; ?>
 *   (or with correct relative path depending on file location)
 *
 * Dependencies:
 *   - includes/auth.php must be loaded BEFORE this file on every page
 *     (auth.php starts the session and provides isLoggedIn, isAdmin, getCurrentUser)
 *   - Bootstrap 5 CSS (loaded in each page's <head>)
 *   - assets/css/style.css (overrides navbar colors to match color scheme)
 *
 * Environment: XAMPP Portable on localhost
 */

// ---------------------------------------------------------------------------
// auth.php is expected to already be loaded by the parent page.
// This guard prevents a fatal error if navbar is somehow included standalone.
// ---------------------------------------------------------------------------
if (!function_exists('isLoggedIn')) {
    require_once __DIR__ . '/auth.php';
}

$nav_user = getCurrentUser();

// ---------------------------------------------------------------------------
// Determine the correct base path for navbar links.
// Pages inside admin/ are one level deeper, so asset/page paths differ.
// We detect this by checking if the current file is inside an /admin/ folder.
// ---------------------------------------------------------------------------
$is_in_admin = str_contains($_SERVER['SCRIPT_FILENAME'], DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR);
$base        = $is_in_admin ? '' : '';
// Both resolve to the same base here since we use absolute paths throughout.
// This variable is kept for clarity and easy future adjustment.
?>

<style>
    /* -----------------------------------------------------------------------
     * Navbar overrides — scoped here to avoid polluting style.css
     * Color scheme:
     *   bg:     #36454F (charcoal)
     *   accent: #AFB388 (sage)
     *   light:  #EADDCB (cream)
     * ----------------------------------------------------------------------- */

    .site-navbar {
        background-color: #36454F;
        border-bottom: 2px solid #AFB388;
        padding-top: 0.6rem;
        padding-bottom: 0.6rem;
    }

    /* Brand */
    .site-navbar .navbar-brand {
        color: #EADDCB;
        font-family: Georgia, serif;
        font-size: 1.15rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        text-decoration: none;
        transition: color 0.2s;
    }
    .site-navbar .navbar-brand:hover { color: #AFB388; }

    /* Nav links */
    .site-navbar .nav-link {
        color: #EADDCB !important;
        font-family: Georgia, serif;
        font-size: 0.9rem;
        letter-spacing: 0.03em;
        padding: 0.35rem 0.8rem;
        border-radius: 4px;
        text-decoration: none;
        transition: background-color 0.15s;
    }
    .site-navbar .nav-link:hover {
        background-color: rgba(175, 179, 136, 0.15);
    }
    .site-navbar .nav-link.active {
        background-color: rgba(175, 179, 136, 0.22);
        font-weight: 600;
    }

    /* Vertical divider between center nav and right side (desktop only) */
    .nav-divider {
        width: 1px;
        background-color: rgba(175, 179, 136, 0.35);
        align-self: stretch;
        margin: 0.2rem 0.75rem;
    }

    /* Username pill */
    .nav-user-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        background-color: rgba(175, 179, 136, 0.14);
        border: 1px solid rgba(175, 179, 136, 0.28);
        border-radius: 999px;
        padding: 0.22rem 0.8rem;
        color: #EADDCB;
        font-size: 0.78rem;
        font-family: Georgia, serif;
        white-space: nowrap;
    }
    /* Colored dot: sage for user, warm amber for admin */
    .nav-user-pill .dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background-color: #AFB388;
        flex-shrink: 0;
    }
    .nav-user-pill .dot.is-admin { background-color: #d4b483; }

    /* Outline button (Logout) */
    .nav-btn-ghost {
        border: 1px solid rgba(234, 221, 203, 0.4);
        color: #EADDCB;
        border-radius: 4px;
        padding: 0.28rem 0.9rem;
        font-size: 0.85rem;
        font-family: Georgia, serif;
        letter-spacing: 0.03em;
        text-decoration: none;
        transition: background-color 0.15s, border-color 0.15s;
        white-space: nowrap;
    }
    .nav-btn-ghost:hover {
        background-color: rgba(234, 221, 203, 0.1);
        border-color: rgba(234, 221, 203, 0.65);
        color: #EADDCB;
    }

    /* Solid CTA button (Register) */
    .nav-btn-cta {
        background-color: #AFB388;
        border: 1px solid #AFB388;
        color: #36454F;
        border-radius: 4px;
        padding: 0.28rem 0.9rem;
        font-size: 0.85rem;
        font-weight: 700;
        font-family: Georgia, serif;
        letter-spacing: 0.03em;
        text-decoration: none;
        transition: background-color 0.15s;
        white-space: nowrap;
    }
    .nav-btn-cta:hover {
        background-color: #c9cba8;
        border-color: #c9cba8;
        color: #36454F;
    }

    @media (max-width: 767px) {
        .nav-divider { display: none; }
        .nav-user-pill { margin: 0.5rem 0; }
        .nav-btn-ghost,
        .nav-btn-cta { display: inline-block; margin: 0.25rem 0; }
    }
</style>

<nav class="navbar navbar-expand-md site-navbar">
    <div class="container">

        <!-- Brand -->
        <a class="navbar-brand" href="<?= $base ?>/index.php">Paradise Garden</a>

        <!-- Mobile toggle -->
        <button
            class="navbar-toggler border-0"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#mainNavbar"
            aria-controls="mainNavbar"
            aria-expanded="false"
            aria-label="Toggle navigation"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">

            <!-- Center links — mx-auto keeps them centered between brand and right side -->
            <ul class="navbar-nav mx-auto d-flex align-items-md-center gap-1">

                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>"
                       href="<?= $base ?>/index.php">Home</a>
                </li>

                <?php if (isLoggedIn() && isAdmin()): ?>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>"
                       href="<?= $base ?>/admin/dashboard.php">Dashboard</a>
                </li>
                <?php endif; ?>

            </ul>

            <!-- Thin vertical rule separating nav from user controls -->
            <div class="nav-divider d-none d-md-flex"></div>

            <!-- Right side controls -->
            <ul class="navbar-nav d-flex align-items-md-center gap-2">

                <?php if (isLoggedIn()): ?>

                    <li class="nav-item">
                        <span class="nav-user-pill">
                            <span class="dot <?= $nav_user['role'] === 'admin' ? 'is-admin' : '' ?>"></span>
                            <?= htmlspecialchars($nav_user['username']) ?>
                        </span>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active' : '' ?>"
                           href="<?= $base ?>/profile.php">Profile</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-btn-ghost" href="<?= $base ?>/logout.php">Logout</a>
                    </li>

                <?php else: ?>

                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'login.php' ? 'active' : '' ?>"
                           href="<?= $base ?>/login.php">Login</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-btn-cta" href="<?= $base ?>/register.php">Register</a>
                    </li>

                <?php endif; ?>

            </ul>

        </div>
    </div>
</nav>