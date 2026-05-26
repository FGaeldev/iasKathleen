<?php
/**
 * login.php — User Login with 2FA and Lockout
 *
 * Purpose:
 *   Handles user authentication in two steps:
 *     Step 1 — Username + password verification
 *     Step 2 — Security question answer (2FA)
 *
 * Flow:
 *   GET                    → show login form (step 1)
 *   POST (step=1)          → verify username + password, check lockout
 *   POST (step=2)          → verify security answer, set session, redirect
 *
 * Lockout Rule:
 *   If a username has 3 or more 'fail' entries in login_logs within
 *   the last 1 minute, deny login and log 'locked'.
 *
 * Dependencies:
 *   - includes/db.php      (PDO connection via $pdo)
 *   - includes/auth.php    (isLoggedIn)
 *   - Bootstrap 5 CDN
 *
 * Environment: XAMPP Portable on localhost
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// ---------------------------------------------------------------------------
// Already logged in — no need to be here
// ---------------------------------------------------------------------------
if (isLoggedIn()) {
    header("Location: /index.php");
    exit();
}

// ---------------------------------------------------------------------------
// State variables
// $step        → which form to show (1 = username/password, 2 = security Q)
// $error       → error message to display on the form
// $step1_user  → user row fetched in step 1, passed to step 2 via session temp
// ---------------------------------------------------------------------------
$step             = 1;
$error            = '';
$lockout_expires  = 0;   // Unix timestamp — set when lockout is triggered, used by JS countdown

// ---------------------------------------------------------------------------
// Show success message if redirected here after registration
// ---------------------------------------------------------------------------
$registered = isset($_GET['registered']) && $_GET['registered'] === '1';

// ---------------------------------------------------------------------------
// Helper: count recent failed login attempts for a given username.
// Queries login_logs for 'fail' results in the last 1 minute.
//
// @param PDO    $pdo       Active database connection
// @param string $username  The username being checked
// @return int              Number of recent failures (0 if none)
// ---------------------------------------------------------------------------
function countRecentFails(PDO $pdo, string $username): int
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS fail_count
        FROM login_logs
        WHERE attempted_username = :username
          AND result = 'fail'
          AND attempted_at > NOW() - INTERVAL 1 MINUTE
    ");
    $stmt->execute([':username' => $username]);
    $row = $stmt->fetch();
    return (int) ($row['fail_count'] ?? 0);
}

// ---------------------------------------------------------------------------
// Helper: fetch the timestamp of the EARLIEST recent fail for a username.
// Used to calculate how many seconds remain in the lockout window.
// The lockout expires 60 seconds after the first fail in the current window.
//
// @param PDO    $pdo       Active database connection
// @param string $username  The username being checked
// @return int              Unix timestamp of earliest recent fail, or 0
// ---------------------------------------------------------------------------
function getLatestFailTimestamp(PDO $pdo, string $username): int
{
    // Use MAX so the lockout window is measured from the MOST RECENT fail.
    // UNIX_TIMESTAMP() returns the value as a plain integer in UTC,
    // avoiding any strtotime() timezone mismatch between MySQL and PHP.
    $stmt = $pdo->prepare("
        SELECT UNIX_TIMESTAMP(MAX(attempted_at)) AS latest_ts
        FROM login_logs
        WHERE attempted_username = :username
          AND result = 'fail'
          AND attempted_at > NOW() - INTERVAL 1 MINUTE
    ");
    $stmt->execute([':username' => $username]);
    $row = $stmt->fetch();
    return (int) ($row['latest_ts'] ?? 0);
}

// ---------------------------------------------------------------------------
// Helper: write a row into login_logs.
//
// @param PDO      $pdo       Active database connection
// @param int|null $user_id   ID of the matched user, or null if not found
// @param string   $username  The username that was attempted
// @param string   $result    'success' | 'fail' | 'locked'
// @return void
// ---------------------------------------------------------------------------
function logAttempt(PDO $pdo, ?int $user_id, string $username, string $result): void
{
    $stmt = $pdo->prepare("
        INSERT INTO login_logs (user_id, attempted_username, result, ip_address)
        VALUES (:user_id, :username, :result, :ip)
    ");
    $stmt->execute([
        ':user_id'  => $user_id,
        ':username' => $username,
        ':result'   => $result,
        ':ip'       => $_SERVER['REMOTE_ADDR'],
    ]);
}

// ---------------------------------------------------------------------------
// POST handler
// ---------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $posted_step = (int) ($_POST['step'] ?? 1);

    // -----------------------------------------------------------------------
    // STEP 1: Verify username + password
    // -----------------------------------------------------------------------
    if ($posted_step === 1) {

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        // Basic presence check
        if ($username === '' || $password === '') {
            $error = "Username and password are required.";
            $step  = 1;

        } else {

            // Check lockout BEFORE querying the user row.
            // This prevents timing attacks from revealing whether a user exists.
            $fail_count = countRecentFails($pdo, $username);

            if ($fail_count >= 3) {
                // Log the locked attempt, then show the lockout message
                // Attempt to find user_id for logging — null if not found
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username LIMIT 1");
                $stmt->execute([':username' => $username]);
                $locked_user = $stmt->fetch();

                logAttempt($pdo, $locked_user['id'] ?? null, $username, 'locked');

                // Fetch the latest fail timestamp so the JS countdown knows
                // exactly when the 60-second window expires
                $latest_fail_ts  = getLatestFailTimestamp($pdo, $username);
                $lockout_expires = $latest_fail_ts + 60; // 60 seconds from most recent fail

                $error = "locked";   // Sentinel — rendered as live countdown in HTML
                $step  = 1;

            } else {

                // Look up the user by username
                $stmt = $pdo->prepare("
                    SELECT id, username, password_hash, sec_question, sec_answer_hash, role
                    FROM users
                    WHERE username = :username
                    LIMIT 1
                ");
                $stmt->execute([':username' => $username]);
                $user = $stmt->fetch();

                if (!$user || !password_verify($password, $user['password_hash'])) {
                    // Log the failure — use user_id if we found a matching username
                    logAttempt($pdo, $user['id'] ?? null, $username, 'fail');

                    $error = "Invalid username or password.";
                    $step  = 1;

                } else {
                    // Password matched — proceed to step 2 (security question)
                    // Store user data in a temporary session key (not the real session yet)
                    // This prevents partial authentication from granting access
                    $_SESSION['2fa_pending_user'] = [
                        'id'              => $user['id'],
                        'username'        => $user['username'],
                        'role'            => $user['role'],
                        'sec_question'    => $user['sec_question'],
                        'sec_answer_hash' => $user['sec_answer_hash'],
                    ];

                    $step = 2;
                }
            }
        }
    }

    // -----------------------------------------------------------------------
    // STEP 2: Verify security answer (2FA)
    // -----------------------------------------------------------------------
    elseif ($posted_step === 2) {

        // Ensure step 1 was actually completed (pending data must exist)
        if (empty($_SESSION['2fa_pending_user'])) {
            // Someone jumped directly to step 2 — restart
            header("Location: /login.php");
            exit();
        }

        $pending    = $_SESSION['2fa_pending_user'];
        $sec_answer = trim($_POST['sec_answer'] ?? '');

        if ($sec_answer === '') {
            $error = "Security answer is required.";
            $step  = 2;

        } elseif (!password_verify(strtolower($sec_answer), $pending['sec_answer_hash'])) {
            // Wrong answer — log as a fail and restart login from step 1
            logAttempt($pdo, $pending['id'], $pending['username'], 'fail');
            unset($_SESSION['2fa_pending_user']);

            $error = "Incorrect security answer. Please try again.";
            $step  = 1;

        } else {
            // Both checks passed — establish the real session
            logAttempt($pdo, $pending['id'], $pending['username'], 'success');
            unset($_SESSION['2fa_pending_user']);

            // Regenerate session ID on login to prevent session fixation attacks
            session_regenerate_id(true);

            $_SESSION['user_id']  = $pending['id'];
            $_SESSION['username'] = $pending['username'];
            $_SESSION['role']     = $pending['role'];

            // Redirect admin to admin dashboard, regular users to index
            if ($pending['role'] === 'admin') {
                header("Location: /admin/dashboard.php");
            } else {
                header("Location: /index.php");
            }
            exit();
        }
    }
}

// ---------------------------------------------------------------------------
// If step 2 is being rendered after a successful step 1 POST,
// load the pending user data for displaying the security question
// ---------------------------------------------------------------------------
$pending_user = $_SESSION['2fa_pending_user'] ?? null;
if ($step === 2 && !$pending_user) {
    // Guard: if somehow step is 2 but no pending data, reset
    $step = 1;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — MySite</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<div class="container mt-5" style="max-width: 460px;">

    <?php if ($registered): ?>
        <!-- Success alert shown after redirect from register.php -->
        <div class="alert alert-success">
            Account created! You can now log in.
        </div>
    <?php endif; ?>

    <?php if ($error === 'locked'): ?>
        <!-- ================================================================
             LOCKOUT ALERT with live JS countdown
             $lockout_expires is a Unix timestamp (PHP server time).
             JS computes remaining seconds client-side and counts down.
             When it hits 0, the form re-enables automatically.
        ================================================================ -->
        <div class="alert alert-danger" id="lockout-alert">
            <strong>Too many failed attempts.</strong><br>
            Try again in <span id="lockout-timer" class="fw-bold">--</span>.
        </div>
        <script>
            (function () {
                // Server-provided expiry as a Unix timestamp (seconds).
                // Multiplied by 1000 for JS Date (milliseconds).
                const expiresAt = <?= (int) $lockout_expires ?> * 1000;

                const timerEl = document.getElementById('lockout-timer');
                const submitBtn = document.querySelector('button[type="submit"]');

                // Disable the submit button while locked
                if (submitBtn) submitBtn.disabled = true;

                function tick() {
                    const remaining = Math.ceil((expiresAt - Date.now()) / 1000);

                    if (remaining <= 0) {
                        // Lockout expired — re-enable form and hide alert
                        timerEl.textContent = '0s';
                        document.getElementById('lockout-alert').style.display = 'none';
                        if (submitBtn) submitBtn.disabled = false;
                        return; // Stop ticking
                    }

                    // Format as Xs (e.g. "42s")
                    timerEl.textContent = remaining + 's';
                    setTimeout(tick, 1000);
                }

                tick(); // Start immediately
            })();
        </script>

    <?php elseif ($error): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($step === 1): ?>
    <!-- ================================================================
         STEP 1 — Username + Password
    ================================================================ -->
    <h2 class="mb-4">Log In</h2>

    <form method="POST" action="/login.php" novalidate>
        <!-- Hidden field tells the POST handler which step we're on -->
        <input type="hidden" name="step" value="1">

        <div class="mb-3">
            <label for="username" class="form-label">Username</label>
            <input
                type="text"
                class="form-control"
                id="username"
                name="username"
                value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                required
                autofocus
            >
        </div>

        <div class="mb-4">
            <label for="password" class="form-label">Password</label>
            <input
                type="password"
                class="form-control"
                id="password"
                name="password"
                required
            >
        </div>

        <button type="submit" class="btn btn-primary w-100">Continue</button>
    </form>

    <p class="text-center mt-3">
        Don't have an account? <a href="/register.php">Register</a>
    </p>

    <?php elseif ($step === 2 && $pending_user): ?>
    <!-- ================================================================
         STEP 2 — Security Question (2FA)
    ================================================================ -->
    <h2 class="mb-1">Security Check</h2>
    <p class="text-muted mb-4">Answer your security question to complete login.</p>

    <div class="mb-3 p-3 bg-light rounded border">
        <!-- Display the user's chosen security question -->
        <strong><?= htmlspecialchars($pending_user['sec_question']) ?></strong>
    </div>

    <form method="POST" action="/login.php" novalidate>
        <input type="hidden" name="step" value="2">

        <div class="mb-4">
            <label for="sec_answer" class="form-label">Your Answer</label>
            <input
                type="text"
                class="form-control"
                id="sec_answer"
                name="sec_answer"
                required
                autofocus
            >
            <div class="form-text">Not case-sensitive.</div>
        </div>

        <button type="submit" class="btn btn-primary w-100">Log In</button>
    </form>

    <p class="text-center mt-3">
        <a href="/login.php">← Back to login</a>
    </p>

    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>