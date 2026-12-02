<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$student = require_student_session();
$roll = strtoupper($student['username']);
$query = trim($_GET['query'] ?? '');

if ($query) {
    $stmt = $pdo->prepare("SELECT * FROM complaints WHERE UPPER(roll_number) = ? AND (ticket_id = ? OR UPPER(subject) LIKE ?) ORDER BY id DESC");
    $stmt->execute([$roll, $query, '%' . strtoupper($query) . '%']);
} else {
    $stmt = $pdo->prepare("SELECT * FROM complaints WHERE UPPER(roll_number) = ? ORDER BY id DESC");
    $stmt->execute([$roll]);
}
$results = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Grievances - CampusVoice</title>
  <link rel="stylesheet" href="style.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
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
        <a href="index.php">File Grievance</a>
        <a href="track.php" class="active">My Grievances</a>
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
        <h1>My Grievances</h1>
        <p>Showing personal submissions for Roll No. <strong><?= htmlspecialchars($roll) ?></strong></p>
      </div>
      <form action="track.php" method="GET" class="inline-search">
        <input type="text" name="query" value="<?= htmlspecialchars($query) ?>" placeholder="Filter by Ticket ID or keyword...">
        <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
        <?php if ($query): ?>
          <a href="track.php" class="btn btn-outline btn-sm">Reset</a>
        <?php endif; ?>
      </form>
    </div>

    <?php if (empty($results)): ?>
      <div class="card empty-card">
        <h3>No matching grievances found</h3>
        <p><?= $query ? 'No personal tickets matched "' . htmlspecialchars($query) . '".' : 'You have not submitted any grievances yet.' ?></p>
        <a href="index.php" class="btn btn-primary">File a New Grievance</a>
      </div>
    <?php else: ?>
      <div class="results-container">
        <?php foreach ($results as $c): ?>
          <article class="card grievance-detail-card">
            <div class="detail-header">
              <div>
                <span class="ticket-code"><?= htmlspecialchars($c['ticket_id']) ?></span>
                <h2 class="detail-title"><?= htmlspecialchars($c['subject']) ?></h2>
              </div>
              <span class="status-pill status-<?= strtolower(str_replace(' ', '-', $c['status'])) ?>">
                <span class="dot"></span><?= htmlspecialchars($c['status']) ?>
              </span>
            </div>

            <div class="timeline-stepper">
              <?php
                $statusList = ['Pending', 'Under Review', 'In Progress', 'Resolved'];
                $currIdx = array_search($c['status'], $statusList);
                if ($currIdx === false) $currIdx = 0;
              ?>
              <?php foreach ($statusList as $idx => $st): ?>
                <div class="step-item <?= $idx <= $currIdx ? 'active' : '' ?> <?= $idx === $currIdx ? 'current' : '' ?>">
                  <div class="step-circle"><?= $idx <= $currIdx ? '&#10003;' : ($idx + 1) ?></div>
                  <div class="step-label"><?= $st ?></div>
                </div>
              <?php endforeach; ?>
            </div>

            <div class="info-grid">
              <div class="info-item">
                <span class="info-label">Category</span>
                <span class="info-val"><?= htmlspecialchars($c['category']) ?></span>
              </div>
              <div class="info-item">
                <span class="info-label">Priority</span>
                <span class="priority-badge priority-<?= strtolower($c['priority']) ?>"><?= htmlspecialchars($c['priority']) ?></span>
              </div>
              <div class="info-item">
                <span class="info-label">Submitted</span>
                <span class="info-val"><?= date('M d, Y H:i', strtotime($c['created_at'])) ?></span>
              </div>
              <div class="info-item">
                <span class="info-label">Last Updated</span>
                <span class="info-val"><?= date('M d, Y H:i', strtotime($c['updated_at'])) ?></span>
              </div>
            </div>

            <div class="detail-section">
              <span class="section-label">Description</span>
              <p><?= nl2br(htmlspecialchars($c['description'])) ?></p>
            </div>

            <div class="remarks-box">
              <span class="section-label">Coordinator Response</span>
              <p><?= nl2br(htmlspecialchars($c['admin_remarks'])) ?></p>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
