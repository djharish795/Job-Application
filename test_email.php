<?php
require_once 'config.php';
require_once 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

echo "<h2>Email SMTP Test</h2>";

$mail = new PHPMailer(true);

try {
    // Server settings
    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USERNAME;
    $mail->Password   = SMTP_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = SMTP_PORT;

    // Recipients
    $mail->setFrom(SMTP_USERNAME, 'Job Application Test');
    $mail->addAddress(ADMIN_EMAIL);

    // Content
    $mail->isHTML(true);
    $mail->Subject = 'SMTP Test - Job Application System';
    $mail->Body    = '<h3>Test Email</h3><p>If you receive this email, your SMTP configuration is working correctly!</p>';

    $mail->send();
    echo "<p style='color: green;'>✅ Test email sent successfully!</p>";
    echo "<p>Check your inbox at: " . ADMIN_EMAIL . "</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Email could not be sent. Error: {$mail->ErrorInfo}</p>";
    echo "<p><strong>Common fixes:</strong></p>";
    echo "<ul>";
    echo "<li>Verify Gmail credentials in config.php</li>";
    echo "<li>Make sure you used App Password (not regular password)</li>";
    echo "<li>Check if 2FA is enabled on Gmail</li>";
    echo "<li>Verify internet connection</li>";
    echo "</ul>";
}
?>
