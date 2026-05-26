<?php
/**
 * register.php — User Registration
 *
 * Purpose:
 *   Handles new user sign-up. Collects username, email, password,
 *   and a security question + answer for 2FA during login.
 *
 * Flow:
 *   GET  → show empty registration form
 *   POST → validate input → hash password + answer → insert into DB → redirect to login
 *
 * Dependencies:
 *   - includes/db.php      (PDO connection via $pdo)
 *   - includes/auth.php    (isLoggedIn, redirect if already logged in)
 *   - Bootstrap 5 CDN      (layout and form styling)
 *
 * Environment: XAMPP Portable on localhost
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// ---------------------------------------------------------------------------
// If already logged in, no reason to be on register page — send to index
// ---------------------------------------------------------------------------
if (isLoggedIn()) {
    header("Location: /index.php");
    exit();
}

// ---------------------------------------------------------------------------
// Security questions available in the dropdown.
// Stored as plain text in the DB (sec_question column).
// Only the ANSWER is hashed.
// ---------------------------------------------------------------------------
$security_questions = [
    "What is the name of your first pet?",
    "What city were you born in?",
    "What is your mother's maiden name?",
    "What was the name of your first school?",
    "What is your favorite childhood book?",
];

// ---------------------------------------------------------------------------
// Holds validation error messages to display on the form.
// Holds old input values so the form doesn't clear on error.
// ---------------------------------------------------------------------------
$errors   = [];
$old      = [];

// ---------------------------------------------------------------------------
// POST: process form submission
// ---------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- Sanitize and capture inputs ---
    // trim() removes accidental whitespace. htmlspecialchars is for display safety.
    // PDO prepared statements handle SQL injection separately.
    $username   = trim($_POST['username']   ?? '');
    $email      = trim($_POST['email']      ?? '');
    $password   = $_POST['password']        ?? '';   // Do NOT trim passwords
    $confirm_pw = $_POST['confirm_password'] ?? '';
    $sec_q      = trim($_POST['sec_question'] ?? '');
    $sec_answer = trim($_POST['sec_answer']   ?? '');

    // Preserve old values for form repopulation (never repopulate passwords)
    $old = compact('username', 'email', 'sec_q');

    // --- Validate: username ---
    if ($username === '') {
        $errors['username'] = "Username is required.";
    } elseif (strlen($username) > 50) {
        $errors['username'] = "Username must be 50 characters or fewer.";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors['username'] = "Username may only contain letters, numbers, and underscores.";
    }

    // --- Validate: email ---
    if ($email === '') {
        $errors['email'] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Enter a valid email address.";
    }

    // --- Validate: password strength ---
    // Rules from architecture: min 8 chars, 1 uppercase, 1 number, 1 symbol
    if ($password === '') {
        $errors['password'] = "Password is required.";
    } elseif (strlen($password) < 8) {
        $errors['password'] = "Password must be at least 8 characters.";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $errors['password'] = "Password must contain at least one uppercase letter.";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errors['password'] = "Password must contain at least one number.";
    } elseif (!preg_match('/[\W_]/', $password)) {
        // \W matches any non-word character (symbols); _ is included explicitly
        $errors['password'] = "Password must contain at least one symbol.";
    }

    // --- Validate: confirm password ---
    if ($confirm_pw === '') {
        $errors['confirm_password'] = "Please confirm your password.";
    } elseif ($password !== $confirm_pw) {
        $errors['confirm_password'] = "Passwords do not match.";
    }

    // --- Validate: security question ---
    if (!in_array($sec_q, $security_questions, true)) {
        $errors['sec_question'] = "Select a valid security question.";
    }

    // --- Validate: security answer ---
    if ($sec_answer === '') {
        $errors['sec_answer'] = "Security answer is required.";
    }

    // --- If no errors, check for duplicate username/email then insert ---
    if (empty($errors)) {

        // Check for existing username or email in one query
        $stmt = $pdo->prepare(
            "SELECT id FROM users WHERE username = :username OR email = :email LIMIT 1"
        );
        $stmt->execute([':username' => $username, ':email' => $email]);
        $existing = $stmt->fetch();

        if ($existing) {
            // We don't reveal WHICH field is taken for minor privacy benefit,
            // but for a local school project it's fine to be specific.
            // Check individually to give the right error.
            $stmt2 = $pdo->prepare("SELECT id FROM users WHERE username = :username LIMIT 1");
            $stmt2->execute([':username' => $username]);
            if ($stmt2->fetch()) {
                $errors['username'] = "Username already taken.";
            } else {
                $errors['email'] = "Email already registered.";
            }
        }
    }

    // --- Final insert if still no errors ---
    if (empty($errors)) {

        // Hash both password and security answer before storing.
        // PASSWORD_DEFAULT uses bcrypt — secure and auto-handles salt.
        $password_hash   = password_hash($password, PASSWORD_DEFAULT);
        $sec_answer_hash = password_hash(strtolower($sec_answer), PASSWORD_DEFAULT);
        // strtolower on answer so "Blue" and "blue" both match at login

        $stmt = $pdo->prepare("
            INSERT INTO users (username, email, password_hash, sec_question, sec_answer_hash, role)
            VALUES (:username, :email, :password_hash, :sec_question, :sec_answer_hash, 'user')
        ");

        $stmt->execute([
            ':username'       => $username,
            ':email'          => $email,
            ':password_hash'  => $password_hash,
            ':sec_question'   => $sec_q,
            ':sec_answer_hash'=> $sec_answer_hash,
        ]);

        // Redirect to login with a success flag so login.php can show a message
        header("Location: /login.php?registered=1");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — Paradise Garden</title>
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<!-- ========== NAVBAR ========== -->
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<!-- ========== REGISTER FORM ========== -->
<div class="container mt-5" style="max-width: 520px;">
    <h2 class="mb-4">Create Account</h2>

    <form method="POST" action="/register.php" novalidate>

        <!-- Username -->
        <div class="mb-3">
            <label for="username" class="form-label">Username</label>
            <input
                type="text"
                class="form-control <?= isset($errors['username']) ? 'is-invalid' : '' ?>"
                id="username"
                name="username"
                value="<?= htmlspecialchars($old['username'] ?? '') ?>"
                maxlength="50"
                required
            >
            <?php if (isset($errors['username'])): ?>
                <div class="invalid-feedback"><?= htmlspecialchars($errors['username']) ?></div>
            <?php endif; ?>
        </div>

        <!-- Email -->
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input
                type="email"
                class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                id="email"
                name="email"
                value="<?= htmlspecialchars($old['email'] ?? '') ?>"
                required
            >
            <?php if (isset($errors['email'])): ?>
                <div class="invalid-feedback"><?= htmlspecialchars($errors['email']) ?></div>
            <?php endif; ?>
        </div>

        <!-- Password -->
        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input
                type="password"
                class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                id="password"
                name="password"
                required
            >
            <div class="form-text">Min 8 chars · 1 uppercase · 1 number · 1 symbol</div>
            <?php if (isset($errors['password'])): ?>
                <div class="invalid-feedback"><?= htmlspecialchars($errors['password']) ?></div>
            <?php endif; ?>
        </div>

        <!-- Confirm Password -->
        <div class="mb-3">
            <label for="confirm_password" class="form-label">Confirm Password</label>
            <input
                type="password"
                class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                id="confirm_password"
                name="confirm_password"
                required
            >
            <?php if (isset($errors['confirm_password'])): ?>
                <div class="invalid-feedback"><?= htmlspecialchars($errors['confirm_password']) ?></div>
            <?php endif; ?>
        </div>

        <!-- Security Question -->
        <div class="mb-3">
            <label for="sec_question" class="form-label">Security Question</label>
            <select
                class="form-select <?= isset($errors['sec_question']) ? 'is-invalid' : '' ?>"
                id="sec_question"
                name="sec_question"
                required
            >
                <option value="">— Select a question —</option>
                <?php foreach ($security_questions as $q): ?>
                    <option
                        value="<?= htmlspecialchars($q) ?>"
                        <?= (($old['sec_q'] ?? '') === $q) ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($q) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['sec_question'])): ?>
                <div class="invalid-feedback"><?= htmlspecialchars($errors['sec_question']) ?></div>
            <?php endif; ?>
        </div>

        <!-- Security Answer -->
        <div class="mb-4">
            <label for="sec_answer" class="form-label">Security Answer</label>
            <input
                type="text"
                class="form-control <?= isset($errors['sec_answer']) ? 'is-invalid' : '' ?>"
                id="sec_answer"
                name="sec_answer"
                required
            >
            <div class="form-text">Not case-sensitive.</div>
            <?php if (isset($errors['sec_answer'])): ?>
                <div class="invalid-feedback"><?= htmlspecialchars($errors['sec_answer']) ?></div>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary w-100">Register</button>

    </form>

    <p class="text-center mt-3">
        Already have an account? <a href="/login.php">Log in</a>
    </p>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>