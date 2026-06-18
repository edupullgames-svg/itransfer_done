<?php
/**
 * Email Automation Cron Job
 * 
 * This script handles all automated emails:
 * - Birthday wishes
 * - Subscription expiring reminders
 * - Subscription expired notices
 * - We miss you (inactive users)
 * - Weekly digests
 * - Post expiration warnings
 * - Festive greetings
 * 
 * SETUP: Add to crontab to run daily at 8:00 AM:
 * 0 8 * * * /usr/bin/php /path/to/your/site/cron/email_automation.php >> /var/log/itransfer_emails.log 2>&1
 */

// Prevent web access
if (php_sapi_name() !== 'cli' && !defined('CRON_RUNNING')) {
    die('This script can only be run from command line');
}

define('CRON_RUNNING', true);

// Load configuration
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/EmailService.php';

class EmailAutomation {
    private $pdo;
    private $emailService;
    private $logFile;
    
    public function __construct() {
        global $pdo;
        $this->pdo = $pdo;
        $this->emailService = new EmailService($pdo);
        $this->logFile = __DIR__ . '/logs/email_automation_' . date('Y-m-d') . '.log';
        
        // Ensure log directory exists
        if (!is_dir(__DIR__ . '/logs')) {
            mkdir(__DIR__ . '/logs', 0755, true);
        }
    }
    
    private function log($message) {
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[$timestamp] $message\n";
        file_put_contents($this->logFile, $logMessage, FILE_APPEND);
        echo $logMessage;
    }
    
    public function run() {
        $this->log("=== Starting Email Automation ===");
        
        // Run all automated email tasks
        $this->sendBirthdayEmails();
        $this->sendSubscriptionExpiringEmails();
        $this->sendSubscriptionExpiredEmails();
        $this->sendInactiveUserEmails();
        $this->sendPostExpirationEmails();
        $this->sendFestiveEmails();
        
        // Weekly digest runs on Mondays
        if (date('N') == 1) {
            $this->sendWeeklyDigests();
        }
        
        $this->log("=== Email Automation Complete ===\n");
    }
    
