<?php
header('Content-Type: application/json');
require_once '../config/db.php';

// Accept JSON input
$input = json_decode(file_get_contents('php://input'), true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

if (empty($input['question']) || empty($input['options']) || !is_array($input['options'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid input. Question and options are required.']);
    exit;
}

try {
    $conn->begin_transaction();

    // 1. Insert Poll
    $stmt = $conn->prepare("INSERT INTO polls (question, status) VALUES (?, 'active')");
    $stmt->bind_param("s", $input['question']);

    if (!$stmt->execute()) {
        throw new Exception("Error creating poll: " . $stmt->error);
    }
    $poll_id = $conn->insert_id;
    $stmt->close();

    // 2. Insert Options
    $stmtOption = $conn->prepare("INSERT INTO poll_options (poll_id, option_text, sort_order) VALUES (?, ?, ?)");

    foreach ($input['options'] as $index => $option_text) {
        $option_text = trim($option_text);
        if (!empty($option_text)) {
            $stmtOption->bind_param("isi", $poll_id, $option_text, $index);
            if (!$stmtOption->execute()) {
                throw new Exception("Error adding option: " . $stmtOption->error);
            }
        }
    }
    $stmtOption->close();

    $conn->commit();
    echo json_encode(['success' => true, 'poll_id' => $poll_id, 'message' => 'Poll created successfully']);

} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}

$conn->close();
?>