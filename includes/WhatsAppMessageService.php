<?php
/**
 * WhatsApp Message Service
 * Manages WhatsApp message templates and message sending
 * Tracks message history for compliance and analytics
 */

require_once __DIR__ . '/AdminActivityLogger.php';

class WhatsAppMessageService {
    private $pdo;
    private $activityLogger;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->activityLogger = new AdminActivityLogger($pdo);
    }
    
    /**
     * Get all active WhatsApp templates
     */
    public function getTemplates($category = null) {
        try {
            if ($category) {
                $stmt = $this->pdo->prepare("
                    SELECT * FROM whatsapp_templates 
                    WHERE is_active = 1 AND category = ?
                    ORDER BY category, title
                ");
                $stmt->execute([$category]);
            } else {
                $stmt = $this->pdo->query("
                    SELECT * FROM whatsapp_templates 
                    WHERE is_active = 1
                    ORDER BY category, title
                ");
            }
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            error_log("WhatsAppMessageService::getTemplates Error: " . $e->getMessage());
            throw new Exception("Failed to fetch templates");
        }
    }
    
    /**
     * Get a specific template
     */
    public function getTemplate($templateId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM whatsapp_templates WHERE id = ?
            ");
            $stmt->execute([$templateId]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            error_log("WhatsAppMessageService::getTemplate Error: " . $e->getMessage());
            throw new Exception("Failed to fetch template");
        }
    }
    
    /**
     * Personalize message with user data
     */
    public function personalizeMessage($template, $userData, $extraData = []) {
        $message = $template['message_template'];
        
        // Get time-based greeting
        $hour = (int)date('H');
        if ($hour < 12) {
            $greeting = 'Good morning';
        } elseif ($hour < 17) {
            $greeting = 'Good afternoon';
        } else {
            $greeting = 'Good evening';
        }
        
        // Build replacement map
        $replacements = [
            '{{name}}' => $userData['name'] ?? 'User',
            '{{greeting}}' => $greeting,
            '{{email}}' => $userData['email'] ?? '',
            '{{phone}}' => $userData['phone'] ?? '',
            '{{current_plan}}' => ucfirst($userData['plan'] ?? 'Free'),
            '{{new_plan}}' => $extraData['new_plan'] ?? '',
            '{{upgrade_url}}' => BASE_URL . '/pricing',
            '{{profile_url}}' => BASE_URL . '/dashboard/profile',
            '{{documents_url}}' => BASE_URL . '/dashboard/documents',
            '{{match_url}}' => $extraData['match_url'] ?? BASE_URL . '/dashboard',
            '{{match_details}}' => $extraData['match_details'] ?? '',
            '{{missing_documents}}' => $extraData['missing_documents'] ?? '',
            '{{plan_benefits}}' => $extraData['plan_benefits'] ?? '',
            '{{message}}' => $extraData['custom_message'] ?? ''
        ];
        
        // Replace all placeholders
        foreach ($replacements as $placeholder => $value) {
            $message = str_replace($placeholder, $value, $message);
        }
        
        return $message;
    }
    
    /**
     * Prepare message for sending (returns WhatsApp URL and message)
     */
    public function prepareMessage($userId, $templateId, $adminId, $extraData = []) {
        try {
            // Get user data
            $stmt = $this->pdo->prepare("
                SELECT u.*, s.plan 
                FROM users u
                LEFT JOIN subscriptions s ON u.id = s.user_id
                WHERE u.id = ?
            ");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                throw new Exception("User not found");
            }
            
            if (empty($user['phone'])) {
                throw new Exception("User has no phone number");
            }
            
            // Get template
            $template = $this->getTemplate($templateId);
            if (!$template) {
                throw new Exception("Template not found");
            }
            
            // Personalize message
            $message = $this->personalizeMessage($template, $user, $extraData);
            
            // Clean phone number (remove spaces, dashes, etc.)
            $phone = preg_replace('/[^0-9+]/', '', $user['phone']);
            
            // Build WhatsApp URL
            $whatsappUrl = "https://wa.me/" . $phone . "?text=" . urlencode($message);
            
            return [
                'success' => true,
                'url' => $whatsappUrl,
                'message' => $message,
                'phone' => $phone,
                'user_name' => $user['name'],
                'template_name' => $template['name']
            ];
            
        } catch (Exception $e) {
            error_log("WhatsAppMessageService::prepareMessage Error: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Log message as sent (called after admin confirms)
     */
    public function logMessage($userId, $templateId, $message, $phone, $adminId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT name FROM whatsapp_templates WHERE id = ?
            ");
            $stmt->execute([$templateId]);
            $templateName = $stmt->fetchColumn();
            
            $stmt = $this->pdo->prepare("
                INSERT INTO whatsapp_messages 
                (user_id, admin_id, template_id, template_name, message_text, phone_number, status)
                VALUES (?, ?, ?, ?, ?, ?, 'sent')
            ");
            $stmt->execute([
                $userId,
                $adminId,
                $templateId,
                $templateName,
                $message,
                $phone
            ]);
            
            // Update template usage count
            $stmt = $this->pdo->prepare("
                UPDATE whatsapp_templates 
                SET usage_count = usage_count + 1 
                WHERE id = ?
            ");
            $stmt->execute([$templateId]);
            
            // Log admin activity
            $this->activityLogger->log(
                $adminId,
                $userId,
                'whatsapp_sent',
                'whatsapp_message',
                $this->pdo->lastInsertId(),
                "Sent WhatsApp message using template: $templateName"
            );
            
            return ['success' => true, 'message' => 'Message logged successfully'];
            
        } catch (Exception $e) {
            error_log("WhatsAppMessageService::logMessage Error: " . $e->getMessage());
            throw new Exception("Failed to log message");
        }
    }
    
    /**
     * Get message history for a user
     */
    public function getMessageHistory($userId, $limit = 10) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    wm.*,
                    u.name as admin_name
                FROM whatsapp_messages wm
                JOIN users u ON wm.admin_id = u.id
                WHERE wm.user_id = ?
                ORDER BY wm.sent_at DESC
                LIMIT ?
            ");
            $stmt->execute([$userId, $limit]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            error_log("WhatsAppMessageService::getMessageHistory Error: " . $e->getMessage());
            throw new Exception("Failed to fetch message history");
        }
    }
}