    /**
     * Send birthday wishes to users
     */
    private function sendBirthdayEmails() {
        $this->log("Checking for birthdays...");
        
        try {
            // Check if birthday column exists
            $columnCheck = $this->pdo->query("SHOW COLUMNS FROM users LIKE 'birthday'");
            if ($columnCheck->rowCount() === 0) {
                $this->log("Birthday column not found in users table. Skipping birthday emails.");
                return;
            }
            
            $stmt = $this->pdo->prepare("
                SELECT id, name, email 
                FROM users 
                WHERE DATE_FORMAT(birthday, '%m-%d') = DATE_FORMAT(CURDATE(), '%m-%d')
                AND status = 'active'
                AND (last_email_sent IS NULL OR last_email_sent < CURDATE())
            ");
            $stmt->execute();
            $users = $stmt->fetchAll();
            
            $count = 0;
            foreach ($users as $user) {
                if ($this->emailService->sendBirthdayWishes($user['email'], $user['name'])) {
                    $count++;
                    $this->log("Birthday email sent to: {$user['email']}");
                }
                usleep(500000); // 0.5 second delay between emails
            }
            
            $this->log("Birthday emails sent: $count");
        } catch (PDOException $e) {
            $this->log("Birthday email error: " . $e->getMessage());
        }
    }
    
    /**
     * Send subscription expiring reminders (3 days before)
     */
    private function sendSubscriptionExpiringEmails() {
        $this->log("Checking for expiring subscriptions...");
        
        try {
            $stmt = $this->pdo->prepare("
                SELECT u.id, u.name, u.email, s.plan, s.end_date
                FROM users u
                JOIN subscriptions s ON u.id = s.user_id
                WHERE s.status = 'active'
                AND s.end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)
                AND s.plan != 'free'
                AND (u.last_email_sent IS NULL OR u.last_email_sent < DATE_SUB(CURDATE(), INTERVAL 1 DAY))
            ");
            $stmt->execute();
            $users = $stmt->fetchAll();
            
            $count = 0;
            foreach ($users as $user) {
                if ($this->emailService->sendSubscriptionExpiringSoon(
                    $user['email'], 
                    $user['name'], 
                    $user['plan'],
                    $user['end_date']
                )) {
                    $count++;
                    $this->log("Expiring subscription email sent to: {$user['email']}");
                }
                usleep(500000);
            }
            
            $this->log("Subscription expiring emails sent: $count");
        } catch (PDOException $e) {
            $this->log("Subscription expiring email error: " . $e->getMessage());
        }
    }
    
    /**
     * Send subscription expired notices
     */
    private function sendSubscriptionExpiredEmails() {
        $this->log("Checking for expired subscriptions...");
        
        try {
            $stmt = $this->pdo->prepare("
                SELECT u.id, u.name, u.email, s.plan
                FROM users u
                JOIN subscriptions s ON u.id = s.user_id
                WHERE s.status = 'active'
                AND s.end_date = DATE_SUB(CURDATE(), INTERVAL 1 DAY)
                AND s.plan != 'free'
            ");
            $stmt->execute();
            $users = $stmt->fetchAll();
            
            $count = 0;
            foreach ($users as $user) {
                if ($this->emailService->sendSubscriptionExpired(
                    $user['email'], 
                    $user['name'], 
                    $user['plan']
                )) {
                    $count++;
                    
                    // Update subscription status
                    $updateStmt = $this->pdo->prepare("
                        UPDATE subscriptions SET status = 'expired' 
                        WHERE user_id = ? AND status = 'active'
                    ");
                    $updateStmt->execute([$user['id']]);
                    
                    $this->log("Expired subscription email sent to: {$user['email']}");
                }
                usleep(500000);
            }
            
            $this->log("Subscription expired emails sent: $count");
        } catch (PDOException $e) {
            $this->log("Subscription expired email error: " . $e->getMessage());
        }
    }
    
    /**
     * Send "We miss you" emails to inactive users (14+ days)
     */
    private function sendInactiveUserEmails() {
        $this->log("Checking for inactive users...");
        
        try {
            $stmt = $this->pdo->prepare("
                SELECT u.id, u.name, u.email,
                    (SELECT COUNT(*) FROM users WHERE created_at > DATE_SUB(CURDATE(), INTERVAL 14 DAY)) as new_teachers
                FROM users u
                WHERE u.status = 'active'
                AND u.last_login < DATE_SUB(CURDATE(), INTERVAL 14 DAY)
                AND (u.last_email_sent IS NULL OR u.last_email_sent < DATE_SUB(CURDATE(), INTERVAL 7 DAY))
                LIMIT 50
            ");
            $stmt->execute();
            $users = $stmt->fetchAll();
            
            $count = 0;
            foreach ($users as $user) {
                if ($this->emailService->sendWeMissYou(
                    $user['email'], 
                    $user['name'], 
                    $user['new_teachers'] ?? 0
                )) {
                    $count++;
                    $this->log("We miss you email sent to: {$user['email']}");
                }
                usleep(500000);
            }
            
            $this->log("We miss you emails sent: $count");
        } catch (PDOException $e) {
            $this->log("Inactive user email error: " . $e->getMessage());
        }
    }
    
    /**
     * Send post expiration warnings
     */
    private function sendPostExpirationEmails() {
        $this->log("Checking for expiring posts...");
        
        try {
            // Check if transfer_requests table exists
            $tableCheck = $this->pdo->query("SHOW TABLES LIKE 'transfer_requests'");
            if ($tableCheck->rowCount() === 0) {
                $this->log("transfer_requests table not found. Skipping post expiration emails.");
                return;
            }
            
            $stmt = $this->pdo->prepare("
                SELECT tr.id, tr.user_id, u.name, u.email, tr.created_at
                FROM transfer_requests tr
                JOIN users u ON tr.user_id = u.id
                WHERE tr.status = 'active'
                AND tr.created_at < DATE_SUB(CURDATE(), INTERVAL 27 DAY)
                AND tr.created_at > DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            ");
            $stmt->execute();
            $posts = $stmt->fetchAll();
            
            $count = 0;
            foreach ($posts as $post) {
                if ($this->emailService->sendPostExpiration(
                    $post['email'], 
                    $post['name'],
                    [
                        'title' => 'Your Transfer Request',
                        'expiry_date' => date('F j, Y', strtotime($post['created_at'] . ' + 30 days'))
                    ]
                )) {
                    $count++;
                    $this->log("Post expiration email sent to: {$post['email']}");
                }
                usleep(500000);
            }
            
            $this->log("Post expiration emails sent: $count");
        } catch (PDOException $e) {
            $this->log("Post expiration email error: " . $e->getMessage());
        }
    }
    
    /**
     * Send festive greetings on special occasions
     */
    private function sendFestiveEmails() {
        $today = date('m-d');
        $occasions = [
            '12-25' => 'christmas',
            '01-01' => 'new_year',
            '03-21' => 'independence', // Namibia Independence Day
            '08-26' => 'heroes',       // Heroes' Day
            '05-25' => 'africa'        // Africa Day
        ];
        
        // Easter is variable, calculate it
        $easterDate = date('m-d', easter_date(date('Y')));
        $occasions[$easterDate] = 'easter';
        
        if (!isset($occasions[$today])) {
            return;
        }
        
        $occasion = $occasions[$today];
        $this->log("Sending festive emails for: $occasion");
        
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, name, email 
                FROM users 
                WHERE status = 'active'
                AND (last_email_sent IS NULL OR last_email_sent < CURDATE())
            ");
            $stmt->execute();
            $users = $stmt->fetchAll();
            
            $count = 0;
            foreach ($users as $user) {
                if ($this->emailService->sendFestiveGreeting(
                    $user['email'], 
                    $user['name'], 
                    $occasion
                )) {
                    $count++;
                }
                usleep(200000); // 0.2 second delay for bulk sending
            }
            
            $this->log("Festive emails sent for $occasion: $count");
        } catch (PDOException $e) {
            $this->log("Festive email error: " . $e->getMessage());
        }
    }
    
    /**
     * Send weekly digest emails (runs on Mondays)
     */
    private function sendWeeklyDigests() {
        $this->log("Sending weekly digests...");
        
        try {
            $stmt = $this->pdo->prepare("
                SELECT u.id, u.name, u.email
                FROM users u
                WHERE u.status = 'active'
                AND u.last_login > DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                LIMIT 100
            ");
            $stmt->execute();
            $users = $stmt->fetchAll();
            
            // Get global stats
            $statsStmt = $this->pdo->query("
                SELECT 
                    (SELECT COUNT(*) FROM users WHERE created_at > DATE_SUB(CURDATE(), INTERVAL 7 DAY)) as new_teachers
            ");
            $stats = $statsStmt->fetch();
            
            $count = 0;
            foreach ($users as $user) {
                // Get user-specific stats
                $userStats = [
                    'new_matches' => rand(0, 5), // Replace with actual match count
                    'profile_views' => rand(0, 20), // Replace with actual views
                    'new_teachers' => $stats['new_teachers'] ?? 0
                ];
                
                if ($this->emailService->sendWeeklyDigest(
                    $user['email'], 
                    $user['name'],
                    $userStats
                )) {
                    $count++;
                }
                usleep(300000);
            }
            
            $this->log("Weekly digest emails sent: $count");
        } catch (PDOException $e) {
            $this->log("Weekly digest email error: " . $e->getMessage());
        }
    }
}

// Run the automation
try {
    $automation = new EmailAutomation();
    $automation->run();
} catch (Exception $e) {
    echo "[ERROR] " . $e->getMessage() . "\n";
    error_log("[EmailAutomation] Fatal error: " . $e->getMessage());
}
