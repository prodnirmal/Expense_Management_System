<?php
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Settings';
$basePath  = '../';
$userId    = currentUserId();
$pdo       = getDBConnection();

// Fetch current user data
$stmt = $pdo->prepare("SELECT full_name, email, created_at FROM users WHERE user_id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    setFlash('error', 'User not found.');
    redirect('../logout.php');
}

$errors  = [];
$success = [];

$full_name = $user['full_name'];
$email     = $user['email'];

/* =========================================================
   Handle Profile Update
   ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');

    if ($full_name === '' || strlen($full_name) < 3) {
        $errors[] = 'Full name must be at least 3 characters.';
    }

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    // Check if email is taken by another user
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $stmt->execute([$email, $userId]);
        if ($stmt->fetch()) {
            $errors[] = 'This email is already used by another account.';
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "UPDATE users SET full_name = ?, email = ?, updated_at = NOW() WHERE user_id = ?"
        );
        if ($stmt->execute([$full_name, $email, $userId])) {
            // Update session
            $_SESSION['full_name'] = $full_name;
            $_SESSION['email']     = $email;
            setFlash('success', 'Profile updated successfully.');
            redirect('index.php');
        } else {
            $errors[] = 'Failed to update profile. Please try again.';
        }
    }
}

/* =========================================================
   Handle Password Change
   ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password     = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($current_password === '' || $new_password === '' || $confirm_password === '') {
        $errors[] = 'All password fields are required.';
    } elseif (strlen($new_password) < 6) {
        $errors[] = 'New password must be at least 6 characters.';
    } elseif ($new_password !== $confirm_password) {
        $errors[] = 'New passwords do not match.';
    } else {
        // Verify current password
        $stmt = $pdo->prepare("SELECT password FROM users WHERE user_id = ?");
        $stmt->execute([$userId]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($current_password, $row['password'])) {
            $errors[] = 'Current password is incorrect.';
        } else {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "UPDATE users SET password = ?, updated_at = NOW() WHERE user_id = ?"
            );
            if ($stmt->execute([$hashed, $userId])) {
                setFlash('success', 'Password changed successfully.');
                redirect('index.php');
            } else {
                $errors[] = 'Failed to change password. Please try again.';
            }
        }
    }
}

$flash = getFlash();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="main-content">
    <header class="top-header">
        <div class="header-left">
            <button class="menu-toggle" id="menuToggle">☰</button>
            <h1 class="page-title">Settings</h1>
        </div>
    </header>

    <div class="page-content">

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="settings-layout">

            <!-- Profile Information -->
            <div class="card">
                <div class="card-header">
                    <h3>Profile Information</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="" class="app-form" novalidate>
                        <input type="hidden" name="action" value="update_profile">

                        <div class="form-group">
                            <label for="full_name">Full Name</label>
                            <input type="text" id="full_name" name="full_name"
                                   value="<?= e($full_name) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email"
                                   value="<?= e($email) ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Member Since</label>
                            <input type="text" value="<?= date('d M Y', strtotime($user['created_at'])) ?>" disabled>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Change Password -->
            <div class="card">
                <div class="card-header">
                    <h3>Change Password</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="" class="app-form" novalidate>
                        <input type="hidden" name="action" value="change_password">

                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password"
                                   placeholder="Enter current password" required>
                        </div>

                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password"
                                   placeholder="Minimum 6 characters" required>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password"
                                   placeholder="Re-enter new password" required>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Update Password</button>
                        </div>
                    </form>
                </div>
            </div>

        </div>

        <!-- Account Info Card -->
        <div class="card mt-24">
            <div class="card-header">
                <h3>Account</h3>
            </div>
            <div class="card-body">
                <div class="account-info">
                    <div class="account-row">
                        <span class="label">User ID</span>
                        <span>#<?= (int)$userId ?></span>
                    </div>
                    <div class="account-row">
                        <span class="label">Email</span>
                        <span><?= e($user['email']) ?></span>
                    </div>
                    <div class="account-row">
                        <span class="label">Account Created</span>
                        <span><?= date('d M Y, h:i A', strtotime($user['created_at'])) ?></span>
                    </div>
                </div>

                <div class="account-actions mt-24">
                    <a href="<?= $basePath ?>logout.php" class="btn btn-outline btn-danger-outline">
                        Logout
                    </a>
                </div>
            </div>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>