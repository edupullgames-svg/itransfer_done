<?php
/**
 * User Management Service
 * Comprehensive user profile management for admin interface
 * Handles user CRUD, status changes, and admin interventions
 */

class UserManagementService {
    private $pdo;
    private $activityLogger;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        if (class_exists('AdminActivityLogger')) {
            $this->activityLogger = new AdminActivityLogger($pdo);
        } else {
            $this->activityLogger = null;
        }
    }
    
    /**
     * Get complete user details for admin view
     * Returns user with all related data in one query
     */
    public function getUserDetails($userId) {
        try {
            $subscriptionColumns = $this->getTableColumns('subscriptions');
            $hasChangedBy = in_array('changed_by', $subscriptionColumns);
            $hasChangeReason = in_array('change_reason', $subscriptionColumns);
            
            // Build dynamic column list for subscription
            $subscriptionFields = "s.id as subscription_id, s.plan, s.status as subscription_status, s.start_date, s.end_date";
            if ($hasChangedBy) {
                $subscriptionFields .= ", s.changed_by";
            }
            if ($hasChangeReason) {
                $subscriptionFields .= ", s.change_reason";
            }
            
            $stmt = $this->pdo->prepare("
                SELECT 
                    u.*,
                    p.current_school_id,
                    p.subjects_taught,
                    p.grades_taught,
                    p.teaching_phases,
                    p.teaching_phase,
                    p.primary_teaching_phase,
                    p.bio,
                    p.current_region_id,
                    p.current_circuit_id,
                    {$subscriptionFields},
                    sch.name as current_school_name,
                    sch.type as school_type,
                    c.name as current_circuit_name,
                    r.name as current_region_name
                FROM users u
                LEFT JOIN profiles p ON u.id = p.user_id
                LEFT JOIN (
                    SELECT user_id, id, plan, status, start_date, end_date" . 
                    ($hasChangedBy ? ", changed_by" : "") . 
                    ($hasChangeReason ? ", change_reason" : "") . ",
                           ROW_NUMBER() OVER (PARTITION BY user_id ORDER BY created_at DESC) as rn
                    FROM subscriptions
                ) s ON u.id = s.user_id AND s.rn = 1
                LEFT JOIN schools sch ON p.current_school_id = sch.id
                LEFT JOIN circuits c ON p.current_circuit_id = c.id
                LEFT JOIN regions r ON p.current_region_id = r.id
                WHERE u.id = ?
                LIMIT 1
            ");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                error_log("[UserManagementService] User not found: $userId");
                return null;
            }
            
            // Build profile object
            $user['profile'] = [
                'current_school_id' => $user['current_school_id'],
                'current_school_name' => $user['current_school_name'],
                'current_circuit_name' => $user['current_circuit_name'],
                'current_region_name' => $user['current_region_name'],
                'subjects_taught' => $user['subjects_taught'],
                'grades_taught' => $user['grades_taught'],
                'bio' => $user['bio']
            ];
            
            // Build subscription object
            $user['subscription'] = [
                'id' => $user['subscription_id'] ?? null,
                'plan' => $user['plan'] ?? 'free',
                'status' => $user['subscription_status'] ?? 'inactive',
                'start_date' => $user['start_date'] ?? null,
                'end_date' => $user['end_date'] ?? null
            ];
            
            if ($hasChangedBy && isset($user['changed_by'])) {
                $user['subscription']['changed_by'] = $user['changed_by'];
            }
            if ($hasChangeReason && isset($user['change_reason'])) {
                $user['subscription']['change_reason'] = $user['change_reason'];
            }
            
            try {
                $user['metrics'] = $this->getUserMetrics($userId);
            } catch (Exception $e) {
                error_log("[UserManagementService] Error loading metrics: " . $e->getMessage());
                $user['metrics'] = ['total_transfers' => 0, 'active_transfers' => 0, 'total_documents' => 0, 'total_payments' => 0];
            }
            
            try {
                $user['phases'] = $this->getUserPhases($userId);
            } catch (Exception $e) {
                error_log("[UserManagementService] Error loading phases: " . $e->getMessage());
                $user['phases'] = [];
            }
            
            try {
                $user['transfers'] = $this->getUserTransfers($userId);
            } catch (Exception $e) {
                error_log("[UserManagementService] Error loading transfers: " . $e->getMessage());
                $user['transfers'] = [];
            }
            
            try {
                $user['documents'] = $this->getUserDocuments($userId);
            } catch (Exception $e) {
                error_log("[UserManagementService] Error loading documents: " . $e->getMessage());
                $user['documents'] = [];
            }
            
            try {
                $user['activity'] = $this->getUserActivity($userId, 20);
            } catch (Exception $e) {
                error_log("[UserManagementService] Error loading activity: " . $e->getMessage());
                $user['activity'] = [];
            }
            
            try {
                $user['payments'] = $this->getUserPayments($userId);
            } catch (Exception $e) {
                error_log("[UserManagementService] Error loading payments: " . $e->getMessage());
                $user['payments'] = [];
            }
            
            try {
                $user['todos'] = $this->getUserTodos($userId);
            } catch (Exception $e) {
                error_log("[UserManagementService] Error loading todos: " . $e->getMessage());
                $user['todos'] = [];
            }
            
            try {
                $user['reminders'] = $this->getUserReminders($userId);
            } catch (Exception $e) {
                error_log("[UserManagementService] Error loading reminders: " . $e->getMessage());
                $user['reminders'] = [];
            }
            
            error_log("[UserManagementService] User $userId loaded: " . count($user['phases']) . " phases, " . count($user['transfers']) . " transfers, " . count($user['payments']) . " payments");
            
            // Clean up redundant fields
            $fieldsToUnset = [
                'current_school_id', 'subjects_taught', 'grades_taught', 'bio', 'teaching_phases', 'teaching_phase', 'primary_teaching_phase',
                'subscription_id', 'subscription_status', 'start_date', 'end_date',
                'current_school_name', 'school_type', 'current_circuit_name',
                'current_region_name', 'current_region_id', 'current_circuit_id', 'plan'
            ];
            
            if ($hasChangedBy) $fieldsToUnset[] = 'changed_by';
            if ($hasChangeReason) $fieldsToUnset[] = 'change_reason';
            
            foreach ($fieldsToUnset as $field) {
                unset($user[$field]);
            }
            
            return $user;
            
        } catch (Exception $e) {
            error_log("[UserManagementService] getUserDetails Error: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            throw new Exception("Failed to fetch user details: " . $e->getMessage());
        }
    }
    
    /**
     * Helper method to get column names from a table
     */
    private function getTableColumns($tableName) {
        try {
            $stmt = $this->pdo->prepare("SHOW COLUMNS FROM {$tableName}");
            $stmt->execute();
            $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
            return $columns;
        } catch (Exception $e) {
            error_log("Error getting columns for table {$tableName}: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get user teaching phases
     */
    private function getUserPhases($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT
                    teaching_phase,
                    primary_teaching_phase,
                    teaching_phases,
                    subjects_taught,
                    grades_taught
                FROM profiles
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $profile = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$profile) {
                error_log("[UserManagementService] No profile found for user $userId");
                return [];
            }
            
            $phases = [];
            
            if (!empty($profile['teaching_phases'])) {
                $teachingPhases = json_decode($profile['teaching_phases'], true);
                if (is_array($teachingPhases)) {
                    $index = 1;
                    foreach ($teachingPhases as $phaseName => $phaseData) {
                        // Parse subjects array to ensure consistent structure
                        $subjectsArray = [];
                        if (isset($phaseData['subjects']) && is_array($phaseData['subjects'])) {
                            foreach ($phaseData['subjects'] as $subject) {
                                if (is_string($subject)) {
                                    // Subject is just a string name
                                    $subjectsArray[] = [
                                        'id' => uniqid(),
                                        'name' => $subject,
                                        'subject_name' => $subject
                                    ];
                                } elseif (is_array($subject)) {
                                    // Subject is an object
                                    $subjectsArray[] = [
                                        'id' => $subject['id'] ?? $subject['subject_id'] ?? uniqid(),
                                        'name' => $subject['name'] ?? $subject['subject_name'] ?? 'Unknown',
                                        'subject_name' => $subject['name'] ?? $subject['subject_name'] ?? 'Unknown'
                                    ];
                                }
                            }
                        }
                        
                        // Parse grades array
                        $gradesArray = [];
                        if (isset($phaseData['grades']) && is_array($phaseData['grades'])) {
                            $gradesArray = $phaseData['grades'];
                        }
                        
                        $phases[] = [
                            'id' => $index++,
                            'phase_name' => ucfirst(str_replace('-', ' ', $phaseName)),
                            'phase_key' => $phaseName,
                            'is_primary' => ($phaseName === $profile['primary_teaching_phase']) ? 1 : 0,
                            'subjects' => $subjectsArray,
                            'grades' => $gradesArray
                        ];
                    }
                }
            }
            
            // Fallback: If no JSON phases, use legacy fields
            if (empty($phases) && !empty($profile['teaching_phase'])) {
                $subjectsList = [];
                if (!empty($profile['subjects_taught'])) {
                    $subjectsJson = json_decode($profile['subjects_taught'], true);
                    if (is_array($subjectsJson)) {
                        foreach ($subjectsJson as $subject) {
                            if (is_string($subject)) {
                                $subjectsList[] = [
                                    'id' => uniqid(),
                                    'name' => $subject,
                                    'subject_name' => $subject
                                ];
                            } elseif (is_array($subject) && isset($subject['name'])) {
                                $subjectsList[] = [
                                    'id' => $subject['id'] ?? uniqid(),
                                    'name' => $subject['name'],
                                    'subject_name' => $subject['name']
                                ];
                            }
                        }
                    }
                }
                
                $gradesList = [];
                if (!empty($profile['grades_taught'])) {
                    $gradesJson = json_decode($profile['grades_taught'], true);
                    if (is_array($gradesJson)) {
                        $gradesList = $gradesJson;
                    }
                }
                
                $phases[] = [
                    'id' => 1,
                    'phase_name' => $profile['teaching_phase'],
                    'phase_key' => strtolower(str_replace(' ', '-', $profile['teaching_phase'])),
                    'is_primary' => 1,
                    'subjects' => $subjectsList,
                    'grades' => $gradesList
                ];
            }
            
            error_log("[UserManagementService] Loaded " . count($phases) . " phases for user $userId");
            foreach ($phases as $phase) {
                error_log("[UserManagementService] Phase: {$phase['phase_name']}, Subjects: " . count($phase['subjects']) . ", Grades: " . count($phase['grades']));
            }
            
            return $phases;
            
        } catch (Exception $e) {
            error_log("[UserManagementService] getUserPhases Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get user transfer requests
     */
    private function getUserTransfers($userId) {
        try {
            error_log("[UserManagementService] Fetching transfers for user $userId");
            
            $stmt = $this->pdo->prepare("
                SELECT 
                    tr.*,
                    r1.name as current_region_name,
                    r2.name as desired_region_name,
                    c1.name as current_circuit_name,
                    c2.name as desired_circuit_name,
                    s1.name as current_school_name,
                    s1.type as current_school_type,
                    s2.name as desired_school_name,
                    s2.type as desired_school_type,
                    (SELECT COUNT(*) FROM transfer_request_destinations WHERE request_id = tr.id) + 
                    (SELECT COUNT(*) FROM transfer_destinations WHERE transfer_request_id = tr.id) as destination_count,
                    (SELECT COUNT(*) FROM escrow_offers WHERE transfer_request_id = tr.id) as escrow_count
                FROM transfer_requests tr
                LEFT JOIN regions r1 ON (tr.current_region_id = r1.id OR tr.current_region = r1.name)
                LEFT JOIN regions r2 ON (tr.desired_region_id = r2.id OR tr.desired_region = r2.name)
                LEFT JOIN circuits c1 ON (tr.current_circuit_id = c1.id OR tr.current_circuit = c1.name)
                LEFT JOIN circuits c2 ON (tr.desired_circuit_id = c2.id OR tr.desired_circuit = c2.name)
                LEFT JOIN schools s1 ON (tr.current_school_id = s1.id OR tr.current_school = s1.name)
                LEFT JOIN schools s2 ON (tr.desired_school_id = s2.id OR tr.desired_school = s2.name)
                WHERE tr.user_id = ?
                ORDER BY tr.created_at DESC
                LIMIT 50
            ");
            $stmt->execute([$userId]);
            $transfers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            error_log("[UserManagementService] Found " . count($transfers) . " transfer(s) for user $userId");
            
            foreach ($transfers as &$transfer) {
                // Ensure region/circuit/school names are set from either joined tables or direct columns
                $transfer['current_region_name'] = $transfer['current_region_name'] ?? $transfer['current_region'] ?? 'Not specified';
                $transfer['desired_region_name'] = $transfer['desired_region_name'] ?? $transfer['desired_region'] ?? 'Not specified';
                $transfer['current_circuit_name'] = $transfer['current_circuit_name'] ?? $transfer['current_circuit'] ?? 'Not specified';
                $transfer['desired_circuit_name'] = $transfer['desired_circuit_name'] ?? $transfer['desired_circuit'] ?? 'Any Circuit';
                $transfer['current_school_name'] = $transfer['current_school_name'] ?? $transfer['current_school'] ?? 'Not specified';
                $transfer['desired_school_name'] = $transfer['desired_school_name'] ?? $transfer['desired_school'] ?? 'Any school';
                
                // Try transfer_request_destinations first (new schema)
                $stmt = $this->pdo->prepare("
                    SELECT 
                        td.*,
                        r.name as region_name,
                        c.name as circuit_name,
                        s.name as school_name,
                        s.type as school_type
                    FROM transfer_request_destinations td
                    LEFT JOIN regions r ON td.region_id = r.id
                    LEFT JOIN circuits c ON td.circuit_id = c.id
                    LEFT JOIN schools s ON td.school_id = s.id
                    WHERE td.request_id = ?
                    ORDER BY td.id ASC
                ");
                $stmt->execute([$transfer['id']]);
                $destinations = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // If no results, try transfer_destinations (old schema)
                if (empty($destinations)) {
                    $stmt = $this->pdo->prepare("
                        SELECT 
                            td.*,
                            r.name as region_name,
                            c.name as circuit_name,
                            s.name as school_name,
                            s.type as school_type
                        FROM transfer_destinations td
                        LEFT JOIN regions r ON td.region_id = r.id
                        LEFT JOIN circuits c ON td.circuit_id = c.id
                        LEFT JOIN schools s ON td.school_id = s.id
                        WHERE td.transfer_request_id = ?
                        ORDER BY td.id ASC
                    ");
                    $stmt->execute([$transfer['id']]);
                    $destinations = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
                
                $transfer['destinations'] = $destinations;
                
                if (!empty($transfer['subjects'])) {
                    $subjectsData = json_decode($transfer['subjects'], true);
                    if (is_array($subjectsData)) {
                        $transfer['subjects'] = implode(', ', array_map(function($subject) {
                            return is_array($subject) ? ($subject['name'] ?? $subject) : $subject;
                        }, $subjectsData));
                    }
                }
                
                if (!empty($transfer['grades'])) {
                    $gradesData = json_decode($transfer['grades'], true);
                    if (is_array($gradesData)) {
                        $transfer['grades'] = implode(', ', $gradesData);
                    }
                }
            }
            
            error_log("[UserManagementService] Returning " . count($transfers) . " transfers with full details");
            if (count($transfers) > 0) {
                error_log("[UserManagementService] First transfer keys: " . json_encode(array_keys($transfers[0])));
            }
            
            return $transfers;
            
        } catch (Exception $e) {
            error_log("[UserManagementService] getUserTransfers Error: " . $e->getMessage());
            error_log("[UserManagementService] Stack trace: " . $e->getTraceAsString());
            return [];
        }
    }
    
    /**
     * Get user documents
     */
    private function getUserDocuments($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    f.*,
                    CASE 
                        WHEN f.verification_status = 'verified' THEN 'verified'
                        WHEN f.verification_status = 'rejected' THEN 'rejected'
                        ELSE 'pending'
                    END as status
                FROM files f
                WHERE f.user_id = ?
                ORDER BY f.created_at DESC
                LIMIT 50
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("[UserManagementService] getUserDocuments Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get user activity log
     */
    private function getUserActivity($userId, $limit = 20) {
        try {
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'admin_activity_log'");
            if ($stmt->rowCount() === 0) {
                return [];
            }
            
            $stmt = $this->pdo->prepare("
                SELECT 
                    aal.*,
                    u.name as admin_name
                FROM admin_activity_log aal
                LEFT JOIN users u ON aal.admin_id = u.id
                WHERE aal.target_user_id = ?
                ORDER BY aal.created_at DESC
                LIMIT ?
            ");
            $stmt->execute([$userId, $limit]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("[UserManagementService] getUserActivity Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get user metrics for dashboard cards
     */
    public function getUserMetrics($userId) {
        $metrics = [
            'total_transfers' => 0,
            'active_transfers' => 0,
            'total_escrows' => 0,
            'pending_escrows' => 0,
            'total_documents' => 0,
            'verified_documents' => 0,
            'login_count' => 0,
            'last_activity' => null
        ];
        
        try {
            // Transfer requests
            $stmt = $this->pdo->prepare("
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active
                FROM transfer_requests 
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $transfers = $stmt->fetch(PDO::FETCH_ASSOC);
            $metrics['total_transfers'] = (int)$transfers['total'];
            $metrics['active_transfers'] = (int)$transfers['active'];
            
            // Escrow offers (if table exists)
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'escrow_offers'");
            if ($stmt->rowCount() > 0) {
                $stmt = $this->pdo->prepare("
                    SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
                    FROM escrow_offers 
                    WHERE sender_id = ? OR receiver_id = ?
                ");
                $stmt->execute([$userId, $userId]);
                $escrows = $stmt->fetch(PDO::FETCH_ASSOC);
                $metrics['total_escrows'] = (int)$escrows['total'];
                $metrics['pending_escrows'] = (int)$escrows['pending'];
            }
            
            // Documents
            $stmt = $this->pdo->prepare("
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN verification_status = 'verified' THEN 1 ELSE 0 END) as verified
                FROM files 
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $docs = $stmt->fetch(PDO::FETCH_ASSOC);
            $metrics['total_documents'] = (int)$docs['total'];
            $metrics['verified_documents'] = (int)($docs['verified'] ?? 0);
            
            return $metrics;
            
        } catch (Exception $e) {
            error_log("[UserManagementService] UserManagementService::getUserMetrics Error: " . $e->getMessage());
            return $metrics;
        }
    }
    
    /**
     * Update user profile information
     */
    public function updateUserProfile($userId, $data, $adminId) {
        $this->pdo->beginTransaction();
        
        try {
            $allowedFields = ['name', 'email', 'phone', 'role', 'status'];
            $updates = [];
            $params = [];
            
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $updates[] = "$field = ?";
                    $params[] = $data[$field];
                }
            }
            
            if (empty($updates)) {
                throw new Exception("No valid fields to update");
            }
            
            $updates[] = "last_admin_action = NOW()";
            $params[] = $userId;
            
            $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            // Log the action
            if ($this->activityLogger) {
                $this->activityLogger->log(
                    $adminId,
                    $userId,
                    'profile_edit',
                    'user',
                    $userId,
                    "Admin updated user profile",
                    json_encode($data)
                );
            }
            
            $this->pdo->commit();
            
            return ['success' => true, 'message' => 'Profile updated successfully'];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("[UserManagementService] UserManagementService::updateUserProfile Error: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Change user status (active, banned, pending)
     */
    public function changeUserStatus($userId, $newStatus, $reason, $adminId) {
        $this->pdo->beginTransaction();
        
        try {
            $stmt = $this->pdo->prepare("SELECT status FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $oldStatus = $stmt->fetchColumn();
            
            $stmt = $this->pdo->prepare("
                UPDATE users 
                SET status = ?, last_admin_action = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$newStatus, $userId]);
            
            // Log the action
            if ($this->activityLogger) {
                $this->activityLogger->log(
                    $adminId,
                    $userId,
                    'status_change',
                    'user',
                    $userId,
                    "Changed user status from $oldStatus to $newStatus: $reason",
                    json_encode(['old' => $oldStatus, 'new' => $newStatus, 'reason' => $reason])
                );
            }
            
            $this->pdo->commit();
            
            return ['success' => true, 'message' => 'User status updated'];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("[UserManagementService] UserManagementService::changeUserStatus Error: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Add admin notes to user
     */
    public function addAdminNotes($userId, $notes, $adminId) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE users 
                SET admin_notes = ?, last_admin_action = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$notes, $userId]);
            
            if ($this->activityLogger) {
                $this->activityLogger->log(
                    $adminId,
                    $userId,
                    'notes_updated',
                    'user',
                    $userId,
                    "Admin added/updated notes for user"
                );
            }
            
            return ['success' => true, 'message' => 'Notes saved'];
            
        } catch (Exception $e) {
            error_log("[UserManagementService] UserManagementService::addAdminNotes Error: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Flag/unflag user for review
     */
    public function toggleUserFlag($userId, $isFlagged, $reason, $adminId) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE users 
                SET is_flagged = ?, flag_reason = ?, last_admin_action = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$isFlagged ? 1 : 0, $reason, $userId]);
            
            $action = $isFlagged ? 'flagged' : 'unflagged';
            if ($this->activityLogger) {
                $this->activityLogger->log(
                    $adminId,
                    $userId,
                    "user_$action",
                    'user',
                    $userId,
                    "User $action for review: $reason"
                );
            }
            
            return ['success' => true, 'message' => 'Flag status updated'];
            
        } catch (Exception $e) {
            error_log("[UserManagementService] UserManagementService::toggleUserFlag Error: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Reset user password (generate temporary password)
     */
    public function resetUserPassword($userId, $adminId) {
        try {
            $tempPassword = bin2hex(random_bytes(8));
            $hashedPassword = password_hash($tempPassword, PASSWORD_BCRYPT);
            
            $stmt = $this->pdo->prepare("
                UPDATE users 
                SET password = ?, last_admin_action = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$hashedPassword, $userId]);
            
            if ($this->activityLogger) {
                $this->activityLogger->log(
                    $adminId,
                    $userId,
                    'password_reset',
                    'user',
                    $userId,
                    "Admin reset user password"
                );
            }
            
            return [
                'success' => true,
                'message' => 'Password reset successfully',
                'temporary_password' => $tempPassword
            ];
            
        } catch (Exception $e) {
            error_log("[UserManagementService] UserManagementService::resetUserPassword Error: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Get user payment history
     */
    private function getUserPayments($userId) {
        try {
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'payments'");
            if ($stmt->rowCount() === 0) {
                return [];
            }
            
            $stmt = $this->pdo->prepare("
                SELECT 
                    p.*,
                    u.name as user_name,
                    u.email as user_email,
                    DATE_FORMAT(p.created_at, '%d %b %Y %H:%i') as formatted_date
                FROM payments p
                LEFT JOIN users u ON p.user_id = u.id
                WHERE p.user_id = ?
                ORDER BY p.created_at DESC
                LIMIT 50
            ");
            $stmt->execute([$userId]);
            $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            error_log("[UserManagementService] Found " . count($payments) . " payments for user $userId");
            return $payments;
        } catch (Exception $e) {
            error_log("[UserManagementService] getUserPayments Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get user TODOs
     */
    private function getUserTodos($userId) {
        try {
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'admin_todos'");
            if ($stmt->rowCount() === 0) {
                return [];
            }
            
            $stmt = $this->pdo->prepare("
                SELECT 
                    t.*,
                    u.name as created_by_name
                FROM admin_todos t
                LEFT JOIN users u ON t.admin_id = u.id
                WHERE t.user_id = ?
                ORDER BY 
                    CASE WHEN t.status = 'pending' THEN 1 ELSE 2 END,
                    t.due_date ASC
                LIMIT 50
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("[UserManagementService] getUserTodos Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get user reminders
     */
    private function getUserReminders($userId) {
        try {
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'admin_reminders'");
            if ($stmt->rowCount() === 0) {
                return [];
            }
            
            $stmt = $this->pdo->prepare("
                SELECT 
                    r.*,
                    u.name as created_by_name
                FROM admin_reminders r
                LEFT JOIN users u ON r.admin_id = u.id
                WHERE r.user_id = ?
                ORDER BY 
                    CASE WHEN r.status = 'pending' THEN 1 ELSE 2 END,
                    r.remind_at ASC
                LIMIT 50
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("[UserManagementService] getUserReminders Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Delete user completely (with cascading)
     */
    public function deleteUser($userId, $reason, $adminId) {
        $this->pdo->beginTransaction();
        
        try {
            // Get user info before deletion
            $stmt = $this->pdo->prepare("SELECT name, email FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                throw new Exception("User not found");
            }
            
            // Log deletion before deleting
            if ($this->activityLogger) {
                $this->activityLogger->log(
                    $adminId,
                    $userId,
                    'user_deleted',
                    'user',
                    $userId,
                    "Admin deleted user: {$user['name']} ({$user['email']}). Reason: $reason",
                    json_encode(['user' => $user, 'reason' => $reason])
                );
            }
            
            // Delete related records (cascade)
            $tablesToClean = [
                'admin_todos' => 'user_id',
                'admin_reminders' => 'user_id',
                'transfer_requests' => 'user_id',
                'files' => 'user_id',
                'user_phase_assignments' => 'user_id',
                'profiles' => 'user_id',
                'subscriptions' => 'user_id',
                'payments' => 'user_id',
                'notifications' => 'user_id',
                'user_teaching_profiles' => 'user_id'
            ];
            
            foreach ($tablesToClean as $table => $column) {
                try {
                    // Check if table exists
                    $checkStmt = $this->pdo->query("SHOW TABLES LIKE '$table'");
                    if ($checkStmt->rowCount() > 0) {
                        $stmt = $this->pdo->prepare("DELETE FROM $table WHERE $column = ?");
                        $stmt->execute([$userId]);
                    }
                } catch (Exception $e) {
                    error_log("[UserManagementService] Warning: Could not clean $table: " . $e->getMessage());
                    // Continue with other tables
                }
            }
            
            // Finally delete user
            $stmt = $this->pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            
            $this->pdo->commit();
            
            return ['success' => true, 'message' => 'User deleted successfully'];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("[UserManagementService] deleteUser Error: " . $e->getMessage());
            throw $e;
        }
    }
}
