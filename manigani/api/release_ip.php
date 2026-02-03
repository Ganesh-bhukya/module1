<?php
header('Content-Type: application/json');
require_once '../config/db.php';

// Accept JSON
$input = json_decode(file_get_contents('php://input'), true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$poll_id = $input['poll_id'] ?? null;
$ip_address = $input['ip_address'] ?? null;

if (!$poll_id || !$ip_address) {
    http_response_code(400);
    echo json_encode(['error' => 'Poll ID and IP Address are required']);
    exit;
}

try {
    // 1. Call Stored Procedure to Revoke Vote
    $stmt = $conn->prepare("CALL sp_revoke_vote(?, ?)");
    $stmt->bind_param("is", $poll_id, $ip_address);

    if ($stmt->execute()) {
        $stmt->close(); // Close before running next query

        // 2. Fetch updated vote counts (Requirement: Return updated vote counts)
        $results = [];
        $sql = "SELECT 
                    po.id, 
                    po.option_text, 
                    COUNT(v.id) as votes
                FROM poll_options po
                LEFT JOIN votes v ON po.id = v.poll_option_id AND v.status = 'active'
                WHERE po.poll_id = ?
                GROUP BY po.id
                ORDER BY po.sort_order";

        if ($stmtCount = $conn->prepare($sql)) {
            $stmtCount->bind_param("i", $poll_id);
            $stmtCount->execute();
            $res = $stmtCount->get_result();
            while ($row = $res->fetch_assoc()) {
                $results[] = $row;
            }
            $stmtCount->close();
        }

        echo json_encode([
            'success' => true,
            'message' => 'IP released successfully',
            'updated_counts' => $results
        ]);

    } else {
        // Handle cases where no active vote existed
        http_response_code(400); // Bad request or Not Found logic
        echo json_encode(['error' => 'Failed to release IP. possibly no active vote found. ' . $conn->error]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}

$conn->close();
?>