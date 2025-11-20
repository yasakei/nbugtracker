<?php
session_start();
require_once '../config/database.php';

// Check if logged in as admin
if (!isset($_SESSION['reporter_logged_in']) || $_SESSION['reporter_logged_in'] !== true || !isset($_SESSION['reporter_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Not logged in']);
    exit;
}

// Fetch current admin status from database
$conn = getDBConnection();
$userId = (int)$_SESSION['reporter_id'];
$result = $conn->query("SELECT is_admin FROM reporters WHERE id = $userId");
$isAdmin = false;
if ($result && $row = $result->fetch_assoc()) {
    $isAdmin = (bool)$row['is_admin'];
}

if (!$isAdmin) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Admin access required']);
    exit;
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $bugId = $data['bug_id'] ?? null;

    if (!$bugId) {
        echo json_encode(['success' => false, 'message' => 'Missing bug ID']);
        exit;
    }

    $sql = "DELETE FROM bugs WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $bugId);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Bug deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete bug']);
    }

    $conn->close();
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
