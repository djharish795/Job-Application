<?php
/**
 * Database Configuration File
 * Reference: PHP PDO Documentation - https://www.php.net/manual/en/book.pdo.php
 */

// Database configuration constants
define('DB_HOST', 'localhost');
define('DB_NAME', 'job_application_db');
define('DB_USER', 'root');
define('DB_PASS', ''); // Default XAMPP password is empty

// Email configuration constants
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'djharish795@gmail.com'); // Replace with your Gmail
define('SMTP_PASSWORD', 'djmrackuuopnafoz');    // Replace with your Gmail App Password
define('ADMIN_EMAIL', 'eppilisuresh994@gmail.com');      // Replace with admin email

// File upload configuration
define('UPLOAD_DIR', 'uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB in bytes
define('ALLOWED_EXTENSIONS', ['pdf', 'doc', 'docx']);

/**
 * Database Connection Class using PDO
 * Implements singleton pattern for efficient connection management
 */
class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            // Create PDO connection with error handling
            $this->connection = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch(PDOException $e) {
            die("Connection failed: " . $e->getMessage());
        }
    }
    
    /**
     * Get database instance (Singleton pattern)
     * @return Database
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Get PDO connection
     * @return PDO
     */
    public function getConnection() {
        return $this->connection;
    }
}

/**
 * Utility function to get database connection
 * @return PDO
 */
function getDbConnection() {
    return Database::getInstance()->getConnection();
}
?>
