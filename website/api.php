<?php
// ==============================================================================
// REST API Endpoint for Grievance Redressal Operations (Role-Protected)
// ==============================================================================

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$action = $_REQUEST['action'] ?? '';

try {
    switch ($action) {
        case 'submit':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method. POST required.');
            }
            if (!is_student()) {
                http_response_code(403);
                throw new Exception('Unauthorized: Student sign-in required to submit a grievance.');
            }

            $user = current_user();
            $name = $user['full_name'];
            $roll = strtoupper($user['username']);
            $email = $user['email'];
            $dept = $user['department'];

            $cat = trim($_POST['category'] ?? '');
            $priority = trim($_POST['priority'] ?? 'Medium');
            $subject = trim($_POST['subject'] ?? '');
            $desc = trim($_POST['description'] ?? '');

            if (!$cat || !$subject || !$desc) {
                throw new Exception('Category, subject, and description are required.');
            }

            $ticketId = 'GRV-' . date('Y') . '-' . rand(1100, 9999);

            $stmt = $pdo->prepare("INSERT INTO complaints 
                (ticket_id, student_name, roll_number, email, department, category, priority, subject, description, status, admin_remarks, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', 'Complaint logged into automated queue. Department assigned.', datetime('now'), datetime('now'))");
            
            $stmt->execute([$ticketId, $name, $roll, $email, $dept, $cat, $priority, $subject, $desc]);

            echo json_encode([
                'success' => true,
                'message' => 'Grievance submitted successfully.',
                'ticket_id' => $ticketId,
                'status' => 'Pending',
                'created_at' => date('Y-m-d H:i:s')
            ]);
            break;

        case 'track':
            if (!is_student()) {
                http_response_code(403);
                throw new Exception('Unauthorized: Student sign-in required to track personal grievances.');
            }

            $user = current_user();
            $roll = strtoupper($user['username']);
            $query = trim($_GET['query'] ?? '');

            if ($query) {
                $stmt = $pdo->prepare("SELECT * FROM complaints WHERE UPPER(roll_number) = ? AND (ticket_id = ? OR UPPER(roll_number) = ?) ORDER BY id DESC");
                $stmt->execute([$roll, $query, strtoupper($query)]);
            } else {
                $stmt = $pdo->prepare("SELECT * FROM complaints WHERE UPPER(roll_number) = ? ORDER BY id DESC");
                $stmt->execute([$roll]);
            }
            $results = $stmt->fetchAll();

            echo json_encode([
                'success' => true,
                'count' => count($results),
                'complaints' => $results
            ]);
            break;

        case 'update_status':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method.');
            }
            if (!is_admin()) {
                http_response_code(403);
                throw new Exception('Forbidden: Administrator privileges required.');
            }

            $ticketId = trim($_POST['ticket_id'] ?? '');
            $status = trim($_POST['status'] ?? '');
            $remarks = trim($_POST['admin_remarks'] ?? '');

            if (!$ticketId || !$status) {
                throw new Exception('Ticket ID and status are required.');
            }

            $stmt = $pdo->prepare("UPDATE complaints SET status = ?, admin_remarks = ?, updated_at = datetime('now') WHERE ticket_id = ?");
            $stmt->execute([$status, $remarks, $ticketId]);

            echo json_encode([
                'success' => true,
                'message' => "Ticket {$ticketId} updated to {$status}."
            ]);
            break;

        case 'get_stats':
            if (is_student()) {
                $roll = strtoupper(current_user()['username']);
                $stmt = $pdo->prepare("SELECT 
                    COUNT(*) AS total,
                    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending,
                    SUM(CASE WHEN status IN ('Under Review', 'In Progress') THEN 1 ELSE 0 END) AS in_progress,
                    SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) AS resolved
                    FROM complaints WHERE UPPER(roll_number) = ?");
                $stmt->execute([$roll]);
                $row = $stmt->fetch();
                echo json_encode([
                    'success' => true,
                    'total' => (int)($row['total'] ?? 0),
                    'pending' => (int)($row['pending'] ?? 0),
                    'in_progress' => (int)($row['in_progress'] ?? 0),
                    'resolved' => (int)($row['resolved'] ?? 0)
                ]);
            } elseif (is_admin()) {
                $total = $pdo->query("SELECT COUNT(*) FROM complaints")->fetchColumn();
                $pending = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Pending'")->fetchColumn();
                $inProgress = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status IN ('Under Review', 'In Progress')")->fetchColumn();
                $resolved = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Resolved'")->fetchColumn();

                echo json_encode([
                    'success' => true,
                    'total' => (int)$total,
                    'pending' => (int)$pending,
                    'in_progress' => (int)$inProgress,
                    'resolved' => (int)$resolved
                ]);
            } else {
                http_response_code(403);
                throw new Exception('Authentication required.');
            }
            break;

        default:
            echo json_encode([
                'success' => false,
                'message' => 'Invalid API action.'
            ]);
            break;
    }

} catch (Exception $e) {
    if (http_response_code() === 200) {
        http_response_code(400);
    }
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
