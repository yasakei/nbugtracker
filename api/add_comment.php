<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $bugId = $data['bug_id'] ?? null;
    $parentId = $data['parent_id'] ?? null;
    $reporterId = $data['reporter_id'] ?? null;
    $comment = trim($data['comment'] ?? '');
    
    // For anonymous users, set default values
    $commenterName = $reporterId ? null : 'Anonymous';
    $commenterEmail = $reporterId ? null : null;

    // Validation
    if (!$bugId || empty($comment)) {
        echo json_encode(['success' => false, 'message' => 'Bug ID and comment are required']);
        exit;
    }

    $conn = getDBConnection();

    // Verify bug exists
    $bugCheck = $conn->prepare("SELECT id FROM bugs WHERE id = ?");
    $bugCheck->bind_param("i", $bugId);
    $bugCheck->execute();
    
    if ($bugCheck->get_result()->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Bug not found']);
        exit;
    }

    // Insert comment
    $sql = "INSERT INTO comments (bug_id, parent_id, reporter_id, commenter_name, commenter_email, comment, is_admin) 
            VALUES (?, ?, ?, ?, ?, ?, 0)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiisss", $bugId, $parentId, $reporterId, $commenterName, $commenterEmail, $comment);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Comment posted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to post comment']);
    }

    $conn->close();
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
