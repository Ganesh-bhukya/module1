<?php
header('Content-Type: application/json');
require_once '../config/db.php';

$poll_id = $_GET['id'] ?? null;

if (!$poll_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Poll ID required']);
    exit;
}

// 1. Get Poll Question (Optional but good for context)
$poll_question = '';
if ($stmt = $conn->prepare("SELECT question FROM polls WHERE id = ?")) {
    $stmt->bind_param("i", $poll_id);
    $stmt->execute();
    $stmt->bind_result($poll_question);
    $stmt->fetch();
    $stmt->close();
}

if (!$poll_question) {
    http_response_code(404);
    echo json_encode(['error' => 'Poll not found']);
    exit;
}

// 2. Return vote count per option
$results = [];
// Query matches logic: active polls, count active votes
$sql = "SELECT 
            po.id, 
            po.option_text, 
            COUNT(v.id) as votes
        FROM poll_options po
        LEFT JOIN votes v ON po.id = v.poll_option_id AND v.status = 'active'
        WHERE po.poll_id = ?
        GROUP BY po.id
        ORDER BY po.sort_order";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $poll_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $results[] = $row;
    }
    $stmt->close();
}

// JSON response
echo json_encode([
    'question' => $poll_question,
    'options' => $results
]);

$conn->close();
?>