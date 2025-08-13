<?php
/**
 * Job Application Form Processing Script
 * Reference: PHP Manual - https://www.php.net/manual/en/
 * PHPMailer Documentation - https://github.com/PHPMailer/PHPMailer
 */

// Start session and include configuration
session_start();
require_once 'config.php';

// Set JSON response header
header('Content-Type: application/json');

// CSRF Protection (basic implementation)
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Job Application Handler Class
 * Handles all job application processing logic
 */
class JobApplicationHandler {
    private $db;
    private $errors = [];
    private $uploadDir;
    
    public function __construct() {
        $this->db = getDbConnection();
        $this->uploadDir = UPLOAD_DIR;
        
        // Create upload directory if it doesn't exist
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }
    
    /**
     * Process the job application
     * @return array Response array with success status and message
     */
    public function processApplication() {
        try {
            // Validate request method
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            // Validate and sanitize input data
            $applicationData = $this->validateAndSanitizeInput();
            
            // Handle file upload
            $fileData = $this->handleFileUpload();
            
            // Combine application and file data
            $fullApplicationData = array_merge($applicationData, $fileData);
            
            // Save to database
            $applicationId = $this->saveToDatabase($fullApplicationData);
            
            // Send email notification
            $this->sendEmailNotification($fullApplicationData, $applicationId);
            
            return [
                'success' => true,
                'message' => 'Your application has been submitted successfully! We will contact you soon.',
                'application_id' => $applicationId
            ];
            
        } catch (\PHPMailer\PHPMailer\Exception $e) {
            error_log("Application processing error: " . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Server error occurred while processing your application',
                'errors' => $this->errors
            ];
        } catch (Exception $e) {
            error_log("Application processing error: " . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Server error occurred while processing your application',
                'errors' => $this->errors
            ];
        }
    }
    
    /**
     * Validate and sanitize input data
     * @return array Cleaned application data
     */
    private function validateAndSanitizeInput() {
        $data = [];
        
        // Required fields validation
        $requiredFields = [
            'full_name' => 'Full Name',
            'email' => 'Email Address',
            'phone' => 'Phone Number',
            'position_applied' => 'Position Applied',
            'experience_level' => 'Experience Level'
        ];
        
        foreach ($requiredFields as $field => $label) {
            if (empty($_POST[$field])) {
                throw new Exception("$label is required");
            }
            
            $data[$field] = $this->sanitizeInput($_POST[$field]);
        }
        
        // Optional cover letter
        $data['cover_letter'] = isset($_POST['cover_letter']) ? 
            $this->sanitizeInput($_POST['cover_letter']) : '';
        
        // Specific field validations
        $this->validateSpecificFields($data);
        
        return $data;
    }
    
    /**
     * Sanitize input data
     * @param string $input Raw input data
     * @return string Sanitized data
     */
    private function sanitizeInput($input) {
        $input = trim($input);
        $input = stripslashes($input);
        $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
        return $input;
    }
    
    /**
     * Validate specific fields with custom rules
     * @param array $data Application data
     */
    private function validateSpecificFields($data) {
        // Name validation (letters, spaces, apostrophes, hyphens only)
        if (!preg_match("/^[a-zA-Z\s'.-]+$/", $data['full_name'])) {
            throw new Exception('Full name contains invalid characters');
        }
        
        if (strlen($data['full_name']) < 2 || strlen($data['full_name']) > 100) {
            throw new Exception('Full name must be between 2 and 100 characters');
        }
        
        // Email validation
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email address format');
        }
        
        if (strlen($data['email']) > 150) {
            throw new Exception('Email address is too long');
        }
        
        // Phone validation
        $phoneClean = preg_replace('/[^0-9+]/', '', $data['phone']);
        if (strlen($phoneClean) < 10 || strlen($phoneClean) > 15) {
            throw new Exception('Phone number must be between 10 and 15 digits');
        }
        
        // Position validation
        $validPositions = [
            'Frontend Developer', 'Backend Developer', 'Full Stack Developer',
            'UI/UX Designer', 'Project Manager', 'Quality Assurance Engineer'
        ];
        
        if (!in_array($data['position_applied'], $validPositions)) {
            throw new Exception('Invalid position selected');
        }
        
