<?php
// includes/sms_helper.php
// This file handles all SMS functionality for the attendance system

require_once __DIR__ . '/../config/sms_config.php';

class SMSHelper {
    private $pdo;
    private $smsConfig;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->smsConfig = new SMSConfig();
        // Set to use Fast2SMS gateway (your API key is already in sms_config.php)
        $this->smsConfig->setGateway('fast2sms');
    }
    
    /**
     * Send attendance notification to parent
     */
    public function sendAttendanceNotification($student_id, $student_name, $parent_phone, $status, $date) {
        // Get message template based on status
        $message = $this->getMessageTemplate($student_name, $status, $date);
        
        // Clean phone number (remove any special characters)
        $parent_phone = preg_replace('/[^0-9]/', '', $parent_phone);
        
        // Validate phone number
        if(strlen($parent_phone) != 10) {
            $this->logSMS($student_id, $student_name, $parent_phone, $message, 'failed', 'Invalid phone number', $date);
            return ['success' => false, 'message' => 'Invalid phone number'];
        }
        
        // Send SMS using Fast2SMS
        $result = $this->smsConfig->sendSMS($parent_phone, $message);
        
        // Log the attempt in database
        $this->logSMS($student_id, $student_name, $parent_phone, $message, 
                     $result['success'] ? 'sent' : 'failed', 
                     json_encode($result), $date);
        
        return $result;
    }
    
    /**
     * Get message template for different attendance statuses
     */
    private function getMessageTemplate($student_name, $status, $date) {
        $date_formatted = date('d/m/Y', strtotime($date));
        
        switch($status) {
            case 'present':
                return "✅ Attendance Alert: Your child {$student_name} was PRESENT in school on {$date_formatted}. Thank you for your support! - School Management";
                
            case 'absent':
                return "❌ Attendance Alert: Your child {$student_name} was ABSENT on {$date_formatted}. Please check with your child or contact school. - School Management";
                
            case 'late':
                return "⏰ Attendance Alert: Your child {$student_name} was LATE to school on {$date_formatted}. Please ensure your child arrives on time. - School Management";
                
            default:
                return "Attendance Alert: Your child {$student_name} attendance has been marked as {$status} on {$date_formatted}. - School Management";
        }
    }
    
    /**
     * Log SMS to database for tracking
     */
    public function logSMS($student_id, $student_name, $parent_phone, $message, $status, $response, $date) {
        try {
            // Check if sms_logs table exists, if not create it
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'sms_logs'");
            if($stmt->rowCount() == 0) {
                $this->createSMSTable();
            }
            
            // Insert log entry
            $stmt = $this->pdo->prepare("INSERT INTO sms_logs (student_id, student_name, parent_phone, message, status, response, date) 
                                         VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$student_id, $student_name, $parent_phone, $message, $status, $response, $date]);
            
        } catch(PDOException $e) {
            // Log error to file if database fails
            error_log("Failed to log SMS: " . $e->getMessage());
            $this->logToFile("Database Error: " . $e->getMessage());
        }
    }
    
    /**
     * Create sms_logs table if not exists
     */
    private function createSMSTable() {
        $sql = "CREATE TABLE IF NOT EXISTS sms_logs (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    student_id INT,
                    student_name VARCHAR(100),
                    parent_phone VARCHAR(20),
                    message TEXT,
                    status VARCHAR(20),
                    response TEXT,
                    date DATE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )";
        $this->pdo->exec($sql);
    }
    
    /**
     * Send bulk SMS notifications for multiple students
     */
    public function sendBulkAttendanceNotifications($attendance_data) {
        $success_count = 0;
        $failed_count = 0;
        $results = [];
        
        foreach($attendance_data as $data) {
            // Check if SMS should be sent for this student
            $send_sms = isset($data['sms_notification']) ? $data['sms_notification'] : true;
            $has_phone = !empty($data['parent_phone']);
            
            if($send_sms && $has_phone) {
                $result = $this->sendAttendanceNotification(
                    $data['student_id'],
                    $data['student_name'],
                    $data['parent_phone'],
                    $data['status'],
                    $data['date']
                );
                
                if($result['success']) {
                    $success_count++;
                } else {
                    $failed_count++;
                }
                
                $results[] = $result;
                
                // Small delay to avoid API rate limiting
                usleep(500000); // 0.5 second delay between SMS
            }
        }
        
        return [
            'success_count' => $success_count,
            'failed_count' => $failed_count,
            'total' => count($attendance_data),
            'results' => $results
        ];
    }
    
    /**
     * Get SMS logs for a student
     */
    public function getSMSLogs($student_id = null, $limit = 50) {
        try {
            if($student_id) {
                $stmt = $this->pdo->prepare("SELECT * FROM sms_logs WHERE student_id = ? ORDER BY created_at DESC LIMIT ?");
                $stmt->execute([$student_id, $limit]);
            } else {
                $stmt = $this->pdo->prepare("SELECT * FROM sms_logs ORDER BY created_at DESC LIMIT ?");
                $stmt->execute([$limit]);
            }
            return $stmt->fetchAll();
        } catch(PDOException $e) {
            return [];
        }
    }
    
    /**
     * Get SMS statistics
     */
    public function getSMSStatistics() {
        try {
            $stats = [];
            
            // Total SMS sent
            $stmt = $this->pdo->query("SELECT COUNT(*) as total FROM sms_logs WHERE status = 'sent'");
            $stats['total_sent'] = $stmt->fetchColumn();
            
            // Total SMS failed
            $stmt = $this->pdo->query("SELECT COUNT(*) as total FROM sms_logs WHERE status = 'failed'");
            $stats['total_failed'] = $stmt->fetchColumn();
            
            // Today's SMS
            $stmt = $this->pdo->prepare("SELECT COUNT(*) as total FROM sms_logs WHERE status = 'sent' AND DATE(created_at) = CURDATE()");
            $stmt->execute();
            $stats['today_sent'] = $stmt->fetchColumn();
            
            return $stats;
        } catch(PDOException $e) {
            return ['total_sent' => 0, 'total_failed' => 0, 'today_sent' => 0];
        }
    }
    
    /**
     * Log to file for debugging
     */
    private function logToFile($message) {
        $logDir = __DIR__ . '/../sms_logs';
        if(!is_dir($logDir)) {
            mkdir($logDir, 0777, true);
        }
        
        $logFile = $logDir . '/sms_helper_' . date('Y-m-d') . '.log';
        $logEntry = date('Y-m-d H:i:s') . " | " . $message . "\n";
        file_put_contents($logFile, $logEntry, FILE_APPEND);
    }
}
?>