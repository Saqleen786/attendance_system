<?php
// check_pending_requests.php - For auto-refresh
require_once 'includes/auth.php';
requireAdmin();
require_once 'config/database.php';

$stmt = $pdo->query("SELECT COUNT(*) FROM teacher_requests WHERE status = 'pending'");
$pending = $stmt->fetchColumn();

header('Content-Type: application/json');
echo json_encode(['pending' => $pending]);
?>