        // Experience level validation
        $validExperience = ['Entry Level', 'Mid Level', 'Senior Level', 'Executive'];
        if (!in_array($data['experience_level'], $validExperience)) {
            throw new Exception('Invalid experience level selected');
        }
        
        // Cover letter length validation
        if (strlen($data['cover_letter']) > 1000) {
            throw new Exception('Cover letter must be less than 1000 characters');
        }
    }
    
    /**
     * Handle file upload with security measures
     * @return array File data
     */
    private function handleFileUpload() {
        if (!isset($_FILES['cv_file']) || $_FILES['cv_file']['error'] === UPLOAD_ERR_NO_FILE) {
            throw new Exception('CV file is required');
        }
        
        $file = $_FILES['cv_file'];
        
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('File upload failed: ' . $this->getUploadErrorMessage($file['error']));
        }
        
        // Validate file size (5MB limit)
        if ($file['size'] > MAX_FILE_SIZE) {
            throw new Exception('File size exceeds 5MB limit');
        }
        
        // Validate file type
        $allowedTypes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, $allowedTypes)) {
            throw new Exception('Invalid file type. Only PDF, DOC, and DOCX files are allowed');
        }
        
        // Validate file extension
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($fileExtension, ALLOWED_EXTENSIONS)) {
            throw new Exception('Invalid file extension');
        }
        
        // Generate unique filename
        $uniqueFilename = $this->generateUniqueFilename($file['name']);
        $uploadPath = $this->uploadDir . $uniqueFilename;
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            throw new Exception('Failed to save uploaded file');
        }
        
        // Set proper file permissions
        chmod($uploadPath, 0644);
        
        return [
            'cv_filename' => $uniqueFilename,
            'cv_original_name' => $file['name']
        ];
    }
    
    /**
     * Generate unique filename for uploaded file
     * @param string $originalName Original filename
     * @return string Unique filename
     */
    private function generateUniqueFilename($originalName) {
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $baseName = pathinfo($originalName, PATHINFO_FILENAME);
        $baseName = preg_replace('/[^a-zA-Z0-9-_]/', '', $baseName);
        
        return date('Y-m-d_H-i-s') . '_' . uniqid() . '_' . $baseName . '.' . $extension;
    }
    
    /**
     * Save application data to database
     * @param array $data Complete application data
     * @return int Application ID
     */
    private function saveToDatabase($data) {
        try {
            $sql = "INSERT INTO job_applications (
                        full_name, email, phone, position_applied, experience_level,
                        cover_letter, cv_filename, cv_original_name
                    ) VALUES (
                        :full_name, :email, :phone, :position_applied, :experience_level,
                        :cover_letter, :cv_filename, :cv_original_name
                    )";
            
            $stmt = $this->db->prepare($sql);
            
            // Bind parameters
            $stmt->bindParam(':full_name', $data['full_name']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':phone', $data['phone']);
            $stmt->bindParam(':position_applied', $data['position_applied']);
            $stmt->bindParam(':experience_level', $data['experience_level']);
            $stmt->bindParam(':cover_letter', $data['cover_letter']);
            $stmt->bindParam(':cv_filename', $data['cv_filename']);
            $stmt->bindParam(':cv_original_name', $data['cv_original_name']);
            
            $stmt->execute();
            
            return $this->db->lastInsertId();
            
        } catch (PDOException $e) {
            error_log("Database error: " . $e->getMessage());
            throw new Exception('Failed to save application data');
        }
    }
    
    /**
     * Send email notification to admin
     * @param array $data Application data
     * @param int $applicationId Application ID
     */
    private function sendEmailNotification($data, $applicationId) {
        // Include PHPMailer
        require_once 'vendor/autoload.php';
        
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        
        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host       = SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_USERNAME;
            $mail->Password   = SMTP_PASSWORD;
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = SMTP_PORT;
            
            // Recipients
            $mail->setFrom(SMTP_USERNAME, 'Job Application System');
            $mail->addAddress(ADMIN_EMAIL, 'HR Department');
            $mail->addReplyTo($data['email'], $data['full_name']);
            
            // Attach CV file
            $cvPath = $this->uploadDir . $data['cv_filename'];
            if (file_exists($cvPath)) {
                $mail->addAttachment($cvPath, $data['cv_original_name']);
            }
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = 'New Job Application - ' . $data['position_applied'] . ' - ' . $data['full_name'];
            
            // Email body template
            $mail->Body = $this->generateEmailTemplate($data, $applicationId);
            $mail->AltBody = $this->generatePlainTextEmail($data, $applicationId);
            
            $mail->send();
            
        } catch (Exception $e) {
            error_log("Email sending failed: " . $mail->ErrorInfo);
            // Don't throw exception here as application is already saved
            // Just log the error
        }
    }
    
    /**
     * Generate HTML email template
     * @param array $data Application data
     * @param int $applicationId Application ID
     * @return string HTML email content
     */
    private function generateEmailTemplate($data, $applicationId) {
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #0d6efd; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f8f9fa; }
                .field { margin-bottom: 15px; }
                .label { font-weight: bold; color: #0d6efd; }
                .footer { padding: 20px; text-align: center; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h2>New Job Application Received</h2>
                </div>
                <div class="content">
                    <div class="field">
                        <span class="label">Application ID:</span> #' . $applicationId . '
                    </div>
                    <div class="field">
                        <span class="label">Full Name:</span> ' . htmlspecialchars($data['full_name']) . '
                    </div>
                    <div class="field">
                        <span class="label">Email:</span> ' . htmlspecialchars($data['email']) . '
                    </div>
                    <div class="field">
                        <span class="label">Phone:</span> ' . htmlspecialchars($data['phone']) . '
                    </div>
                    <div class="field">
                        <span class="label">Position Applied:</span> ' . htmlspecialchars($data['position_applied']) . '
                    </div>
                    <div class="field">
                        <span class="label">Experience Level:</span> ' . htmlspecialchars($data['experience_level']) . '
                    </div>';
        
        if (!empty($data['cover_letter'])) {
            $html .= '
                    <div class="field">
                        <span class="label">Cover Letter:</span><br>
                        ' . nl2br(htmlspecialchars($data['cover_letter'])) . '
                    </div>';
        }
        
        $html .= '
                    <div class="field">
                        <span class="label">CV File:</span> ' . htmlspecialchars($data['cv_original_name']) . ' (attached)
                    </div>
                    <div class="field">
                        <span class="label">Application Date:</span> ' . date('Y-m-d H:i:s') . '
                    </div>
                </div>
                <div class="footer">
                    <p>This email was sent automatically by the Job Application System.</p>
                </div>
            </div>
        </body>
        </html>';
        
        return $html;
    }
    
    /**
     * Generate plain text email
     * @param array $data Application data
     * @param int $applicationId Application ID
     * @return string Plain text email content
     */
    private function generatePlainTextEmail($data, $applicationId) {
        $text = "NEW JOB APPLICATION RECEIVED\n\n";
        $text .= "Application ID: #$applicationId\n";
        $text .= "Full Name: " . $data['full_name'] . "\n";
        $text .= "Email: " . $data['email'] . "\n";
        $text .= "Phone: " . $data['phone'] . "\n";
        $text .= "Position Applied: " . $data['position_applied'] . "\n";
        $text .= "Experience Level: " . $data['experience_level'] . "\n";
        
        if (!empty($data['cover_letter'])) {
            $text .= "Cover Letter:\n" . $data['cover_letter'] . "\n\n";
        }
        
        $text .= "CV File: " . $data['cv_original_name'] . " (attached)\n";
        $text .= "Application Date: " . date('Y-m-d H:i:s') . "\n\n";
        $text .= "This email was sent automatically by the Job Application System.";
        
        return $text;
    }
    
    /**
     * Get human-readable upload error message
     * @param int $errorCode PHP upload error code
     * @return string Error message
     */
    private function getUploadErrorMessage($errorCode) {
        switch ($errorCode) {
            case UPLOAD_ERR_PARTIAL:
                return 'File was only partially uploaded';
            case UPLOAD_ERR_NO_FILE:
                return 'No file was uploaded';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Missing temporary folder';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Failed to write file to disk';
            case UPLOAD_ERR_EXTENSION:
                return 'File upload stopped by extension';
            case UPLOAD_ERR_FORM_SIZE:
            case UPLOAD_ERR_INI_SIZE:
                return 'File size exceeds limit';
            default:
                return 'Unknown upload error';
        }
    }
}

// Main execution
try {
    $handler = new JobApplicationHandler();
    $response = $handler->processApplication();
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error occurred while processing your application'
    ]);
    
    error_log("Fatal error in process_application.php: " . $e->getMessage());
}
?>
