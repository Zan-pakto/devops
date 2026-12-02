<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

enforce_student_or_guest();

$authError = '';
$authMode = $_POST['auth_mode'] ?? 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['auth_mode'])) {
    if ($authMode === 'login') {
        $username = strtoupper(trim($_POST['username'] ?? ''));
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("SELECT * FROM users WHERE UPPER(username) = ? AND role = 'student'");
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
                'role'       => 'student'
            ];
            header('Location: index.php');
            exit;
        } else {
            $authError = 'Invalid Roll Number or password.';
        }
    } elseif ($authMode === 'register') {
        $roll = strtoupper(trim($_POST['reg_roll'] ?? ''));
        $name = trim($_POST['reg_name'] ?? '');
        $email = trim($_POST['reg_email'] ?? '');
        $dept = trim($_POST['reg_dept'] ?? '');
        $pass = $_POST['reg_password'] ?? '';

        if (!$roll || !$name || !$email || !$dept || strlen($pass) < 6) {
            $authError = 'Please complete all fields. Password must be at least 6 characters.';
        } else {
            $check = $pdo->prepare("SELECT id FROM users WHERE UPPER(username) = ?");
            $check->execute([$roll]);
            if ($check->fetch()) {
                $authError = 'An account with this Roll Number already exists. Please sign in.';
            } else {
                $ins = $pdo->prepare("INSERT INTO users (username, password_hash, full_name, email, department, role) VALUES (?, ?, ?, ?, ?, 'student')");
                $ins->execute([$roll, password_hash($pass, PASSWORD_DEFAULT), $name, $email, $dept]);

                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id'         => $pdo->lastInsertId(),
                    'username'   => $roll,
                    'full_name'  => $name,
                    'email'      => $email,
                    'department' => $dept,
                    'role'       => 'student'
                ];
                header('Location: index.php');
                exit;
            }
        }
    }
}

$student = is_student() ? current_user() : null;

