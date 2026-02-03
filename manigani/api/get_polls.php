<?php
header('Content-Type: application/json');
require_once '../config/db.php';

try {
    $sql = "SELECT id, question, created_at FROM polls WHERE status = 'active' ORDER BY created_at DESC";
    $result = $conn->query($sql);

    $polls = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $polls[] = $row;
        }
    }

    echo json_encode(['success' => true, 'polls' => $polls]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}

$conn->close();
?>