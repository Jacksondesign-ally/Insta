<?php
// Include database configuration
require_once 'api.php';

class LoanReminder {
    private $pdo;
    private $config;
    
    public function __construct($pdo, $config) {
        $this->pdo = $pdo;
        $this->config = $config;
    }
    
    public function sendReminders() {
        // Get loans due in the next 3 days or overdue
        $stmt = $this->pdo->query("
            SELECT l.*, c.name, c.email, c.phone 
            FROM loans l 
            JOIN clients c ON l.client_id = c.id 
            WHERE l.status = 'approved' 
            AND l.paid = 0 
            AND (l.repayment_date <= DATE_ADD(CURDATE(), INTERVAL 3 DAY))
        ");
        
        $sent = 0;
        while ($loan = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $daysLeft = $this->daysBetween(date('Y-m-d'), $loan['repayment_date']);
            $status = $this->sendReminder($loan, $daysLeft);
            if ($status) $sent++;
        }
        
        return ['sent' => $sent, 'total' => $stmt->rowCount()];
    }
    
    private function sendReminder($loan, $daysLeft) {
        $subject = "Loan Repayment Reminder";
        $message = $this->getMessage($loan, $daysLeft);
        
        // Send email
        if (!empty($loan['email'])) {
            $this->sendEmail($loan['email'], $subject, $message);
        }
        
        // Log the reminder
        $stmt = $this->pdo->prepare("
            INSERT INTO reminders (loan_id, client_id, type, status, days_remaining, created_at) 
            VALUES (?, ?, 'reminder', 'sent', ?, NOW())
        ");
        $stmt->execute([$loan['id'], $loan['client_id'], $daysLeft]);
        
        return true;
    }
    
    private function getMessage($loan, $daysLeft) {
        $dueDate = date('F j, Y', strtotime($loan['repayment_date']));
        $amount = number_format($loan['amount'], 2);
        
        if ($daysLeft < 0) {
            $days = abs($daysLeft);
            return "Hello {$loan['name']},\n\n" .
                   "Your loan of N$ {$amount} is {$days} days overdue. " .
                   "Please make the payment immediately to avoid additional charges.\n\n" .
                   "Due Date: {$dueDate}\n" .
                   "Reference: {$loan['id']}\n\n" .
                   "Thank you,\nInsta Funding";
        } else {
            return "Hello {$loan['name']},\n\n" .
                   "This is a friendly reminder that your loan payment of N$ {$amount} is due in {$daysLeft} days.\n\n" .
                   "Due Date: {$dueDate}\n" .
                   "Reference: {$loan['id']}\n\n" .
                   "Thank you,\nInsta Funding";
        }
    }
    
    private function sendEmail($to, $subject, $message) {
        $headers = "From: " . $this->config['smtp_from'] . "\r\n";
        $headers .= "Reply-To: " . $this->config['smtp_from'] . "\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        return mail($to, $subject, $message, $headers);
    }
    
    private function daysBetween($date1, $date2) {
        $date1 = new DateTime($date1);
        $date2 = new DateTime($date2);
        return $date2->diff($date1)->format('%r%a');
    }
}

// Create necessary tables if they don't exist
$tables = [
    "CREATE TABLE IF NOT EXISTS reminders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        loan_id VARCHAR(20) NOT NULL,
        client_id VARCHAR(16) NOT NULL,
        type ENUM('reminder', 'escalation') NOT NULL,
        status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
        days_remaining INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        sent_at TIMESTAMP NULL,
        INDEX idx_loan (loan_id),
        INDEX idx_client (client_id),
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    "CREATE TABLE IF NOT EXISTS client_scores (
        client_id VARCHAR(16) PRIMARY KEY,
        score INT DEFAULT 500,
        last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];

foreach ($tables as $sql) {
    try {
        $pdo->exec($sql);
    } catch (Exception $e) {
        // Log error but continue
        error_log("Error creating table: " . $e->getMessage());
    }
}

// Run reminders
$config = getCfg($cfgPath);
$reminder = new LoanReminder($pdo, $config);
$result = $reminder->sendReminders();

echo json_encode([
    'status' => 'success',
    'message' => "Sent {$result['sent']} reminders out of {$result['total']} due loans"
]);
