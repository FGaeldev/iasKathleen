<?php
/**
 * admin/dashboard.php — Admin Control Panel
 *
 * Purpose:
 *   Admin-only page with three sections:
 *     1. Add New User    — create accounts directly (any role)
 *     2. Users Table     — view all users, edit role, delete
 *     3. Login Logs      — view all login attempts with result + IP
 *
 * Flow:
 *   GET                      → display all three sections
 *   POST action=add_user     → validate + insert new user
 *   POST action=edit_role    → update a user's role
 *   POST action=delete_user  → delete a user (cannot delete self)
 *
 * Dependencies:
 *   - ../includes/db.php      (PDO connection via $pdo)
 *   - ../includes/auth.php    (requireAdmin)
 *   - Bootstrap 5 CDN
 *
 * Environment: XAMPP Portable on localhost
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$current_user = getCurrentUser();

$security_questions = [
    "What is the name of your first pet?",
    "What city were you born in?",
    "What is your mother's maiden name?",
    "What was the name of your first school?",
    "What is your favorite childhood book?",
];

$add_errors  = [];
$add_success = '';
$action_msg  = '';
$add_old     = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    if ($action === 'add_user') {

        $username   = trim($_POST['username']    ?? '');
        $email      = trim($_POST['email']       ?? '');
        $password   = $_POST['password']         ?? '';
        $role       = $_POST['role']             ?? 'user';
        $sec_q      = trim($_POST['sec_question'] ?? '');
        $sec_answer = trim($_POST['sec_answer']   ?? '');

        $add_old = compact('username', 'email', 'role', 'sec_q');

        if ($username === '') {
            $add_errors['username'] = "Username is required.";
        } elseif (strlen($username) > 50) {
            $add_errors['username'] = "Username must be 50 characters or fewer.";
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $add_errors['username'] = "Letters, numbers, and underscores only.";
        }

        if ($email === '') {
            $add_errors['email'] = "Email is required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $add_errors['email'] = "Enter a valid email address.";
        }

        if ($password === '') {
            $add_errors['password'] = "Password is required.";
        } elseif (strlen($password) < 8) {
            $add_errors['password'] = "Minimum 8 characters.";
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $add_errors['password'] = "Need at least one uppercase letter.";
        } elseif (!preg_match('/[0-9]/', $password)) {
            $add_errors['password'] = "Need at least one number.";
        } elseif (!preg_match('/[\W_]/', $password)) {
            $add_errors['password'] = "Need at least one symbol.";
        }

        if (!in_array($role, ['user', 'admin'], true)) {
            $add_errors['role'] = "Invalid role selected.";
        }

        if (!in_array($sec_q, $security_questions, true)) {
            $add_errors['sec_question'] = "Select a valid security question.";
        }

        if ($sec_answer === '') {
            $add_errors['sec_answer'] = "Security answer is required.";
        }

        if (empty($add_errors)) {
            $stmt = $pdo->prepare(
                "SELECT id FROM users WHERE username = :username OR email = :email LIMIT 1"
            );
            $stmt->execute([':username' => $username, ':email' => $email]);
            if ($stmt->fetch()) {
                $stmt2 = $pdo->prepare("SELECT id FROM users WHERE username = :u LIMIT 1");
                $stmt2->execute([':u' => $username]);
                if ($stmt2->fetch()) {
                    $add_errors['username'] = "Username already taken.";
                } else {
                    $add_errors['email'] = "Email already registered.";
                }
            }
        }

        if (empty($add_errors)) {
            $stmt = $pdo->prepare("
                INSERT INTO users (username, email, password_hash, sec_question, sec_answer_hash, role)
                VALUES (:username, :email, :password_hash, :sec_question, :sec_answer_hash, :role)
            ");
            $stmt->execute([
                ':username'        => $username,
                ':email'           => $email,
                ':password_hash'   => password_hash($password, PASSWORD_DEFAULT),
                ':sec_question'    => $sec_q,
                ':sec_answer_hash' => password_hash(strtolower($sec_answer), PASSWORD_DEFAULT),
                ':role'            => $role,
            ]);

            $add_success = "User \"" . htmlspecialchars($username) . "\" created successfully.";
            $add_old     = [];
        }

    } elseif ($action === 'edit_role') {

        $target_id = (int) ($_POST['user_id'] ?? 0);
        $new_role  = $_POST['new_role'] ?? '';

        if ($target_id === (int) $current_user['user_id']) {
            $action_msg = "error|You cannot change your own role.";
        } elseif (!in_array($new_role, ['user', 'admin'], true)) {
            $action_msg = "error|Invalid role value.";
        } else {
            $stmt = $pdo->prepare("UPDATE users SET role = :role WHERE id = :id");
            $stmt->execute([':role' => $new_role, ':id' => $target_id]);
            $action_msg = "success|Role updated.";
        }

    } elseif ($action === 'delete_user') {

        $target_id = (int) ($_POST['user_id'] ?? 0);

        if ($target_id === (int) $current_user['user_id']) {
            $action_msg = "error|You cannot delete your own account.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
            $stmt->execute([':id' => $target_id]);
            $action_msg = "success|User deleted.";
        }
    }
}

$users = $pdo->query("
    SELECT id, username, email, role, created_at
    FROM users
    ORDER BY created_at DESC
")->fetchAll();

$logs = $pdo->query("
    SELECT
        ll.id,
        ll.attempted_username,
        ll.result,
        ll.ip_address,
        ll.attempted_at,
        u.username AS matched_username
    FROM login_logs ll
    LEFT JOIN users u ON ll.user_id = u.id
    ORDER BY ll.attempted_at DESC
    LIMIT 100
")->fetchAll();

$action_type = '';
$action_text = '';
if ($action_msg) {
    [$action_type, $action_text] = explode('|', $action_msg, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — MySite</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        /* Sticky thead in scrollable logs table — must have a solid bg or rows bleed through */
        #logsTable thead th {
            position: sticky;
            top: 0;
            background-color: #36454F;  /* --color-charcoal */
            color: #EADDCB;             /* --color-cream */
            z-index: 2;
        }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="container mt-4 mb-5">

    <h2 class="mb-1">Admin Dashboard</h2>
    <p class="text-muted mb-4">Logged in as <strong><?= htmlspecialchars($current_user['username']) ?></strong></p>

    <?php if ($action_type === 'success'): ?>
        <div class="alert alert-success"><?= htmlspecialchars($action_text) ?></div>
    <?php elseif ($action_type === 'error'): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($action_text) ?></div>
    <?php endif; ?>

    <!-- ====================================================================
         SECTION 1: ADD NEW USER (toggleable)
    ==================================================================== -->
    <div class="card mb-5">
        <div class="card-body">

            <!-- Header: title + toggle button -->
            <div class="d-flex justify-content-between align-items-center"
                 style="border-bottom: 1px solid var(--color-sage); padding-bottom: 0.5rem; margin-bottom: 0;">
                <h5 class="mb-0" style="color: var(--color-charcoal); font-weight: bold;">Add New User</h5>
                <button
                    class="btn btn-secondary btn-sm"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#addUserCollapse"
                    aria-expanded="<?php echo (!empty($add_errors) || $add_success) ? 'true' : 'false'; ?>"
                    aria-controls="addUserCollapse"
                    id="addUserToggleBtn"
                >
                    <span id="addUserToggleLabel">
                        <?php echo (!empty($add_errors) || $add_success) ? '&#8722; Collapse' : '&#43; New User'; ?>
                    </span>
                </button>
            </div>

            <!-- Collapsible body — auto-opens when there are errors or a success msg -->
            <div class="collapse <?php echo (!empty($add_errors) || $add_success) ? 'show' : ''; ?>"
                 id="addUserCollapse">
                <div class="pt-3">

                <?php if ($add_success): ?>
                    <div class="alert alert-success"><?= $add_success ?></div>
                <?php endif; ?>

                <form method="POST" action="/admin/dashboard.php" novalidate>
                <input type="hidden" name="action" value="add_user">

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Username</label>
                        <input
                            type="text"
                            class="form-control <?= isset($add_errors['username']) ? 'is-invalid' : '' ?>"
                            name="username"
                            value="<?= htmlspecialchars($add_old['username'] ?? '') ?>"
                            maxlength="50"
                        >
                        <?php if (isset($add_errors['username'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($add_errors['username']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Email</label>
                        <input
                            type="email"
                            class="form-control <?= isset($add_errors['email']) ? 'is-invalid' : '' ?>"
                            name="email"
                            value="<?= htmlspecialchars($add_old['email'] ?? '') ?>"
                        >
                        <?php if (isset($add_errors['email'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($add_errors['email']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Password</label>
                        <input
                            type="password"
                            class="form-control <?= isset($add_errors['password']) ? 'is-invalid' : '' ?>"
                            name="password"
                        >
                        <div class="form-text">Min 8 · 1 uppercase · 1 number · 1 symbol</div>
                        <?php if (isset($add_errors['password'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($add_errors['password']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Role</label>
                        <select
                            class="form-select <?= isset($add_errors['role']) ? 'is-invalid' : '' ?>"
                            name="role"
                        >
                            <option value="user"  <?= (($add_old['role'] ?? 'user') === 'user')  ? 'selected' : '' ?>>User</option>
                            <option value="admin" <?= (($add_old['role'] ?? '') === 'admin') ? 'selected' : '' ?>>Admin</option>
                        </select>
                        <?php if (isset($add_errors['role'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($add_errors['role']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Security Question</label>
                        <select
                            class="form-select <?= isset($add_errors['sec_question']) ? 'is-invalid' : '' ?>"
                            name="sec_question"
                        >
                            <option value="">— Select a question —</option>
                            <?php foreach ($security_questions as $q): ?>
                                <option
                                    value="<?= htmlspecialchars($q) ?>"
                                    <?= (($add_old['sec_q'] ?? '') === $q) ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($q) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($add_errors['sec_question'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($add_errors['sec_question']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Security Answer</label>
                        <input
                            type="text"
                            class="form-control <?= isset($add_errors['sec_answer']) ? 'is-invalid' : '' ?>"
                            name="sec_answer"
                        >
                        <div class="form-text">Not case-sensitive.</div>
                        <?php if (isset($add_errors['sec_answer'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($add_errors['sec_answer']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">Create User</button>
                    </div>

                </div>
            </form>

                </div><!-- /.pt-3 -->
            </div><!-- /#addUserCollapse -->

        </div><!-- /.card-body -->
    </div><!-- /.card -->

    <!-- ====================================================================
         SECTION 2: USERS TABLE
    ==================================================================== -->
    <div class="card mb-5">
        <div class="card-body">
            <h5 class="card-title">All Users (<?= count($users) ?>)</h5>

            <?php if (empty($users)): ?>
                <p class="text-muted">No users found.</p>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Registered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= $u['id'] ?></td>
                            <td><?= htmlspecialchars($u['username']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td>
                                <span class="badge <?= $u['role'] === 'admin' ? 'bg-primary' : 'bg-secondary' ?>">
                                    <?= htmlspecialchars($u['role']) ?>
                                </span>
                            </td>
                            <td><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                            <td>
                                <?php if ((int)$u['id'] !== (int)$current_user['user_id']): ?>

                                    <form method="POST" action="/admin/dashboard.php" class="d-inline">
                                        <input type="hidden" name="action"   value="edit_role">
                                        <input type="hidden" name="user_id"  value="<?= $u['id'] ?>">
                                        <input type="hidden" name="new_role" value="<?= $u['role'] === 'admin' ? 'user' : 'admin' ?>">
                                        <button
                                            type="submit"
                                            class="btn btn-secondary btn-sm"
                                            onclick="return confirm('Change role for <?= htmlspecialchars($u['username']) ?>?')"
                                        >
                                            Make <?= $u['role'] === 'admin' ? 'User' : 'Admin' ?>
                                        </button>
                                    </form>

                                    <form method="POST" action="/admin/dashboard.php" class="d-inline ms-1">
                                        <input type="hidden" name="action"  value="delete_user">
                                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                        <button
                                            type="submit"
                                            class="btn btn-danger btn-sm"
                                            onclick="return confirm('Delete <?= htmlspecialchars($u['username']) ?>? This cannot be undone.')"
                                        >
                                            Delete
                                        </button>
                                    </form>

                                <?php else: ?>
                                    <span class="text-muted small">You</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ====================================================================
         SECTION 3: LOGIN LOGS
    ==================================================================== -->
    <div class="card">
        <div class="card-body">
            <h5 class="card-title">Login Logs</h5>

            <?php if (empty($logs)): ?>
                <p class="text-muted">No login attempts recorded yet.</p>
            <?php else: ?>
            <!-- Fixed height shows ~10 rows then scrolls. thead stays sticky. -->
            <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                <table class="table admin-table mb-0" id="logsTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Attempted Username</th>
                            <th>Result</th>
                            <th>IP Address</th>
                            <th>Timestamp</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?= $log['id'] ?></td>
                            <td><?= htmlspecialchars($log['attempted_username']) ?></td>
                            <td>
                                <?php
                                $badge_class = match($log['result']) {
                                    'success' => 'bg-success',
                                    'fail'    => 'bg-danger',
                                    'locked'  => 'bg-warning text-dark',
                                    default   => 'bg-secondary',
                                };
                                ?>
                                <span class="badge <?= $badge_class ?>">
                                    <?= htmlspecialchars($log['result']) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($log['ip_address']) ?></td>
                            <td><?= date('M j, Y g:i A', strtotime($log['attempted_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Flip the toggle button label when the Add New User collapse opens/closes
    (function () {
        const collapseEl = document.getElementById('addUserCollapse');
        const labelEl    = document.getElementById('addUserToggleLabel');
        if (!collapseEl || !labelEl) return;

        collapseEl.addEventListener('show.bs.collapse', function () {
            labelEl.innerHTML = '&#8722; Collapse';
        });
        collapseEl.addEventListener('hide.bs.collapse', function () {
            labelEl.innerHTML = '&#43; New User';
        });
    })();
</script>
</body>
</html>