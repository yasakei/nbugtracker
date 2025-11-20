<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

$conn = getDBConnection();

$authorized = false;

if (isset($_SESSION['reporter_logged_in']) && $_SESSION['reporter_logged_in'] === true && isset($_SESSION['reporter_id'])) {
    // Check if reporter is admin
    $stmt = $conn->prepare("SELECT is_admin FROM reporters WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['reporter_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $reporter = $result->fetch_assoc();
        if (!empty($reporter['is_admin'])) {
            $authorized = true;
        }
    }
    $stmt->close();
}

if (!$authorized) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Admin access required']);
    $conn->close();
    exit;
}

$data = json_decode(file_get_contents('php://input'), true) ?? [];
$bugId = $data['bug_id'] ?? null;
$priority = $data['priority'] ?? null;

if (!$bugId || !$priority) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    $conn->close();
    exit;
}

$allowedPriorities = ['Low', 'Medium', 'High', 'Critical'];
if (!in_array($priority, $allowedPriorities, true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid priority']);
    $conn->close();
    exit;
}

$stmt = $conn->prepare("UPDATE bugs SET priority = ? WHERE id = ?");
$stmt->bind_param("si", $priority, $bugId);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}

$stmt->close();
$conn->close();
?>
