<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $bugId = $data['bug_id'] ?? null;
    $voteType = $data['vote_type'] ?? null;

    if (!$bugId || !$voteType || !in_array($voteType, ['up', 'down'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        exit;
    }

    $conn = getDBConnection();
    $voterIp = $_SERVER['REMOTE_ADDR'];
    $reporterId = isset($_SESSION['reporter_logged_in']) && $_SESSION['reporter_logged_in'] 
                  ? $_SESSION['reporter_id'] 
                  : null;

    // Check if user already voted (by reporter_id if logged in, otherwise by IP)
    if ($reporterId) {
        // Logged-in user: check by reporter_id
        $checkSql = "SELECT id, vote_type FROM votes WHERE bug_id = ? AND reporter_id = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("ii", $bugId, $reporterId);
    } else {
        // Anonymous user: check by IP
        $checkSql = "SELECT id, vote_type FROM votes WHERE bug_id = ? AND voter_ip = ? AND reporter_id IS NULL";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("is", $bugId, $voterIp);
    }
    
    $checkStmt->execute();
    $result = $checkStmt->get_result();

    if ($result->num_rows > 0) {
        $existingVote = $result->fetch_assoc();
        
        if ($existingVote['vote_type'] === $voteType) {
            // Remove vote if clicking same button
            $deleteSql = "DELETE FROM votes WHERE id = ?";
            $deleteStmt = $conn->prepare($deleteSql);
            $deleteStmt->bind_param("i", $existingVote['id']);
            $deleteStmt->execute();
            
            // Get updated counts
            $counts = getVoteCounts($conn, $bugId);
            echo json_encode([
                'success' => true, 
                'message' => 'Vote removed',
                'upvotes' => $counts['upvotes'],
                'downvotes' => $counts['downvotes'],
                'userVote' => null
            ]);
        } else {
            // Update vote to opposite
            $updateSql = "UPDATE votes SET vote_type = ? WHERE id = ?";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bind_param("si", $voteType, $existingVote['id']);
            $updateStmt->execute();
            
            // Get updated counts
            $counts = getVoteCounts($conn, $bugId);
            echo json_encode([
                'success' => true, 
                'message' => 'Vote updated',
                'upvotes' => $counts['upvotes'],
                'downvotes' => $counts['downvotes'],
                'userVote' => $voteType
            ]);
        }
    } else {
        // Insert new vote
        if ($reporterId) {
            $insertSql = "INSERT INTO votes (bug_id, reporter_id, vote_type) VALUES (?, ?, ?)";
            $insertStmt = $conn->prepare($insertSql);
            $insertStmt->bind_param("iis", $bugId, $reporterId, $voteType);
        } else {
            $insertSql = "INSERT INTO votes (bug_id, voter_ip, vote_type) VALUES (?, ?, ?)";
            $insertStmt = $conn->prepare($insertSql);
            $insertStmt->bind_param("iss", $bugId, $voterIp, $voteType);
        }
        
        if ($insertStmt->execute()) {
            // Get updated counts
            $counts = getVoteCounts($conn, $bugId);
            echo json_encode([
                'success' => true, 
                'message' => 'Vote recorded',
                'upvotes' => $counts['upvotes'],
                'downvotes' => $counts['downvotes'],
                'userVote' => $voteType
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to record vote']);
        }
    }

    $conn->close();
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}

function getVoteCounts($conn, $bugId) {
    $sql = "SELECT 
            SUM(CASE WHEN vote_type = 'up' THEN 1 ELSE 0 END) as upvotes,
            SUM(CASE WHEN vote_type = 'down' THEN 1 ELSE 0 END) as downvotes
            FROM votes WHERE bug_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $bugId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return [
        'upvotes' => (int)($result['upvotes'] ?? 0),
        'downvotes' => (int)($result['downvotes'] ?? 0)
    ];
}
?>
