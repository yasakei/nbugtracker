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
$statusId = $data['status_id'] ?? null;

if (!$bugId || !$statusId) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    $conn->close();
    exit;
}

// Validate that the status_id exists in the statuses table
$stmt = $conn->prepare("SELECT id FROM statuses WHERE id = ?");
$stmt->bind_param("i", $statusId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid status ID']);
    $stmt->close();
    $conn->close();
    exit;
}
$stmt->close();

// Update the bug status
$stmt = $conn->prepare("UPDATE bugs SET status_id = ? WHERE id = ?");
$stmt->bind_param("ii", $statusId, $bugId);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}

$stmt->close();
$conn->close();
?>
