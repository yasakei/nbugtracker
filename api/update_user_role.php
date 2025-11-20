<?php
session_start();

// Check if logged in as reporter
if (!isset($_SESSION['reporter_logged_in']) || $_SESSION['reporter_logged_in'] !== true || !isset($_SESSION['reporter_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Fetch current admin status from database
require_once '../config/database.php';
$conn = getDBConnection();
$userId = (int)$_SESSION['reporter_id'];
$result = $conn->query("SELECT is_admin FROM reporters WHERE id = $userId");
$isAdmin = false;
if ($result && $row = $result->fetch_assoc()) {
    $isAdmin = (bool)$row['is_admin'];
}

if (!$isAdmin) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $userId = $data['user_id'] ?? null;
    $field = $data['field'] ?? null;
    $value = $data['value'] ?? null;

    if (!$userId || !$field || !in_array($field, ['is_verified', 'is_admin', 'is_banned'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        exit;
    }

    
    // Super admin protection
    $currentUsername = $_SESSION['reporter_username'] ?? '';
    
    // Get target user's username and admin status
    $stmt = $conn->prepare("SELECT username, is_admin FROM reporters WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $targetUser = $result->fetch_assoc();
    $stmt->close();
    
    if (!$targetUser) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        $conn->close();
        exit;
    }
    
    // Prevent any action on yasakei (super admin)
    if ($targetUser['username'] === 'yasakei') {
        echo json_encode(['success' => false, 'message' => 'Cannot modify super admin']);
        $conn->close();
        exit;
    }
    
    // Only yasakei can manage admin roles
    if ($field === 'is_admin' && $currentUsername !== 'yasakei') {
        echo json_encode(['success' => false, 'message' => 'Only super admin can manage admin roles']);
        $conn->close();
        exit;
    }
    
    // Prevent regular admins from banning/unverifying other admins
    if (($field === 'is_banned' || $field === 'is_verified') && $targetUser['is_admin'] && $currentUsername !== 'yasakei') {
        echo json_encode(['success' => false, 'message' => 'Only super admin can modify other admins']);
        $conn->close();
        exit;
    }
    
    $sql = "UPDATE reporters SET $field = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $value, $userId);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'User updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update user']);
    }

    $conn->close();
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
