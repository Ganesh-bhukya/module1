<?php
header('Content-Type: application/json');
require_once '../config/db.php';

// Logic 1: Capture User IP
$ip_address = $_SERVER['REMOTE_ADDR'];

// Determine Poll ID and Option ID from input
$input = json_decode(file_get_contents('php://input'), true);
$poll_id = $input['poll_id'] ?? null;
$option_id = $input['option_id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

if (!$poll_id || !$option_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Poll ID and Option ID are required']);
    exit;
}

// Logic 2, 3, 4: Check IP, Insert Vote, Insert Log (Handled by Stored Procedure)
if ($stmt = $conn->prepare("CALL sp_cast_vote(?, ?, ?)")) {
    $stmt->bind_param("iis", $poll_id, $option_id, $ip_address);

    if ($stmt->execute()) {
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        // Logic 5: Return Success Response
        echo json_encode(['success' => true, 'message' => $row['message'] ?? 'Vote recorded']);
    } else {
        // Handle Logic 3 (Error Response)
        // 1644 is user-defined signal from MySQL
        if ($conn->errno == 1644) {
            http_response_code(409); // Conflict
            echo json_encode(['error' => 'You have already voted in this poll.']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Database error: ' . $stmt->error]);
        }
    }
    $stmt->close();
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Prepare failed: ' . $conn->error]);
}

$conn->close();
?>