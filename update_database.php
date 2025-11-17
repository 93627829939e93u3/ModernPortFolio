<?php
/**
 * Database Update Script
 * Run this once to add missing columns
 */

require_once __DIR__ . '/config/database.php';

$database = new Database();
$db = $database->getConnection();

echo "<h2>Database Update Script</h2>";
echo "<p>Adding missing columns...</p>";

try {
    // Check if reply_message column exists
    $stmt = $db->query("SHOW COLUMNS FROM messages LIKE 'reply_message'");
    $columnExists = $stmt->fetch();
    
    if (!$columnExists) {
        // Add reply_message column
        $db->exec("ALTER TABLE messages ADD COLUMN reply_message TEXT AFTER message");
        echo "<p style='color: green;'>✓ Added 'reply_message' column to messages table</p>";
    } else {
        echo "<p style='color: blue;'>ℹ 'reply_message' column already exists</p>";
    }
    
    echo "<hr>";
    echo "<h3>Database Update Complete!</h3>";
    echo "<p><a href='admin/messages.php'>Go to Messages Manager</a></p>";
    echo "<p style='color: orange;'><strong>Important:</strong> Delete this file (update_database.php) after running for security!</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
    echo "<p>Make sure:</p>";
    echo "<ol>";
    echo "<li>Database 'portfolio_db' exists</li>";
    echo "<li>All tables are created (run schema.sql)</li>";
    echo "<li>Database credentials are correct in config/database.php</li>";
    echo "</ol>";
}
?>
