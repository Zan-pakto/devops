<?php
// ==============================================================================
// Session & Role-Based Access Control (Strict Student / Admin Isolation)
// ==============================================================================

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function is_student(): bool {
    return isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'student';
}

function is_admin(): bool {
    return isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin';
}

function render_access_denied(string $title, string $message, string $backUrl, string $backLabel, string $logoutRole): void {
    http_response_code(403);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title>Access Restricted - CampusVoice</title>
      <link rel="stylesheet" href="style.css">
    </head>
    <body class="auth-body">
      <div class="auth-wrapper">
        <div class="auth-card">
          <div class="denied-badge">403 &middot; Role Isolation Active</div>
          <h1 class="auth-title"><?= htmlspecialchars($title) ?></h1>
          <p class="auth-subtitle"><?= htmlspecialchars($message) ?></p>
          <div class="denied-actions">
            <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-primary"><?= htmlspecialchars($backLabel) ?></a>
            <a href="logout.php?next=<?= urlencode($logoutRole) ?>" class="btn btn-outline">Sign Out &amp; Switch Account</a>
          </div>
        </div>
      </div>
    </body>
    </html>
    <?php
    exit;
}

function enforce_student_or_guest(): void {
    if (is_admin()) {
        render_access_denied(
            'Student Portal Restricted',
            'You are currently signed in with an Administrator session. Administrators cannot access the Student Portal.',
            'admin.php',
            'Return to Admin Desk',
            'student'
        );
    }
}

function require_student_session(): array {
    enforce_student_or_guest();
    if (!is_student()) {
        header('Location: index.php');
        exit;
    }
    return $_SESSION['user'];
}

function require_admin_session(): array {
    if (is_student()) {
        render_access_denied(
            'Administration Desk Restricted',
            'You are signed in as a Student (' . htmlspecialchars($_SESSION['user']['username']) . '). Student accounts cannot access the Administration Desk.',
            'index.php',
            'Return to Student Portal',
            'admin'
        );
    }
    if (!is_admin()) {
        header('Location: admin_login.php');
        exit;
    }
    return $_SESSION['user'];
}
