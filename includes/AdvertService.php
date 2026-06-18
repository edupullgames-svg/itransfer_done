<?php
/**
 * Advertisement Service
 * Enhanced with better image URL handling, real-time display support, centralized pricing, and improved workflow
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/EmailService.php';
require_once __DIR__ . '/PricingService.php';

class AdvertService {
    private $pdo;
    private $pricingService;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->pricingService = new PricingService($pdo);
    }

    /**
     * Calculate price for a given duration (DEPRECATED - Use PricingService)
     * @deprecated Use $pricingService->calculateAmount() instead
     */
    public function calculatePrice($days, $advertType = 'paid') {
        return $this->pricingService->calculateAmount($advertType, $days);
    }

    /**
     * Get pricing table (DEPRECATED - Use PricingService)
     * @deprecated Use $pricingService->getAllActivePricing() instead
     */
    public function getPricingTable() {
        $paidPricing = $this->pricingService->getAllActivePricing('paid');
        $result = [];
        
        foreach ($paidPricing as $pricing) {
            $key = $pricing['duration_days'] . '_days';
            $result[$key] = $pricing['price'];
        }
        
        // Fallback to ensure old code doesn't break
        if (empty($result)) {
            return [
                '7_days' => 1200,
                '14_days' => 2000,
                '30_days' => 3500,
                '180_days' => 18000,
                '240_days' => 22000,
                '365_days' => 30000,
            ];
        }
        
        return $result;
    }

    public function createAdvert($data, $createdBy, $activateImmediately = false) {
        $this->pdo->beginTransaction();
        try {
            $sql = "INSERT INTO adverts (
                company_name, contact_email, title, image_url, target_url, placement, 
                start_date, end_date, duration_days, status, moderation_status, is_sponsored, 
                amount, created_by, impressions, clicks
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0)";
            
            $startDate = $data['start_date'];
            $duration = (int)$data['duration_days'];
            $endDate = date('Y-m-d', strtotime("$startDate + $duration days"));
            
            $isSponsored = isset($data['is_sponsored']) && $data['is_sponsored'];
            $advertType = $isSponsored ? 'sponsored' : 'paid';
            
            $amount = $this->pricingService->calculateAmount($advertType, $duration);
            
            // Sponsored adverts: auto-approved and active
            // Paid adverts: needs payment unless activated immediately by admin
            if ($isSponsored) {
                $status = 'active';
                $moderationStatus = 'approved';
            } else {
                $status = $activateImmediately ? 'active' : 'pending_payment';
                $moderationStatus = $activateImmediately ? 'approved' : 'pending';
            }
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                $data['company_name'],
                $data['contact_email'],
                $data['title'],
                $data['image_url'],
                $data['target_url'],
                $data['placement'],
                $startDate,
                $endDate,
                $duration,
                $status,
                $moderationStatus,
                $isSponsored ? 1 : 0,
                $amount,
                $createdBy
            ]);
            
            $advertId = $this->pdo->lastInsertId();
            
            $invoiceNumber = null;
            if (!$isSponsored && $amount > 0) {
                $invoiceNumber = 'INV-AD-' . date('Ymd') . '-' . str_pad($advertId, 4, '0', STR_PAD_LEFT);
                
                $invoiceStatus = $activateImmediately ? 'paid' : 'pending';
                $sqlInvoice = "INSERT INTO invoices (advert_id, invoice_number, amount, due_date, status, paid_at) VALUES (?, ?, ?, ?, ?, ?)";
                $stmtInvoice = $this->pdo->prepare($sqlInvoice);
                $stmtInvoice->execute([
                    $advertId,
                    $invoiceNumber,
                    $amount,
                    $startDate,
                    $invoiceStatus,
                    $activateImmediately ? date('Y-m-d H:i:s') : null
                ]);
                
                $this->logStatusChange($advertId, null, $status, $createdBy, "Advert created");
            }
            
            $this->pdo->commit();

            // Send invoice email only if not activated immediately
            if (!$activateImmediately && !$isSponsored && $amount > 0) {
                try {
                    $emailService = new EmailService();
                    $emailService->sendAdvertInvoice(
                        $data['contact_email'], 
                        $data['company_name'], 
                        [
                            'invoice_number' => $invoiceNumber,
                            'amount' => $amount,
                            'due_date' => $startDate,
                            'placement' => $data['placement'],
                            'duration_days' => $duration,
                            'start_date' => $startDate,
                            'end_date' => $endDate
                        ]
                    );
                } catch (Exception $e) {
                    error_log("Failed to send auto-invoice: " . $e->getMessage());
                }
            }

            return ['success' => true, 'advert_id' => $advertId, 'invoice_number' => $invoiceNumber, 'amount' => $amount];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function sendQuotation($email, $name, $duration, $placement, $contextData = []) {
        $advertType = isset($contextData['is_sponsored']) && $contextData['is_sponsored'] ? 'sponsored' : 'paid';
        $amount = $this->pricingService->calculateAmount($advertType, $duration);
        
        $pricing = $this->pricingService->getPricing($advertType, $duration);
        $packageName = $pricing ? $pricing['label'] : "$duration Days Custom Package";
        $quoteRef = 'QT-' . strtoupper(substr(md5(time()), 0, 6));

        $emailService = new EmailService();
        
        $emailData = array_merge([
            'package_name' => $packageName,
            'duration' => $duration,
            'amount' => $amount,
            'placement' => ucfirst(str_replace('_', ' ', $placement)),
            'quote_ref' => $quoteRef
        ], $contextData);

        return $emailService->sendAdvertQuotation($email, $name, $emailData);
    }

    /**
     * Get active advertisements based on placement
     */
    public function getActiveAdverts($placement = null, $limit = 5) {
        try {
            if ($placement) {
                $stmt = $this->pdo->prepare("
                    SELECT * FROM adverts 
                    WHERE placement = ? 
                    AND status = 'active' 
                    AND start_date <= CURDATE() 
                    AND end_date >= CURDATE()
                    ORDER BY RAND()
                    LIMIT ?
                ");
                $stmt->bindValue(1, $placement);
                $stmt->bindValue(2, (int)$limit, PDO::PARAM_INT);
            } else {
                $stmt = $this->pdo->prepare("
                    SELECT * FROM adverts 
                    WHERE status = 'active' 
                    AND start_date <= CURDATE() 
                    AND end_date >= CURDATE()
                    ORDER BY RAND()
                    LIMIT ?
                ");
                $stmt->bindValue(1, (int)$limit, PDO::PARAM_INT);
            }
            $stmt->execute();
            
            $ads = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($ads as &$ad) {
                $ad['image_url'] = $this->formatImageUrl($ad['image_url']);
                $this->trackImpression($ad['id']);
            }
            
            return $ads;
        } catch (PDOException $e) {
            error_log("getActiveAdverts error: " . $e->getMessage());
            return [];
        }
    }
    
    public function getAllActiveAdverts($limit = 20) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM adverts 
                WHERE status = 'active' 
                AND start_date <= CURDATE() 
                AND end_date >= CURDATE()
                ORDER BY RAND()
                LIMIT ?
            ");
            $stmt->bindValue(1, (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            
            $ads = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($ads as &$ad) {
                $ad['image_url'] = $this->formatImageUrl($ad['image_url']);
                $this->trackImpression($ad['id']);
            }
            
            return $ads;
        } catch (PDOException $e) {
            error_log("getAllActiveAdverts error: " . $e->getMessage());
            return [];
        }
    }

    private function formatImageUrl($imageUrl) {
        if (empty($imageUrl)) {
            return null;
        }
        
        // Already absolute URL
        if (strpos($imageUrl, 'http://') === 0 || strpos($imageUrl, 'https://') === 0) {
            return $imageUrl;
        }
        
        $wrongPaths = [
            '/api/sales/assets/' => '/uploads/adverts/',
            '/api/sales/' => '/uploads/adverts/',
            'api/sales/assets/' => '/uploads/adverts/',
            '/assets/images/ads/' => '/uploads/adverts/',
        ];
        
        foreach ($wrongPaths as $wrong => $correct) {
            if (strpos($imageUrl, $wrong) !== false) {
                $imageUrl = str_replace($wrong, $correct, $imageUrl);
            }
        }
        
        // Remove BASE_PATH if it's already in the URL (prevents double BASE_PATH)
        $basePath = defined('BASE_PATH') ? BASE_PATH : '';
        if (!empty($basePath) && strpos($imageUrl, $basePath) === 0) {
            return $imageUrl;
        }
        
        // Ensure leading slash for relative URLs
        if (strpos($imageUrl, '/') !== 0) {
            $imageUrl = '/' . $imageUrl;
        }
        
        return $basePath . $imageUrl;
    }

    public function trackImpression($advertId) {
        try {
            $stmt = $this->pdo->prepare("UPDATE adverts SET impressions = COALESCE(impressions, 0) + 1 WHERE id = ?");
            $stmt->execute([$advertId]);
        } catch (Exception $e) {
            error_log("trackImpression error: " . $e->getMessage());
        }
    }

    public function trackClick($advertId) {
        try {
            $stmt = $this->pdo->prepare("UPDATE adverts SET clicks = COALESCE(clicks, 0) + 1 WHERE id = ?");
            $stmt->execute([$advertId]);
        } catch (Exception $e) {
            error_log("trackClick error: " . $e->getMessage());
        }
    }

    public function getStats() {
        $result = [
            'active_adverts' => 0,
            'pending_invoices' => 0,
            'total_revenue' => 0,
            'monthly_revenue' => 0,
            'total_impressions' => 0
        ];
        
        try {
            $stmt = $this->pdo->query("SELECT COUNT(*) as cnt FROM adverts WHERE status = 'active'");
            if ($stmt) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $result['active_adverts'] = (int)($row['cnt'] ?? 0);
            }
        } catch (PDOException $e) {
            error_log("getStats active_adverts error: " . $e->getMessage());
        }
        
        try {
            $stmt = $this->pdo->query("SELECT COUNT(*) as cnt FROM invoices WHERE status = 'pending'");
            if ($stmt) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $result['pending_invoices'] = (int)($row['cnt'] ?? 0);
            }
        } catch (PDOException $e) {
            error_log("getStats pending_invoices error: " . $e->getMessage());
        }
        
        try {
            $stmt = $this->pdo->query("SELECT COALESCE(SUM(amount), 0) as total FROM invoices WHERE status = 'paid'");
            if ($stmt) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $result['total_revenue'] = (float)($row['total'] ?? 0);
            }
        } catch (PDOException $e) {
            error_log("getStats total_revenue error: " . $e->getMessage());
        }
        
        try {
            $stmt = $this->pdo->query("SELECT COALESCE(SUM(amount), 0) as monthly FROM invoices WHERE status = 'paid' AND MONTH(paid_at) = MONTH(CURRENT_DATE()) AND YEAR(paid_at) = YEAR(CURRENT_DATE())");
            if ($stmt) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $result['monthly_revenue'] = (float)($row['monthly'] ?? 0);
            }
        } catch (PDOException $e) {
            error_log("getStats monthly_revenue error: " . $e->getMessage());
        }
        
        try {
            $stmt = $this->pdo->query("SELECT COALESCE(SUM(impressions), 0) as impr FROM adverts");
            if ($stmt) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $result['total_impressions'] = (int)($row['impr'] ?? 0);
            }
        } catch (PDOException $e) {
            error_log("getStats total_impressions error: " . $e->getMessage());
        }
        
        return $result;
    }

    public function getUserCampaigns($userId) {
        $stmt = $this->pdo->prepare("
            SELECT a.*, i.status as invoice_status 
            FROM adverts a 
            LEFT JOIN invoices i ON a.id = i.advert_id 
            WHERE a.created_by = ? 
            ORDER BY a.created_at DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCampaign($advertId, $userId) {
        $stmt = $this->pdo->prepare("
            SELECT a.*, i.status as invoice_status, i.amount, i.invoice_number 
            FROM adverts a 
            LEFT JOIN invoices i ON a.id = i.advert_id 
            WHERE a.id = ? AND a.created_by = ?
        ");
        $stmt->execute([$advertId, $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function renewCampaign($advertId, $userId, $durationDays, $isAdmin = false) {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM adverts WHERE id = ?" . ($isAdmin ? "" : " AND created_by = ?"));
            $params = $isAdmin ? [$advertId] : [$advertId, $userId];
            $stmt->execute($params);
            $advert = $stmt->fetch();
            
            if (!$advert) {
                throw new Exception("Campaign not found or access denied.");
            }

            $currentEndDate = strtotime($advert['end_date']);
            $today = time();
            
            $newStartDate = ($currentEndDate > $today) ? date('Y-m-d', $currentEndDate) : date('Y-m-d');
            $newEndDate = date('Y-m-d', strtotime("$newStartDate + $durationDays days"));

            $advertType = $advert['is_sponsored'] ? 'sponsored' : 'paid';
            $amount = $this->pricingService->calculateAmount($advertType, $durationDays);
            
            // Only create invoice for paid adverts
            $invoiceNumber = null;
            if ($amount > 0) {
                $invoiceNumber = 'INV-REN-' . date('Ymd') . '-' . str_pad($advertId, 4, '0', STR_PAD_LEFT) . '-' . rand(100,999);
                
                $sqlInvoice = "INSERT INTO invoices (advert_id, invoice_number, amount, due_date, status) VALUES (?, ?, ?, ?, 'pending')";
                $stmtInvoice = $this->pdo->prepare($sqlInvoice);
                $stmtInvoice->execute([
                    $advertId,
                    $invoiceNumber,
                    $amount,
                    date('Y-m-d')
                ]);
            }
            
            $newStatus = $amount > 0 ? 'pending_payment' : 'active';
            $stmtUpdate = $this->pdo->prepare("
                UPDATE adverts 
                SET status = ?, 
                    start_date = ?, 
                    end_date = ?, 
                    duration_days = duration_days + ?,
                    amount = amount + ?
                WHERE id = ?
            ");
            $stmtUpdate->execute([$newStatus, $newStartDate, $newEndDate, $durationDays, $amount, $advertId]);

            $this->logStatusChange($advertId, $advert['status'], $newStatus, $userId, "Renewed for $durationDays days");

            $this->pdo->commit();
            return [
                'success' => true, 
                'invoice_number' => $invoiceNumber, 
                'amount' => $amount, 
                'new_end_date' => $newEndDate,
                'new_start_date' => $newStartDate
            ];

        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function updateCampaignImage($advertId, $userId, $imageUrl) {
        $stmt = $this->pdo->prepare("UPDATE adverts SET image_url = ? WHERE id = ? AND created_by = ?");
        return $stmt->execute([$imageUrl, $advertId, $userId]);
    }
    
    public function checkExpiringAdverts() {
        $stmt = $this->pdo->query("
            SELECT * FROM adverts 
            WHERE status = 'active' 
            AND (end_date = DATE_ADD(CURDATE(), INTERVAL 3 DAY) OR end_date = CURDATE())
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function activateAdvert($advertId) {
        try {
            $stmt = $this->pdo->prepare("UPDATE adverts SET status = 'active' WHERE id = ?");
            $stmt->execute([$advertId]);
            
            $stmt = $this->pdo->prepare("UPDATE invoices SET status = 'paid', paid_at = NOW() WHERE advert_id = ? AND status = 'pending'");
            $stmt->execute([$advertId]);
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    public function deactivateAdvert($advertId) {
        try {
            $stmt = $this->pdo->prepare("UPDATE adverts SET status = 'expired' WHERE id = ?");
            $stmt->execute([$advertId]);
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Log status change to history table
     */
    private function logStatusChange($advertId, $oldStatus, $newStatus, $changedBy, $notes = null) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO advert_status_history (advert_id, old_status, new_status, changed_by, notes, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$advertId, $oldStatus, $newStatus, $changedBy, $notes]);
        } catch (Exception $e) {
            error_log("Failed to log status change: " . $e->getMessage());
        }
    }
    
    /**
     * Get PricingService instance
     */
    public function getPricingService() {
        return $this->pricingService;
    }
}
?>
