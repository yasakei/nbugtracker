<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $bugId = $_GET['id'] ?? null;

    if (!$bugId) {
        echo json_encode(['success' => false, 'message' => 'Missing bug ID']);
        exit;
    }

    $conn = getDBConnection();
    $sql = "SELECT b.*, c.name as category_name, c.color as category_color, 
                   s.name as status_name, s.color as status_color
            FROM bugs b
            JOIN categories c ON b.category_id = c.id
            JOIN statuses s ON b.status_id = s.id
            WHERE b.id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $bugId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $bug = $result->fetch_assoc();
        echo json_encode(['success' => true, 'bug' => $bug]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Bug not found']);
    }

    $conn->close();
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
