<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$admin = require_admin_session();

$filterStatus = $_GET['status'] ?? '';
$filterDept = $_GET['dept'] ?? '';
$search = trim($_GET['q'] ?? '');

$sql = "SELECT * FROM complaints WHERE 1=1";
$params = [];

if ($filterStatus) {
    $sql .= " AND status = ?";
    $params[] = $filterStatus;
}
if ($filterDept) {
    $sql .= " AND department = ?";
    $params[] = $filterDept;
}
if ($search) {
    $sql .= " AND (ticket_id LIKE ? OR student_name LIKE ? OR roll_number LIKE ? OR subject LIKE ?)";
    $like = "%{$search}%";
    array_push($params, $like, $like, $like, $like);
}

$sql .= " ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$complaints = $stmt->fetchAll();

$total = $pdo->query("SELECT COUNT(*) FROM complaints")->fetchColumn();
$pending = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Pending'")->fetchColumn();
$inProgress = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status IN ('Under Review', 'In Progress')")->fetchColumn();
$resolved = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Resolved'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CampusVoice Admin — Coordinator Desk</title>
  <link rel="stylesheet" href="style.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="admin-shell">
  <!-- Distinct Admin Left Sidebar -->
  <aside class="admin-sidebar">
    <div class="sidebar-brand">
      <div class="logo-mark admin-mark sm">CA</div>
      <div>
        <span class="sidebar-title">CampusVoice</span>
        <span class="sidebar-role">Coordinator Desk</span>
      </div>
    </div>

    <nav class="sidebar-nav">
      <a href="admin.php" class="<?= $filterStatus === '' ? 'active' : '' ?>">All Grievances <span class="nav-count"><?= $total ?></span></a>
      <a href="admin.php?status=Pending" class="<?= $filterStatus === 'Pending' ? 'active' : '' ?>">Pending <span class="nav-count"><?= $pending ?></span></a>
      <a href="admin.php?status=Under+Review" class="<?= $filterStatus === 'Under Review' ? 'active' : '' ?>">Under Review</a>
      <a href="admin.php?status=In+Progress" class="<?= $filterStatus === 'In Progress' ? 'active' : '' ?>">In Progress <span class="nav-count"><?= $inProgress ?></span></a>
      <a href="admin.php?status=Resolved" class="<?= $filterStatus === 'Resolved' ? 'active' : '' ?>">Resolved <span class="nav-count"><?= $resolved ?></span></a>
      <div class="sidebar-divider"></div>
      <a href="health.php" target="_blank">System Health API</a>
    </nav>

    <div class="sidebar-footer">
      <div class="admin-user-info">
        <strong><?= htmlspecialchars($admin['full_name']) ?></strong>
        <span>Administrator</span>
      </div>
      <a href="logout.php?next=admin" class="btn btn-sidebar-logout btn-sm">Sign Out</a>
    </div>
  </aside>

  <!-- Main Admin Workspace -->
  <div class="admin-main">
    <header class="admin-topbar">
      <div>
        <h1>Grievance Triage &amp; Resolution</h1>
        <p>Review student submissions, assign investigations, and update official resolution status.</p>
      </div>
      <form method="GET" action="admin.php" class="admin-filters">
        <?php if ($filterStatus): ?>
          <input type="hidden" name="status" value="<?= htmlspecialchars($filterStatus) ?>">
        <?php endif; ?>
        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search ticket, student, roll no...">
        <select name="dept" onchange="this.form.submit()">
          <option value="">All Departments</option>
          <option value="Computer Science" <?= $filterDept === 'Computer Science' ? 'selected' : '' ?>>Computer Science</option>
          <option value="Information Technology" <?= $filterDept === 'Information Technology' ? 'selected' : '' ?>>Information Technology</option>
          <option value="Electronics" <?= $filterDept === 'Electronics' ? 'selected' : '' ?>>Electronics</option>
          <option value="Mechanical" <?= $filterDept === 'Mechanical' ? 'selected' : '' ?>>Mechanical</option>
          <option value="Civil" <?= $filterDept === 'Civil' ? 'selected' : '' ?>>Civil</option>
          <option value="MBA" <?= $filterDept === 'MBA' ? 'selected' : '' ?>>MBA</option>
        </select>
        <button type="submit" class="btn btn-admin btn-sm">Apply</button>
        <?php if ($filterStatus || $filterDept || $search): ?>
          <a href="admin.php" class="btn btn-outline btn-sm">Clear</a>
        <?php endif; ?>
      </form>
    </header>

    <div class="admin-content">
      <div class="card table-card">
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Ticket ID</th>
                <th>Student</th>
                <th>Department</th>
                <th>Category</th>
                <th>Subject</th>
                <th>Priority</th>
                <th>Status</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($complaints)): ?>
                <tr>
                  <td colspan="8" class="empty-cell">No grievances match the selected filters.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($complaints as $c): ?>
                  <tr>
                    <td><span class="ticket-code"><?= htmlspecialchars($c['ticket_id']) ?></span></td>
                    <td>
                      <div class="cell-primary"><?= htmlspecialchars($c['student_name']) ?></div>
                      <div class="cell-sub"><?= htmlspecialchars($c['roll_number']) ?></div>
                    </td>
                    <td><?= htmlspecialchars($c['department']) ?></td>
                    <td><?= htmlspecialchars($c['category']) ?></td>
                    <td class="col-subject" title="<?= htmlspecialchars($c['description']) ?>">
                      <?= htmlspecialchars($c['subject']) ?>
                    </td>
                    <td>
                      <span class="priority-badge priority-<?= strtolower($c['priority']) ?>">
                        <?= htmlspecialchars($c['priority']) ?>
                      </span>
                    </td>
                    <td>
                      <span class="status-pill status-<?= strtolower(str_replace(' ', '-', $c['status'])) ?>">
                        <span class="dot"></span><?= htmlspecialchars($c['status']) ?>
                      </span>
                    </td>
                    <td class="text-right">
                      <button class="btn btn-outline btn-sm open-update-modal"
                              data-ticket="<?= htmlspecialchars($c['ticket_id']) ?>"
                              data-student="<?= htmlspecialchars($c['student_name']) ?>"
                              data-subject="<?= htmlspecialchars($c['subject']) ?>"
                              data-desc="<?= htmlspecialchars($c['description']) ?>"
                              data-status="<?= htmlspecialchars($c['status']) ?>"
                              data-remarks="<?= htmlspecialchars($c['admin_remarks']) ?>">
                        Manage
                      </button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Admin Action Modal -->
  <div id="adminModal" class="modal-overlay">
    <div class="modal-box modal-lg">
      <div class="modal-header">
        <h3>Update Grievance Status</h3>
        <button id="closeAdminModal" class="btn-close" aria-label="Close">&times;</button>
      </div>
      <form id="adminUpdateForm" class="modal-body">
        <input type="hidden" id="modal_ticket_id" name="ticket_id">

        <div class="modal-ticket-meta">
          <div id="modal_ticket_display" class="ticket-display-inline"></div>
          <div id="modal_subject_display" class="modal-subject"></div>
          <p id="modal_desc_display" class="modal-desc-box"></p>
        </div>

        <div class="form-group">
          <label for="modal_status">Resolution Status</label>
          <select id="modal_status" name="status" required>
            <option value="Pending">Pending</option>
            <option value="Under Review">Under Review</option>
            <option value="In Progress">In Progress</option>
            <option value="Resolved">Resolved</option>
          </select>
        </div>

        <div class="form-group">
          <label for="modal_remarks">Official Coordinator Remarks</label>
          <textarea id="modal_remarks" name="admin_remarks" rows="4" placeholder="Enter action taken or resolution notes..." required></textarea>
        </div>

        <div class="modal-actions row-end">
          <button type="button" id="cancelModalBtn" class="btn btn-outline">Cancel</button>
          <button type="submit" id="saveActionBtn" class="btn btn-admin">Save Update</button>
        </div>
      </form>
    </div>
  </div>

  <script src="script.js"></script>
</body>
</html>
