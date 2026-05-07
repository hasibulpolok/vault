<?php
require_once __DIR__ . '/../config.php';
$pageTitle = 'User Management — ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$db   = getDB();
$csrf = generateCsrfToken();
$message = '';
$error   = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name    = trim($_POST['name'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $pass    = $_POST['password'] ?? '';
        $role    = in_array($_POST['role'] ?? '', ['admin','user']) ? $_POST['role'] : 'user';

        if (!$name || !$email || !$pass) {
            $error = 'Name, email, and password are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } elseif (strlen($pass) < 8) {
            $error = 'Password must be at least 8 characters.';
        } else {
            try {
                $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
                $db->prepare("INSERT INTO users (name, email, password, role) VALUES (?,?,?,?)")
                   ->execute([$name, $email, $hash, $role]);
                $message = "User '$name' created successfully.";
            } catch (PDOException $e) {
                $error = 'Email already exists.';
            }
        }
    }

    if ($action === 'toggle') {
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid !== $currentUser['id']) { // Can't deactivate yourself
            $db->prepare("UPDATE users SET is_active = 1 - is_active WHERE id = ?")->execute([$uid]);
            $message = 'User status updated.';
        }
    }

    if ($action === 'delete') {
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid !== $currentUser['id']) {
            $db->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);
            $message = 'User deleted.';
        } else {
            $error = "You can't delete your own account.";
        }
    }

    if ($action === 'reset_password') {
        $uid  = (int)($_POST['user_id'] ?? 0);
        $pass = $_POST['new_password'] ?? '';
        if (strlen($pass) < 8) {
            $error = 'Password must be at least 8 characters.';
        } else {
            $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
            $db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $uid]);
            $message = 'Password reset successfully.';
        }
    }
}

$users = $db->query("SELECT u.*, (SELECT COUNT(*) FROM media m WHERE m.uploaded_by=u.id) as media_count
                     FROM users u ORDER BY u.created_at DESC")->fetchAll();
?>

<div class="page-header">
    <div>
        <h1>User Management</h1>
        <p><?= count($users) ?> user<?= count($users) !== 1 ? 's' : '' ?> in the system.</p>
    </div>
    <button class="btn btn-primary" data-modal="createUserModal">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Add User
    </button>
</div>

<?php if ($message): ?>
<div class="alert alert-success">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
    <?= htmlspecialchars($message) ?>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-error">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>User</th>
                <th>Role</th>
                <th>Status</th>
                <th>Media</th>
                <th>Last Login</th>
                <th>Joined</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div class="user-avatar" style="width:32px;height:32px;font-size:13px;flex-shrink:0;">
                            <?= strtoupper(substr($u['name'], 0, 1)) ?>
                        </div>
                        <div>
                            <div style="font-weight:600;font-size:14px;"><?= htmlspecialchars($u['name']) ?></div>
                            <div style="font-size:12px;color:var(--text-muted);"><?= htmlspecialchars($u['email']) ?></div>
                        </div>
                    </div>
                </td>
                <td><span class="badge badge-<?= $u['role'] ?>"><?= $u['role'] ?></span></td>
                <td>
                    <span style="font-size:12px;color:<?= $u['is_active'] ? 'var(--success)' : 'var(--danger)' ?>;">
                        <?= $u['is_active'] ? '● Active' : '● Inactive' ?>
                    </span>
                </td>
                <td><?= number_format($u['media_count']) ?></td>
                <td style="font-size:12px;color:var(--text-muted);">
                    <?= $u['last_login'] ? date('M j, Y', strtotime($u['last_login'])) : 'Never' ?>
                </td>
                <td style="font-size:12px;color:var(--text-muted);"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                <td>
                    <div style="display:flex;gap:6px;">
                        <?php if ($u['id'] !== $currentUser['id']): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <button type="submit" class="btn btn-ghost btn-sm">
                                <?= $u['is_active'] ? 'Disable' : 'Enable' ?>
                            </button>
                        </form>
                        <button class="btn btn-ghost btn-sm" onclick="showResetModal(<?= $u['id'] ?>, '<?= htmlspecialchars($u['name'], ENT_QUOTES) ?>')">
                            Reset PW
                        </button>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm"
                                    data-confirm="Delete user '<?= htmlspecialchars($u['name'], ENT_QUOTES) ?>'? This will also delete all their uploaded media.">
                                Delete
                            </button>
                        </form>
                        <?php else: ?>
                        <span style="font-size:12px;color:var(--text-muted);">You</span>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Create User Modal -->
<div class="modal-backdrop" id="createUserModal">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">Add New User</div>
            <button class="modal-close">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <input type="hidden" name="action" value="create">
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="name" required placeholder="John Doe">
            </div>
            <div class="form-group">
                <label>Email Address *</label>
                <input type="email" name="email" required placeholder="john@example.com">
            </div>
            <div class="form-group">
                <label>Password * (min 8 characters)</label>
                <input type="password" name="password" required minlength="8" placeholder="••••••••">
            </div>
            <div class="form-group">
                <label>Role</label>
                <select name="role">
                    <option value="user">User (view only)</option>
                    <option value="admin">Admin (full access)</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Create User</button>
        </form>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal-backdrop" id="resetPwModal">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">Reset Password — <span id="resetUserName"></span></div>
            <button class="modal-close">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="user_id" id="resetUserId">
            <div class="form-group">
                <label>New Password (min 8 characters)</label>
                <input type="password" name="new_password" required minlength="8" placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Reset Password</button>
        </form>
    </div>
</div>

<script>
function showResetModal(userId, userName) {
    document.getElementById('resetUserId').value = userId;
    document.getElementById('resetUserName').textContent = userName;
    document.getElementById('resetPwModal').classList.add('active');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
