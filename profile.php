<?php
/**
 * profile.php — User Profile Settings
 *
 * Purpose:
 *   Allows logged-in users to update their password and/or security Q&A.
 *   Both changes require the user's current password as confirmation.
 *
 * Flow:
 *   GET        → show profile form with current username/email displayed
 *   POST       → validate current password → apply requested changes → show result
 *
 * Rules:
 *   - Current password must be verified before any change is saved
 *   - New password must pass the same strength rules as registration
 *   - Security answer is stored lowercased + hashed (same as registration)
 *   - User can update password only, security Q&A only, or both at once
 *
 * Dependencies:
 *   - includes/db.php      (PDO connection via $pdo)
 *   - includes/auth.php    (requireLogin, getCurrentUser)
 *   - Bootstrap 5 CDN
 *
 * Environment: XAMPP Portable on localhost
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// ---------------------------------------------------------------------------
// Page requires login — redirect to login.php if no session
// ---------------------------------------------------------------------------
requireLogin();

$current_user = getCurrentUser();

// ---------------------------------------------------------------------------
// Security questions — same list as register.php for consistency
// ---------------------------------------------------------------------------
$security_questions = [
    "What is the name of your first pet?",
    "What city were you born in?",
    "What is your mother's maiden name?",
    "What was the name of your first school?",
    "What is your favorite childhood book?",
];

// ---------------------------------------------------------------------------
// Fetch full user row from DB (session only holds id, username, role)
// Needed to display email and current security question
// ---------------------------------------------------------------------------
$stmt = $pdo->prepare("
    SELECT id, username, email, password_hash, sec_question, sec_answer_hash
    FROM users
    WHERE id = :id
    LIMIT 1
");
$stmt->execute([':id' => $current_user['user_id']]);
$user = $stmt->fetch();

// Edge case: user row missing (deleted externally) — force logout
if (!$user) {
    session_destroy();
    header("Location: /login.php");
    exit();
}

// ---------------------------------------------------------------------------
// State: errors, success messages, old input for repopulation
// ---------------------------------------------------------------------------
$errors  = [];
$success = '';
$old     = ['sec_question' => $user['sec_question']]; // default to current

// ---------------------------------------------------------------------------
// POST: process form submission
// ---------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- Inputs ---
    $current_password = $_POST['current_password']  ?? '';
    $new_password     = $_POST['new_password']       ?? '';
    $confirm_password = $_POST['confirm_password']   ?? '';
    $sec_q            = trim($_POST['sec_question']  ?? '');
    $sec_answer       = trim($_POST['sec_answer']    ?? '');

    $old['sec_question'] = $sec_q;

    // --- Step 1: Verify current password before doing anything ---
    // This is mandatory regardless of what the user is changing.
    if ($current_password === '') {
        $errors['current_password'] = "Current password is required to make changes.";
    } elseif (!password_verify($current_password, $user['password_hash'])) {
        $errors['current_password'] = "Current password is incorrect.";
    }

    // --- Step 2: Validate new password (only if provided) ---
    // If the field is left blank, the password is not changed.
    $changing_password = $new_password !== '';

    if ($changing_password) {
        if (strlen($new_password) < 8) {
            $errors['new_password'] = "New password must be at least 8 characters.";
        } elseif (!preg_match('/[A-Z]/', $new_password)) {
            $errors['new_password'] = "New password must contain at least one uppercase letter.";
        } elseif (!preg_match('/[0-9]/', $new_password)) {
            $errors['new_password'] = "New password must contain at least one number.";
        } elseif (!preg_match('/[\W_]/', $new_password)) {
            $errors['new_password'] = "New password must contain at least one symbol.";
        } elseif ($new_password === $current_password) {
            // Prevent no-op password change
            $errors['new_password'] = "New password must be different from your current password.";
        }

        if ($confirm_password === '') {
            $errors['confirm_password'] = "Please confirm your new password.";
        } elseif ($new_password !== $confirm_password) {
            $errors['confirm_password'] = "Passwords do not match.";
        }
    }

    // --- Step 3: Validate security Q&A (only if either field is filled) ---
    // If both are blank, security Q&A is not changed.
    $changing_sec = $sec_q !== '' || $sec_answer !== '';

    if ($changing_sec) {
        if (!in_array($sec_q, $security_questions, true)) {
            $errors['sec_question'] = "Select a valid security question.";
        }
        if ($sec_answer === '') {
            $errors['sec_answer'] = "Security answer is required when updating the question.";
        }
    }

    // --- Step 4: Check that at least one change is being made ---
    if (empty($errors) && !$changing_password && !$changing_sec) {
        $errors['general'] = "No changes were made. Fill in at least one section.";
    }

    // --- Step 5: Apply changes if no errors ---
    if (empty($errors)) {

        // Build the SET clause dynamically based on what is being changed.
        // This avoids overwriting unchanged fields with empty values.
        $set_parts = [];
        $params    = [':id' => $user['id']];

        if ($changing_password) {
            $set_parts[]              = "password_hash = :password_hash";
            $params[':password_hash'] = password_hash($new_password, PASSWORD_DEFAULT);
        }

        if ($changing_sec) {
            $set_parts[]                = "sec_question = :sec_question";
            $set_parts[]                = "sec_answer_hash = :sec_answer_hash";
            $params[':sec_question']    = $sec_q;
            $params[':sec_answer_hash'] = password_hash(strtolower($sec_answer), PASSWORD_DEFAULT);
        }

        $sql = "UPDATE users SET " . implode(', ', $set_parts) . " WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        // Refresh the $user row so the form displays updated values
        $stmt2 = $pdo->prepare("SELECT id, username, email, password_hash, sec_question, sec_answer_hash FROM users WHERE id = :id LIMIT 1");
        $stmt2->execute([':id' => $user['id']]);
        $user = $stmt2->fetch();

        // Reset old input now that save succeeded
        $old = ['sec_question' => $user['sec_question']];

        $success = "Profile updated successfully.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile — Paradise Garden</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<div class="container mt-5" style="max-width: 560px;">

    <h2 class="mb-1">Profile Settings</h2>
    <p class="text-muted mb-4">
        Logged in as <strong><?= htmlspecialchars($user['username']) ?></strong>
        (<?= htmlspecialchars($user['email']) ?>)
    </p>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if (isset($errors['general'])): ?>
        <div class="alert alert-warning"><?= htmlspecialchars($errors['general']) ?></div>
    <?php endif; ?>

    <form method="POST" action="/profile.php" novalidate>

        <!-- ================================================================
             CURRENT PASSWORD — always required to confirm identity
        ================================================================ -->
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title">Confirm Identity</h5>

                <div class="mb-0">
                    <label for="current_password" class="form-label">Current Password <span class="text-danger">*</span></label>
                    <input
                        type="password"
                        class="form-control <?= isset($errors['current_password']) ? 'is-invalid' : '' ?>"
                        id="current_password"
                        name="current_password"
                        required
                    >
                    <?php if (isset($errors['current_password'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($errors['current_password']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ================================================================
             CHANGE PASSWORD — optional, leave blank to skip
        ================================================================ -->
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title">Change Password</h5>
                <p class="text-muted small">Leave blank to keep your current password.</p>

                <div class="mb-3">
                    <label for="new_password" class="form-label">New Password</label>
                    <input
                        type="password"
                        class="form-control <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>"
                        id="new_password"
                        name="new_password"
                    >
                    <div class="form-text">Min 8 chars · 1 uppercase · 1 number · 1 symbol</div>
                    <?php if (isset($errors['new_password'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($errors['new_password']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-0">
                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                    <input
                        type="password"
                        class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                        id="confirm_password"
                        name="confirm_password"
                    >
                    <?php if (isset($errors['confirm_password'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($errors['confirm_password']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ================================================================
             CHANGE SECURITY Q&A — optional, leave blank to skip
        ================================================================ -->
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title">Change Security Question</h5>
                <p class="text-muted small">
                    Current question: <em><?= htmlspecialchars($user['sec_question']) ?></em><br>
                    Leave blank to keep it unchanged.
                </p>

                <div class="mb-3">
                    <label for="sec_question" class="form-label">New Security Question</label>
                    <select
                        class="form-select <?= isset($errors['sec_question']) ? 'is-invalid' : '' ?>"
                        id="sec_question"
                        name="sec_question"
                    >
                        <option value="">— Keep current question —</option>
                        <?php foreach ($security_questions as $q): ?>
                            <option
                                value="<?= htmlspecialchars($q) ?>"
                                <?= (($old['sec_question'] ?? '') === $q) ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($q) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['sec_question'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($errors['sec_question']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-0">
                    <label for="sec_answer" class="form-label">New Security Answer</label>
                    <input
                        type="text"
                        class="form-control <?= isset($errors['sec_answer']) ? 'is-invalid' : '' ?>"
                        id="sec_answer"
                        name="sec_answer"
                    >
                    <div class="form-text">Not case-sensitive.</div>
                    <?php if (isset($errors['sec_answer'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($errors['sec_answer']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary w-100">Save Changes</button>

    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>