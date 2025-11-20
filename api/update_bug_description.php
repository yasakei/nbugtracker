<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

$conn = getDBConnection();

$data = json_decode(file_get_contents('php://input'), true) ?? [];
$bugId = $data['bug_id'] ?? null;
$description = $data['description'] ?? null;

if (!$bugId || $description === null) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    $conn->close();
    exit;
}

// Check if user is logged in
$reporterId = $_SESSION['reporter_id'] ?? null;
$isAdmin = false;

if ($reporterId) {
    // Check if reporter is admin
    $stmt = $conn->prepare("SELECT is_admin FROM reporters WHERE id = ?");
    $stmt->bind_param("i", $reporterId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $reporter = $result->fetch_assoc();
        if (!empty($reporter['is_admin'])) {
            $isAdmin = true;
        }
    }
    $stmt->close();
}

if (!$reporterId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Please log in']);
    $conn->close();
    exit;
}

// Get bug details to verify ownership
$stmt = $conn->prepare("SELECT reporter_id FROM bugs WHERE id = ?");
$stmt->bind_param("i", $bugId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Bug not found']);
    $conn->close();
    exit;
}

$bug = $result->fetch_assoc();

// Allow update if user is OP or Admin
if ($bug['reporter_id'] != $reporterId && !$isAdmin) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Only the author or admins can edit this bug']);
    $conn->close();
    exit;
}

// Update Description
$stmt = $conn->prepare("UPDATE bugs SET description = ? WHERE id = ?");
$stmt->bind_param("si", $description, $bugId);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}

$stmt->close();
$conn->close();
?>
