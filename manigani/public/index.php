<?php
require_once '../config/db.php';

$sql = "SELECT * FROM polls WHERE status = 'active' ORDER BY created_at DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Active Polls</title>
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f6f9; padding: 2rem; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { margin-top: 0; color: #333; }
        ul { list-style: none; padding: 0; }
        li { margin-bottom: 1rem; }
        a { display: block; padding: 1rem; background: #e8f0fe; color: #1a73e8; text-decoration: none; border-radius: 4px; transition: background 0.2s; }
        a:hover { background: #d2e3fc; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Active Polls</h1>
        <?php if ($result && $result->num_rows > 0): ?>
            <ul>
                <?php while($poll = $result->fetch_assoc()): ?>
                    <li>
                        <a href="view_poll.php?id=<?= $poll['id'] ?>">
                            <?= htmlspecialchars($poll['question']) ?>
                        </a>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php else: ?>
            <p>No active polls found.</p>
        <?php endif; ?>
    </div>
</body>
</html>