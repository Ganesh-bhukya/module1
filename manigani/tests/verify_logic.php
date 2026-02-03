<?php
// tests/verify_logic.php
require_once __DIR__ . '/../config/db.php';

function test($name, $condition)
{
    echo $name . ": " . ($condition ? "PASS" : "FAIL") . "\n";
}

try {
    // 1. Setup: Create a test poll
    $conn->query("INSERT INTO polls (question, status) VALUES ('Test Poll', 'active')");
    $poll_id = $conn->insert_id;
    $conn->query("INSERT INTO poll_options (poll_id, option_text, sort_order) VALUES ($poll_id, 'Option A', 1)");
    $option_id = $conn->insert_id;
    $test_ip = "192.168.1.100";

    echo "--- Starting Verification for Poll ID: $poll_id ---\n";

    // 2. Test: Cast Vote
    $conn->query("CALL sp_cast_vote($poll_id, $option_id, '$test_ip')");
    $res = $conn->query("SELECT status FROM votes WHERE poll_id=$poll_id AND ip_address='$test_ip' AND status='active'");
    test("Vote Cast (Active)", $res->num_rows === 1);

    // 3. Test: Prevent Duplicate Vote
    try {
        $conn->query("CALL sp_cast_vote($poll_id, $option_id, '$test_ip')");
        test("Prevent Double Vote", false); // Should not reach here
    } catch (Exception $e) {
        test("Prevent Double Vote", true); // Should error
    }

    // 4. Test: Revoke Vote
    $conn->query("CALL sp_revoke_vote($poll_id, '$test_ip')");
    $res = $conn->query("SELECT status FROM votes WHERE poll_id=$poll_id AND ip_address='$test_ip' AND status='active'");
    test("Vote No Longer Active", $res->num_rows === 0);

    $res = $conn->query("SELECT * FROM vote_logs WHERE action='revoked' AND ip_address='$test_ip'");
    test("Revoke Action Logged", $res->num_rows === 1);

    // 5. Test: Re-vote (Allow same IP to vote again)
    $conn->query("CALL sp_cast_vote($poll_id, $option_id, '$test_ip')");
    $res = $conn->query("SELECT status FROM votes WHERE poll_id=$poll_id AND ip_address='$test_ip' AND status='active'");
    test("Re-vote Allowed", $res->num_rows === 1);

    // 6. Test: History Check
    $res = $conn->query("SELECT COUNT(*) as c FROM vote_logs WHERE ip_address='$test_ip'");
    $row = $res->fetch_assoc();
    // Should have: 1 cast, 1 revoke, 1 cast = 3 logs
    test("Full History Maintained (3 logs)", $row['c'] == 3);

    // Cleanup
    $conn->query("DELETE FROM polls WHERE id=$poll_id");
    echo "--- Verification Complete ---\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>