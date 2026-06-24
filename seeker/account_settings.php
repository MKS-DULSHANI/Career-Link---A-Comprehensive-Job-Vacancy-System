<?php
// seeker/account_settings.php
require_once '../config/db_connect.php';
require_once '../includes/auth_check.php';
requireRole('seeker');

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// 1. UPDATE OPERATION (Change Name or Password)
if (isset($_POST['update_account'])) {
    $new_name = trim($_POST['name']);
    $new_password = $_POST['new_password'];
    
    // Check if they want to update their password too
    if (!empty($new_password)) {
        // Hash the new password before saving
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET name = ?, password = ? WHERE id = ?");
        
        if ($stmt->execute([$new_name, $hashed_password, $user_id])) {
            $_SESSION['name'] = $new_name; // Update the session so the navbar changes instantly
            $message = "Account updated successfully (with new password).";
        } else {
            $error = "Failed to update account.";
        }
    } else {
        // Just update the name
        $stmt = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
        
        if ($stmt->execute([$new_name, $user_id])) {
            $_SESSION['name'] = $new_name; 
            $message = "Account name updated successfully.";
        } else {
            $error = "Failed to update account.";
        }
    }
}

// 2. DELETE OPERATION (Remove Account Completely)
if (isset($_POST['delete_account'])) {
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    if ($stmt->execute([$user_id])) {
        // Destroy their session so they are logged out
        session_unset();
        session_destroy();
        // Redirect them to the public homepage
        header("Location: ../index.php");
        exit();
    } else {
        $error = "Failed to delete account.";
    }
}

// Read current data to display in the form
$stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

include '../includes/header.php'; 
?>

<style>
    .settings-wrapper { padding: 4rem 5%; min-height: 75vh; background-color: #f4f7f6; display: flex; justify-content: center; }
    .settings-card { background: var(--white); padding: 3rem; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); width: 100%; max-width: 500px; border-top: 4px solid var(--primary-color); }
    .form-group { margin-bottom: 1.5rem; }
    .form-group label { display: block; font-weight: 600; color: #334155; margin-bottom: 0.5rem; }
    .form-control { width: 100%; padding: 14px; border: 1px solid #e2e8f0; border-radius: 8px; background-color: #f8fafc; font-size: 1rem; font-family: inherit; }
    .btn-submit { background: var(--primary-color); color: white; border: none; padding: 14px; width: 100%; border-radius: 8px; font-size: 1.1rem; font-weight: 600; cursor: pointer; margin-bottom: 1rem; }
    .btn-danger { background: white; color: #dc2626; border: 2px solid #dc2626; padding: 14px; width: 100%; border-radius: 8px; font-size: 1.1rem; font-weight: 600; cursor: pointer; transition: 0.3s; }
    .btn-danger:hover { background: #fee2e2; }
    .alert { padding: 15px; border-radius: 8px; margin-bottom: 1.5rem; font-weight: 600; text-align: center; }
</style>

<main class="settings-wrapper">
    <div class="settings-card">
        <h2 style="text-align: center; margin-bottom: 2rem;">Account Settings</h2>

        <?php if($error): ?><div class="alert" style="background: #fee2e2; color: #b91c1c;"><?php echo $error; ?></div><?php endif; ?>
        <?php if($message): ?><div class="alert" style="background: #dcfce7; color: #15803d;"><?php echo $message; ?></div><?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Email Address (Cannot be changed)</label>
                <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled style="background: #e2e8f0; cursor: not-allowed;">
            </div>

            <div class="form-group">
                <label>Update Name</label>
                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
            </div>

            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" class="form-control" placeholder="Leave blank to keep current password">
            </div>

            <button type="submit" name="update_account" class="btn-submit">Update Account</button>
        </form>

        <hr style="margin: 2rem 0; border: 0; border-top: 1px solid #e2e8f0;">

        <form method="POST" action="" onsubmit="return confirm('Are you absolutely sure you want to delete your account? This action cannot be undone.');">
            <button type="submit" name="delete_account" class="btn-danger">Delete My Account</button>
        </form>
    </div>
</main>

<?php include '../includes/footer.php'; ?>