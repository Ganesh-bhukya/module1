<?php
require_once __DIR__ . '/../config/db.php';

echo "Initializing Database...\n";

$sqlFile = __DIR__ . '/schema.sql';
if (!file_exists($sqlFile)) {
    die("Error: schema.sql not found at $sqlFile\n");
}

$sql = file_get_contents($sqlFile);

// Execute multi_query
if ($conn->multi_query($sql)) {
    do {
        // Store first result set
        if ($result = $conn->store_result()) {
            $result->free();
        }
        // Check if there are more results
    } while ($conn->next_result());

    if ($conn->errno) {
        echo "Error executing schema: " . $conn->error . "\n";
    } else {
        echo "Database schema and stored procedures imported successfully!\n";
    }
} else {
    echo "Error: " . $conn->error . "\n";
}

$conn->close();
?>