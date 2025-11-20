<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $commentId = $data['comment_id'] ?? null;

    if (!$commentId) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        exit;
    }

    $conn = getDBConnection();
    $userIp = $_SERVER['REMOTE_ADDR'];
    $reporterId = $_SESSION['reporter_id'] ?? null;

    // Check if user already liked
    $checkSql = "SELECT id FROM comment_likes WHERE comment_id = ? AND user_ip = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("is", $commentId, $userIp);
    $checkStmt->execute();
    $result = $checkStmt->get_result();

    if ($result->num_rows > 0) {
        // Unlike
        $deleteSql = "DELETE FROM comment_likes WHERE comment_id = ? AND user_ip = ?";
        $deleteStmt = $conn->prepare($deleteSql);
        $deleteStmt->bind_param("is", $commentId, $userIp);
        $deleteStmt->execute();
        
        // Get new count
        $count = $conn->query("SELECT COUNT(*) as count FROM comment_likes WHERE comment_id = $commentId")->fetch_assoc()['count'];
        echo json_encode(['success' => true, 'liked' => false, 'count' => $count]);
    } else {
        // Like
        $insertSql = "INSERT INTO comment_likes (comment_id, user_ip, reporter_id) VALUES (?, ?, ?)";
        $insertStmt = $conn->prepare($insertSql);
        $insertStmt->bind_param("isi", $commentId, $userIp, $reporterId);
        
        if ($insertStmt->execute()) {
            $count = $conn->query("SELECT COUNT(*) as count FROM comment_likes WHERE comment_id = $commentId")->fetch_assoc()['count'];
            echo json_encode(['success' => true, 'liked' => true, 'count' => $count]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to like comment']);
        }
    }

    $conn->close();
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
