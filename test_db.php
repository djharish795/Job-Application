<?php
/**
 * Simple Database Connection Test
 */
require_once 'config.php';

echo "<h2>Database Connection Test</h2>";

try {
    // Test database connection
    $db = getDbConnection();
    echo "<p style='color: green;'>✅ Database connection successful!</p>";
    
    // Test if our table exists
    $stmt = $db->query("SHOW TABLES LIKE 'job_applications'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✅ Table 'job_applications' exists!</p>";
        
        // Count existing records
        $countStmt = $db->query("SELECT COUNT(*) as total FROM job_applications");
        $count = $countStmt->fetch()['total'];
        echo "<p style='color: blue;'>📊 Current applications in database: $count</p>";
    } else {
        echo "<p style='color: red;'>❌ Table 'job_applications' not found!</p>";
        echo "<p>Please run the database.sql file first.</p>";
    }
    
} catch(Exception $e) {
    echo "<p style='color: red;'>❌ Connection failed: " . $e->getMessage() . "</p>";
    echo "<p><strong>Common fixes:</strong></p>";
    echo "<ul>";
    echo "<li>Make sure XAMPP MySQL is running</li>";
    echo "<li>Check database name in config.php</li>";
    echo "<li>Verify database exists in phpMyAdmin</li>";
    echo "</ul>";
}
?>