if ($student) {
    $roll = strtoupper($student['username']);
    $stmtStats = $pdo->prepare("SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status IN ('Under Review', 'In Progress') THEN 1 ELSE 0 END) AS in_progress,
        SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) AS resolved
        FROM complaints WHERE UPPER(roll_number) = ?");
    $stmtStats->execute([$roll]);
    $stats = $stmtStats->fetch();

    $total = (int)($stats['total'] ?? 0);
    $pending = (int)($stats['pending'] ?? 0);
    $inProgress = (int)($stats['in_progress'] ?? 0);
    $resolved = (int)($stats['resolved'] ?? 0);

    $stmtRecent = $pdo->prepare("SELECT ticket_id, category, priority, subject, status, created_at FROM complaints WHERE UPPER(roll_number) = ? ORDER BY id DESC LIMIT 5");
    $stmtRecent->execute([$roll]);
    $recent = $stmtRecent->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CampusVoice — Student Grievance Portal</title>
  <link rel="stylesheet" href="style.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
<?php if (!$student): ?>
  <!-- Student Sign-In & Registration View -->
  <div class="split-auth">
    <aside class="split-info">
      <div class="split-brand">
        <div class="logo-mark">CV</div>
        <div>
          <span class="brand-name">CampusVoice</span>
          <span class="brand-dept">Office of Student Affairs</span>
        </div>
      </div>

      <div class="split-copy">
        <h1>Student Grievance &amp; Redressal Portal</h1>
        <p>Submit academic, hostel, or campus infrastructure concerns directly to your department coordinator and follow every update until resolution.</p>

        <ul class="feature-list">
          <li>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
            <span>Private, roll-number verified submissions</span>
          </li>
          <li>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
            <span>Real-time ticket tracking &amp; coordinator remarks</span>
          </li>
          <li>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
            <span>Strict separation from administrative consoles</span>
          </li>
        </ul>
      </div>

      <div class="split-footer">
        <span>Academic Year 2026–2027</span>
        <a href="admin_login.php" class="staff-link">Staff / Coordinator Sign In &rarr;</a>
      </div>
    </aside>

    <main class="split-form-area">
      <div class="auth-card">
        <div class="auth-tabs">
          <button type="button" class="auth-tab <?= $authMode === 'login' ? 'active' : '' ?>" data-tab="login">Student Sign In</button>
          <button type="button" class="auth-tab <?= $authMode === 'register' ? 'active' : '' ?>" data-tab="register">New Registration</button>
        </div>

        <?php if ($authError): ?>
          <div class="alert-error"><?= htmlspecialchars($authError) ?></div>
        <?php endif; ?>

        <form method="POST" action="index.php" id="loginForm" class="auth-form <?= $authMode === 'login' ? '' : 'hidden' ?>">
          <input type="hidden" name="auth_mode" value="login">
          <div class="form-group">
            <label for="username">Roll / Registration Number</label>
            <input type="text" id="username" name="username" placeholder="e.g. 22CS104" required>
          </div>
          <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Enter your password" required>
          </div>
          <button type="submit" class="btn btn-primary btn-full">Sign In to Student Portal</button>

          <div class="demo-hint">
            <strong>Demo Student Account:</strong> Roll No <code>22CS104</code> &middot; Password <code>Student@2026</code>
          </div>
        </form>

        <form method="POST" action="index.php" id="registerForm" class="auth-form <?= $authMode === 'register' ? '' : 'hidden' ?>">
          <input type="hidden" name="auth_mode" value="register">
          <div class="form-row">
            <div class="form-group">
              <label for="reg_roll">Roll Number</label>
              <input type="text" id="reg_roll" name="reg_roll" placeholder="e.g. 23CS042" required>
            </div>
            <div class="form-group">
              <label for="reg_name">Full Name</label>
              <input type="text" id="reg_name" name="reg_name" placeholder="Your full name" required>
            </div>
          </div>
          <div class="form-group">
            <label for="reg_email">College Email</label>
            <input type="email" id="reg_email" name="reg_email" placeholder="name@college.edu" required>
          </div>
          <div class="form-group">
            <label for="reg_dept">Department</label>
            <select id="reg_dept" name="reg_dept" required>
              <option value="">Select department...</option>
              <option value="Computer Science">Computer Science &amp; Engineering</option>
              <option value="Information Technology">Information Technology</option>
              <option value="Electronics">Electronics &amp; Communication</option>
              <option value="Mechanical">Mechanical Engineering</option>
              <option value="Civil">Civil Engineering</option>
              <option value="MBA">Management Studies</option>
            </select>
          </div>
          <div class="form-group">
            <label for="reg_password">Create Password (min. 6 chars)</label>
            <input type="password" id="reg_password" name="reg_password" minlength="6" placeholder="Create a password" required>
          </div>
          <button type="submit" class="btn btn-primary btn-full">Create Student Account</button>
        </form>
      </div>
    </main>
  </div>

<?php else: ?>
  <!-- Authenticated Student Workspace -->
  <header class="navbar">
    <div class="nav-container">
      <div class="brand">
        <div class="logo-mark sm">CV</div>
        <div class="brand-text">
          <span class="brand-title">CampusVoice</span>
          <span class="brand-subtitle">Student Portal</span>
        </div>
      </div>

      <nav class="nav-links">
        <a href="index.php" class="active">File Grievance</a>
        <a href="track.php">My Grievances</a>
      </nav>

      <div class="user-menu">
        <div class="user-pill">
          <span class="user-name"><?= htmlspecialchars($student['full_name']) ?></span>
          <span class="user-meta"><?= htmlspecialchars($student['username']) ?></span>
        </div>
        <a href="logout.php?next=student" class="btn btn-outline btn-sm">Sign Out</a>
      </div>
    </div>
  </header>

  <main class="container page-body">
    <div class="page-head">
      <div>
        <h1>Welcome, <?= htmlspecialchars($student['full_name']) ?></h1>
        <p>Department of <?= htmlspecialchars($student['department']) ?> &middot; Roll No. <?= htmlspecialchars($student['username']) ?></p>
      </div>
      <a href="track.php" class="btn btn-outline">View All My Tickets (<?= $total ?>)</a>
    </div>

    <!-- Personal Metrics -->
    <section class="metrics-grid">
      <div class="metric-card">
        <span class="metric-label">My Total Tickets</span>
        <span class="metric-num"><?= $total ?></span>
      </div>
      <div class="metric-card">
        <span class="metric-label">Pending Review</span>
        <span class="metric-num text-amber"><?= $pending ?></span>
      </div>
      <div class="metric-card">
        <span class="metric-label">In Progress</span>
        <span class="metric-num text-blue"><?= $inProgress ?></span>
      </div>
      <div class="metric-card">
        <span class="metric-label">Resolved</span>
        <span class="metric-num text-green"><?= $resolved ?></span>
      </div>
    </section>

    <div class="layout-grid">
      <!-- Grievance Form -->
      <section class="card">
        <div class="card-header">
          <h2>Submit a New Grievance</h2>
          <p>Your student identity is verified automatically from your signed-in session.</p>
        </div>

        <form id="grievanceForm" class="grievance-form">
          <div class="identity-strip">
            <div><span class="id-label">Student</span><strong><?= htmlspecialchars($student['full_name']) ?></strong></div>
            <div><span class="id-label">Roll No</span><strong><?= htmlspecialchars($student['username']) ?></strong></div>
            <div><span class="id-label">Department</span><strong><?= htmlspecialchars($student['department']) ?></strong></div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="category">Category</label>
              <select id="category" name="category" required>
                <option value="">Select category...</option>
                <option value="Academic">Academic / Faculty</option>
                <option value="Hostel & Mess">Hostel, Room &amp; Mess</option>
                <option value="Infrastructure & Labs">Infrastructure &amp; Labs</option>
                <option value="Examination">Examinations &amp; Grading</option>
                <option value="Library">Library &amp; Digital Resources</option>
                <option value="Transport & Canteen">Campus Amenities &amp; Transport</option>
              </select>
            </div>
            <div class="form-group">
              <label for="priority">Urgency</label>
              <select id="priority" name="priority" required>
                <option value="Low">Low — General suggestion</option>
                <option value="Medium" selected>Medium — Standard issue</option>
                <option value="High">High — Prompt attention</option>
                <option value="Urgent">Urgent — Safety / critical</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label for="subject">Subject</label>
            <input type="text" id="subject" name="subject" placeholder="Brief summary of the issue" required>
          </div>

          <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="5" placeholder="Include location, dates, and relevant details..." required></textarea>
          </div>

          <button type="submit" class="btn btn-primary" id="submitBtn">Submit Grievance</button>
        </form>
      </section>

      <!-- Personal Recent Feed -->
      <aside class="sidebar-cards">
        <div class="card">
          <div class="card-header row-between">
            <div>
              <h3>My Recent Submissions</h3>
              <p>Only visible to your account</p>
            </div>
          </div>

          <?php if (empty($recent)): ?>
            <p class="empty-note">You have not filed any grievances yet.</p>
          <?php else: ?>
            <div class="feed-list">
              <?php foreach ($recent as $r): ?>
                <a href="track.php?query=<?= urlencode($r['ticket_id']) ?>" class="feed-item">
                  <div class="feed-top">
                    <span class="ticket-code"><?= htmlspecialchars($r['ticket_id']) ?></span>
                    <span class="status-pill status-<?= strtolower(str_replace(' ', '-', $r['status'])) ?>">
                      <span class="dot"></span><?= htmlspecialchars($r['status']) ?>
                    </span>
                  </div>
                  <div class="feed-subject"><?= htmlspecialchars($r['subject']) ?></div>
                  <div class="feed-meta"><?= htmlspecialchars($r['category']) ?> &middot; <?= date('M d, Y', strtotime($r['created_at'])) ?></div>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </aside>
    </div>
  </main>

  <!-- Confirmation Modal -->
  <div id="successModal" class="modal-overlay">
    <div class="modal-box">
      <div class="modal-header">
        <h3>Grievance Registered</h3>
        <button id="closeModalBtn" class="btn-close" aria-label="Close">&times;</button>
      </div>
      <div class="modal-body">
        <p class="modal-desc">Your grievance has been assigned a tracking reference and routed to the coordinator desk.</p>
        <div class="ticket-box">
          <span id="newTicketId" class="ticket-code-lg"></span>
          <button type="button" id="copyTicketBtn" class="btn btn-outline btn-sm">Copy</button>
        </div>
        <div class="modal-actions">
          <a id="trackLink" href="track.php" class="btn btn-primary btn-full">View Ticket Status</a>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<script src="script.js"></script>
</body>
</html>
