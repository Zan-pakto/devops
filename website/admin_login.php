<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

if (is_student()) {
    render_access_denied(
        'Administration Sign-In Restricted',
        'You are signed in as a Student (' . htmlspecialchars($_SESSION['user']['username']) . '). Please sign out before signing into the Administration Console.',
        'index.php',
        'Return to Student Portal',
        'admin'
    );
}

if (is_admin()) {
    header('Location: admin.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = 'admin'");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'         => $user['id'],
            'username'   => $user['username'],
            'full_name'  => $user['full_name'],
            'email'      => $user['email'],
            'department' => $user['department'],
            'role'       => 'admin'
        ];
        header('Location: admin.php');
        exit;
    } else {
        $error = 'Invalid administrator username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CampusVoice Admin — Coordinator Sign In</title>
  <link rel="stylesheet" href="style.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="admin-auth-body">
  <div class="admin-auth-box">
    <div class="admin-auth-header">
      <div class="logo-mark admin-mark">CA</div>
      <h1>CampusVoice Admin</h1>
      <p>Grievance Redressal Coordinator Console</p>
    </div>

    <?php if ($error): ?>
      <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="admin_login.php" class="auth-form">
      <div class="form-group">
        <label for="username">Coordinator Username</label>
        <input type="text" id="username" name="username" placeholder="admin" required autofocus>
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="Enter coordinator password" required>
      </div>
      <button type="submit" class="btn btn-admin btn-full">Sign In to Admin Desk</button>
    </form>

    <div class="demo-hint">
      <strong>Demo Coordinator:</strong> Username <code>admin</code> &middot; Password <code>Admin@2026</code>
    </div>

    <div class="admin-auth-footer">
      <a href="index.php">&larr; Student Portal</a>
    </div>
  </div>
</body>
</html>
