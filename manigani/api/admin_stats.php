<?php
header('Content-Type: application/json');
require_once '../config/db.php';

$poll_id = $_GET['poll_id'] ?? null;

if (!$poll_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Poll ID is required']);
    exit;
}

try {
    // Fetch Poll Question
    $qStmt = $conn->prepare("SELECT question FROM polls WHERE id = ?");
    $qStmt->bind_param("i", $poll_id);
    $qStmt->execute();
    $qResult = $qStmt->get_result();
    $questionData = $qResult->fetch_assoc();
    $qStmt->close();

    if (!$questionData) {
        http_response_code(404);
        echo json_encode(['error' => 'Poll not found']);
        exit;
    }

    // Fetch Votes with IP and Option
    $sql = "SELECT 
                v.ip_address, 
                po.option_text, 
                v.created_at,
                v.status
            FROM votes v
            JOIN poll_options po ON v.poll_option_id = po.id
            WHERE v.poll_id = ?
            ORDER BY v.created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $poll_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $votes = [];
    while ($row = $result->fetch_assoc()) {
        $votes[] = $row;
    }
    $stmt->close();

    echo json_encode([
        'question' => $questionData['question'],
        'votes' => $votes
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

$conn->close();
?>