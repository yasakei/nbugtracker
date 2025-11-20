<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['reporter_logged_in']) || !$_SESSION['reporter_logged_in']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$status = trim($_POST['status'] ?? '');
$reporterId = $_SESSION['reporter_id'];

// Optional: Limit status length
if (strlen($status) > 255) {
    echo json_encode(['success' => false, 'message' => 'Status is too long (max 255 characters)']);
    exit;
}

$conn = getDBConnection();
$stmt = $conn->prepare("UPDATE reporters SET status_note = ? WHERE id = ?");
$stmt->bind_param("si", $status, $reporterId);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}

$conn->close();
?>
