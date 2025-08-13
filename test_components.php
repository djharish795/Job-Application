<?php
// Test script to check for any immediate PHP errors
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>PHP Error Check</h2>";

try {
    // Test autoload
    require_once 'vendor/autoload.php';
    echo "<p style='color: green;'>✅ Autoload successful!</p>";
    
    // Test config
    require_once 'config.php';
    echo "<p style='color: green;'>✅ Config loaded successfully!</p>";
    
    // Test database connection
    $db = getDbConnection();
    echo "<p style='color: green;'>✅ Database connection successful!</p>";
    
    // Test PHPMailer
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    echo "<p style='color: green;'>✅ PHPMailer loaded successfully!</p>";
    
    echo "<p style='color: blue;'>🎉 All components are working correctly!</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
