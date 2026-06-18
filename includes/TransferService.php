<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/EmailService.php';
require_once __DIR__ . '/SchoolService.php';
require_once __DIR__ . '/OpenAIService.php';
require_once __DIR__ . '/NotificationService.php';
require_once __DIR__ . '/PlanHelper.php';

class TransferService {
    private $pdo;
    private $emailService;
    private $schoolService;
    private $openAIService;
    private $notificationService;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->emailService = new EmailService($pdo);
        $this->schoolService = new SchoolService($pdo);
        $this->openAIService = new OpenAIService();
        $this->notificationService = new NotificationService($pdo);
    }

    public function createRequest($userId, $data, $planType = 'free') {
        try {
            $this->pdo->beginTransaction();

            // Free: 14 days, Standard/Premium: 30 days, Ultimate: Never expires
            $expiresAt = null; 
            
            if ($planType === 'free') {
                $expiresAt = date('Y-m-d H:i:s', strtotime("+14 days"));
            } elseif ($planType === 'standard' || $planType === 'premium') {
                $expiresAt = date('Y-m-d H:i:s', strtotime("+30 days"));
            } elseif ($planType === 'ultimate') {
                $expiresAt = null;
            } else {
                $expiresAt = date('Y-m-d H:i:s', strtotime("+14 days"));
            }
            
            $currentSchoolId = $data['current_school_id'] ?? null;
            
            if (empty($currentSchoolId) && !empty($data['new_school_name'])) {
                $regionId = $data['current_region_id'];
                $circuitId = $data['current_circuit_id'] ?? null;

                if (empty($circuitId) && !empty($data['new_circuit_name'])) {
                    $circuitId = $this->schoolService->createCircuit($regionId, $data['new_circuit_name']);
                    if (!$circuitId) {
                        $circuitId = $this->pdo->lastInsertId();
                    }
                }

                if ($circuitId) {
                    $this->schoolService->createSchool($circuitId, $data['new_school_name'], 'Primary');
                    $currentSchoolId = $this->pdo->lastInsertId();
                }
            }

            $subjects = isset($data['subjects']) && is_array($data['subjects']) 
                ? json_encode($data['subjects']) 
                : null;
            $grades = $data['grades'] ?? null;

            $user = $this->getUser($userId);
            if ($user && $user['role'] === 'secretary') {
                $subjects = null;
                $grades = null;
            }

            $currentRegionId = $data['current_region_id'] ?? null;
            $desiredRegionId = null;
            if (isset($data['destinations']) && is_array($data['destinations']) && !empty($data['destinations'])) {
                $desiredRegionId = $data['destinations'][0]['region_id'] ?? null;
            }

            $stmt = $this->pdo->prepare("
                INSERT INTO transfer_requests (user_id, notes, subjects, grades, current_region_id, desired_region_id, status, expires_at) 
                VALUES (?, ?, ?, ?, ?, ?, 'active', ?)
            ");
            $stmt->execute([
                $userId, 
                $data['notes'] ?? '', 
                $subjects,
                $grades,
                $currentRegionId,
                $desiredRegionId,
                $expiresAt
            ]);
            $requestId = $this->pdo->lastInsertId();

            if ($subjects || $grades || $currentSchoolId) {
                $this->updateUserProfile($userId, $subjects, $grades, $currentSchoolId);
            }

            if (isset($data['destinations']) && is_array($data['destinations'])) {
                $stmtDest = $this->pdo->prepare("
                    INSERT INTO transfer_request_destinations 
                    (request_id, region_id, circuit_id, school_id) 
                    VALUES (?, ?, ?, ?)
                ");
                foreach ($data['destinations'] as $dest) {
                    $stmtDest->execute([
                        $requestId,
                        $dest['region_id'] ?? null,
                        $dest['circuit_id'] ?? null,
                        $dest['school_id'] ?? null
                    ]);
                }
            }

            $this->pdo->commit();

            // Send confirmation email
            if ($user) {
                $this->emailService->send($user['email'], 'Transfer Request Received', 'transfer_request', [
                    'name' => $user['name'],
                    'request_id' => $requestId
                ]);
            }

            $this->findAndNotifyMatches($userId, $requestId, $currentRegionId, $desiredRegionId);

            return ['success' => true, 'message' => 'Transfer request created', 'id' => $requestId];
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return ['success' => false, 'message' => 'Failed to create request: ' . $e->getMessage()];
        }
    }

    public function findAndNotifyMatches($userId, $requestId, $currentRegionId, $desiredRegionId) {
        try {
            $user = $this->getUser($userId);
            if (!$user) return;

            // Find users who want to come to this user's current region
            // AND are currently in the region this user wants to go to
            $sql = "
                SELECT DISTINCT u.id, u.name, u.email, u.profile_picture,
                       tr.id as request_id,
                       s.name as current_school_name,
                       r.name as current_region_name,
                       p.subjects_taught, p.grades_taught
                FROM transfer_requests tr
                JOIN users u ON tr.user_id = u.id
                JOIN transfer_request_destinations trd ON tr.id = trd.request_id
                LEFT JOIN profiles p ON u.id = p.user_id
                LEFT JOIN schools s ON p.current_school_id = s.id
                LEFT JOIN circuits c ON s.circuit_id = c.id
                LEFT JOIN regions r ON c.region_id = r.id
                WHERE tr.user_id != ?
                  AND tr.status = 'active'
                  AND (tr.expires_at IS NULL OR tr.expires_at > NOW())
                  AND (
                      -- They want to come to my current region
                      (trd.region_id = ? AND tr.current_region_id = ?)
                      OR
                      -- Or mutual: they are in my desired region and want my current region
                      (r.id = ? AND trd.region_id = ?)
                  )
                LIMIT 10
            ";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$userId, $currentRegionId, $desiredRegionId, $desiredRegionId, $currentRegionId]);
            $matches = $stmt->fetchAll();

            foreach ($matches as $match) {
                // Send email notification to the matched user
                $this->emailService->sendMatchFoundNotification(
                    $match['email'],
                    $match['name'],
                    [
                        'match_name' => $user['name'],
                        'match_school' => $this->getUserSchool($userId),
                        'match_region' => $this->getRegionName($currentRegionId)
                    ]
                );

                // Create in-app notification
                $this->notificationService->createUserNotification(
                    $match['id'],
                    'New Match Found!',
                    $user['name'] . ' is looking to transfer and matches your preferences.',
                    'match',
                    (defined('BASE_PATH') ? BASE_PATH : '') . '/dashboard/matches'
                );

                // Also notify the requesting user about this match
                $this->emailService->sendMatchFoundNotification(
                    $user['email'],
                    $user['name'],
                    [
                        'match_name' => $match['name'],
                        'match_school' => $match['current_school_name'] ?? 'School not set',
                        'match_region' => $match['current_region_name'] ?? 'Region not set'
                    ]
                );

                $this->notificationService->createUserNotification(
                    $userId,
                    'Potential Match Found!',
                    $match['name'] . ' matches your transfer preferences. View details now.',
                    'match',
                    (defined('BASE_PATH') ? BASE_PATH : '') . '/dashboard/matches'
                );

                // Log the match for analytics
                $this->logMatch($userId, $match['id'], $requestId, $match['request_id']);
            }

            return count($matches);
        } catch (Exception $e) {
            error_log("Match notification error: " . $e->getMessage());
            return 0;
        }
    }

    private function logMatch($userAId, $userBId, $requestAId, $requestBId) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO match_logs (user_a_id, user_b_id, request_a_id, request_b_id, matched_at)
                VALUES (?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE matched_at = NOW()
            ");
            $stmt->execute([$userAId, $userBId, $requestAId, $requestBId]);
        } catch (Exception $e) {
            // Table might not exist, ignore
        }
    }

    private function getUserSchool($userId) {
        $stmt = $this->pdo->prepare("
            SELECT s.name FROM profiles p
            JOIN schools s ON p.current_school_id = s.id
            WHERE p.user_id = ?
        ");
        $stmt->execute([$userId]);
        $result = $stmt->fetch();
        return $result ? $result['name'] : 'Not set';
    }

    private function getRegionName($regionId) {
        if (!$regionId) return 'Not set';
        $stmt = $this->pdo->prepare("SELECT name FROM regions WHERE id = ?");
        $stmt->execute([$regionId]);
        $result = $stmt->fetch();
        return $result ? $result['name'] : 'Not set';
    }

    private function updateUserProfile($userId, $subjects, $grades, $currentSchoolId = null) {
        try {
            $stmt = $this->pdo->prepare("SELECT id FROM profiles WHERE user_id = ?");
            $stmt->execute([$userId]);
            $profile = $stmt->fetch();

            if ($profile) {
                $sql = "UPDATE profiles SET updated_at = NOW()";
                $params = [];

                if ($subjects !== null) {
                    $sql .= ", subjects_taught = ?";
                    $params[] = $subjects;
                }
                if ($grades !== null) {
                    $sql .= ", grades_taught = ?";
                    $params[] = $grades;
                }
                if ($currentSchoolId !== null) {
                    $sql .= ", current_school_id = ?";
                    $params[] = $currentSchoolId;
                }

                $sql .= " WHERE user_id = ?";
                $params[] = $userId;

                $stmt = $this->pdo->prepare($sql);
                $stmt->execute($params);
            } else {
                $stmt = $this->pdo->prepare("
                    INSERT INTO profiles (user_id, subjects_taught, grades_taught, current_school_id) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$userId, $subjects, $grades, $currentSchoolId]);
            }
        } catch (Exception $e) {
            error_log("Failed to update profile: " . $e->getMessage());
        }
    }

    private function getUser($userId) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }

    public function getMyRequests($userId) {
        $stmt = $this->pdo->prepare("
            SELECT tr.*, 
                   (SELECT GROUP_CONCAT(r.name SEPARATOR ', ') 
                    FROM transfer_request_destinations trd 
                    JOIN regions r ON trd.region_id = r.id 
                    WHERE trd.request_id = tr.id) as preferred_regions
            FROM transfer_requests tr 
            WHERE tr.user_id = ? 
            ORDER BY tr.created_at DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function getAllRequests($filters = [], $currentUserId = null) {
        $userPreferences = null;
        if ($currentUserId) {
            $stmt = $this->pdo->prepare("
                SELECT trd.region_id 
                FROM transfer_requests tr
                JOIN transfer_request_destinations trd ON tr.id = trd.request_id
                WHERE tr.user_id = ? AND tr.status = 'active'
            ");
            $stmt->execute([$currentUserId]);
            $desiredRegions = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            if ($desiredRegions) {
                $userPreferences = implode(',', $desiredRegions);
            }
        }

        $sql = "
            SELECT tr.*, u.name as user_name, u.role as user_role, u.profile_picture, u.gender,
                   p.current_school_id, 
                   COALESCE(tr.subjects, p.subjects_taught) as subjects,
                   COALESCE(tr.grades, p.grades_taught) as grades,
                   s.name as current_school_name,
                   r_current.name as current_region_name,
                   c.name as current_circuit_name,
                   r_desired.name as desired_region_name,
                   (SELECT GROUP_CONCAT(reg.name SEPARATOR ', ') 
                    FROM transfer_request_destinations trd 
                    LEFT JOIN regions reg ON trd.region_id = reg.id 
                    WHERE trd.request_id = tr.id) as preferred_regions,
                    CASE 
                        WHEN tr.current_region_id IN (" . ($userPreferences ?: '0') . ") THEN 1 
                        ELSE 0 
                    END as is_preference_match
            FROM transfer_requests tr
            JOIN users u ON tr.user_id = u.id
            LEFT JOIN profiles p ON u.id = p.user_id
            LEFT JOIN schools s ON p.current_school_id = s.id
            LEFT JOIN circuits c ON s.circuit_id = c.id
            LEFT JOIN regions r_current ON tr.current_region_id = r_current.id
            LEFT JOIN regions r_desired ON tr.desired_region_id = r_desired.id
            WHERE tr.status = 'active'
        ";

        $sql .= " ORDER BY tr.is_featured DESC, is_preference_match DESC, tr.created_at DESC";
        
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll();
    }

    public function getSmartMatches($userId) {
        $stmt = $this->pdo->prepare("
            SELECT p.*, s.name as school_name, r.name as region_name 
            FROM profiles p
            JOIN schools s ON p.current_school_id = s.id
            JOIN circuits c ON s.circuit_id = c.id
            JOIN regions r ON c.region_id = r.id
            WHERE p.user_id = ?
        ");
        $stmt->execute([$userId]);
        $userProfile = $stmt->fetch();

        if (!$userProfile) return [];

        $sql = "
            SELECT tr.*, u.name as user_name, u.id as candidate_user_id, u.id as user_id,
                   u.profile_picture, 
                   u.gender, 
                   u.role as user_role,
                   s.name as current_school_name, 
                   r.name as current_region_name, 
                   c.name as current_circuit_name,
                   COALESCE(tr.subjects, p.subjects_taught) as subjects,
                   COALESCE(tr.grades, p.grades_taught) as grades
            FROM transfer_requests tr
            JOIN users u ON tr.user_id = u.id
            LEFT JOIN profiles p ON u.id = p.user_id
            LEFT JOIN schools s ON p.current_school_id = s.id
            LEFT JOIN circuits c ON s.circuit_id = c.id
            JOIN regions r ON c.region_id = r.id
            WHERE tr.user_id != ? AND tr.status = 'active'
            LIMIT 10
        ";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$userId]);
        $candidates = $stmt->fetchAll();

        foreach ($candidates as &$candidate) {
            $cached = $this->getMatchFromCache($userId, $candidate['candidate_user_id']);
            if ($cached) {
                $candidate['match_score'] = $cached['match_score'];
                $candidate['match_reason'] = $cached['match_reason'];
                continue;
            }

            $teacherA = [
                'subjects' => $userProfile['subjects_taught'],
                'grades' => $userProfile['grades_taught'],
                'location' => $userProfile['region_name']
            ];
            $teacherB = [
                'subjects' => $candidate['subjects'],
                'grades' => $candidate['grades'],
                'location' => $candidate['current_region_name']
            ];

            $analysis = $this->openAIService->analyzeMatch($teacherA, $teacherB);
            
            $candidate['match_score'] = $analysis['score'] ?? 0;
            $candidate['match_reason'] = $analysis['reason'] ?? 'Analysis unavailable';
            
            $this->saveMatchToCache($userId, $candidate['candidate_user_id'], $candidate['match_score'], $candidate['match_reason']);
        }

        usort($candidates, function($a, $b) {
            return $b['match_score'] <=> $a['match_score'];
        });

        return $candidates;
    }

    private function getMatchFromCache($userA, $userB) {
        $stmt = $this->pdo->prepare("
            SELECT match_score, match_reason 
            FROM ai_match_cache 
            WHERE user_a_id = ? AND user_b_id = ? AND expires_at > NOW()
        ");
        $stmt->execute([$userA, $userB]);
        return $stmt->fetch();
    }

    private function saveMatchToCache($userA, $userB, $score, $reason) {
        $stmt = $this->pdo->prepare("
            INSERT INTO ai_match_cache (user_a_id, user_b_id, match_score, match_reason, expires_at)
            VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 7 DAY))
            ON DUPLICATE KEY UPDATE match_score = VALUES(match_score), match_reason = VALUES(match_reason), expires_at = VALUES(expires_at)
        ");
        $stmt->execute([$userA, $userB, $score, $reason]);
    }

    public function getMatches($userId) {
        $stmt = $this->pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $userRoleResult = $stmt->fetch();
        $userRole = $userRoleResult['role'] ?? 'teacher';
        
        // Get user's current profile location
        $stmt = $this->pdo->prepare("
            SELECT p.*, s.name as school_name, r.name as region_name, c.region_id,
                   r.id as current_region_id, p.teaching_phase, p.primary_teaching_phase, p.teaching_phases
            FROM profiles p
            JOIN schools s ON p.current_school_id = s.id
            JOIN circuits c ON s.circuit_id = c.id
            JOIN regions r ON c.region_id = r.id
            WHERE p.user_id = ?
        ");
        $stmt->execute([$userId]);
        $userProfile = $stmt->fetch();

        if (!$userProfile) return [];

        // Get user's desired regions from their transfer requests
        $stmt = $this->pdo->prepare("
            SELECT GROUP_CONCAT(DISTINCT trd.region_id) as my_desired_regions
            FROM transfer_requests tr
            JOIN transfer_request_destinations trd ON tr.id = trd.request_id
            WHERE tr.user_id = ? AND tr.status = 'active'
        ");
        $stmt->execute([$userId]);
        $desiredResult = $stmt->fetch();
        $myDesiredRegions = $desiredResult['my_desired_regions'] ?? '0';
        
        $sql = "
            SELECT DISTINCT
                tr.id,
                tr.user_id,
                tr.notes,
                tr.subjects,
                tr.grades,
                tr.is_featured,
                tr.created_at,
                tr.view_count,
                tr.urgency,
                tr.transfer_type,
                u.name as user_name,
                u.id as candidate_user_id,
                u.role as user_role,
                u.profile_picture,
                u.gender,
                p.current_school_id,
                p.teaching_phase as candidate_teaching_phase,
                p.primary_teaching_phase,
                p.teaching_phases,
                COALESCE(tr.subjects, p.subjects_taught) as subjects,
                COALESCE(tr.grades, p.grades_taught) as grades,
                s.name as current_school,
                r_current.name as current_region,
                c.name as current_circuit,
                c.region_id as current_region_id,
                r_desired.name as desired_region,
                trd.region_id as desired_region_id,
                -- Phase matching with compatibility score
                CASE 
                    WHEN p.teaching_phase = ? THEN 1
                    WHEN p.primary_teaching_phase = ? THEN 1
                    WHEN p.teaching_phases IS NOT NULL AND JSON_CONTAINS_PATH(p.teaching_phases, 'one', ?) THEN 1
                    ELSE 0
                END as phase_match,
                -- Cross-phase compatibility (JS can teach UP, SS can teach JS, etc)
                COALESCE(
                    (SELECT pc.compatibility_score 
                     FROM phase_compatibility pc 
                     WHERE pc.phase_from = ? AND pc.phase_to = p.teaching_phase
                     LIMIT 1),
                    0
                ) as phase_compatibility_score,
                -- Regional match scoring
                CASE 
                    WHEN c.region_id IN ($myDesiredRegions) THEN 3
                    WHEN trd.region_id = ? THEN 2
                    ELSE 0
                END as region_match_score,
                -- Perfect mutual match
                CASE 
                    WHEN c.region_id IN ($myDesiredRegions) AND trd.region_id = ? THEN 1
                    ELSE 0
                END as is_perfect_match
            FROM transfer_requests tr
            JOIN users u ON tr.user_id = u.id
            LEFT JOIN profiles p ON u.id = p.user_id
            LEFT JOIN schools s ON p.current_school_id = s.id
            LEFT JOIN circuits c ON s.circuit_id = c.id
            LEFT JOIN regions r_current ON c.region_id = r_current.id
            LEFT JOIN transfer_request_destinations trd ON tr.id = trd.request_id
            LEFT JOIN regions r_desired ON trd.region_id = r_desired.id
            WHERE tr.user_id != ?
              AND tr.status = 'active'
              AND (tr.expires_at IS NULL OR tr.expires_at > NOW())
              AND u.role = ?
              AND (
                  -- Same phase match
                  p.teaching_phase = ?
                  OR p.primary_teaching_phase = ?
                  -- Multi-phase match (they can teach multiple phases)
                  OR (p.teaching_phases IS NOT NULL AND JSON_CONTAINS_PATH(p.teaching_phases, 'one', ?))
                  -- Cross-phase compatibility (they can teach your phase)
                  OR EXISTS (
                      SELECT 1 FROM phase_compatibility pc 
                      WHERE pc.phase_from = p.teaching_phase AND pc.phase_to = ?
                  )
                  -- Regional match even with different phases
                  OR c.region_id IN ($myDesiredRegions)
                  OR trd.region_id = ?
              )
            ORDER BY 
                is_perfect_match DESC,
                phase_match DESC,
                phase_compatibility_score DESC,
                tr.is_featured DESC,
                region_match_score DESC,
                tr.created_at DESC
            LIMIT 50
        ";
        
        $userPhase = $userProfile['teaching_phase'] ?? 'junior-primary';
        $userPhaseJsonPath = '$."' . $userPhase . '"';
        $currentRegionId = $userProfile['current_region_id'];
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $userPhase,           // phase_match check 1
            $userPhase,           // phase_match check 2
            $userPhaseJsonPath,   // phase_match JSON check
            $userPhase,           // phase_compatibility_score
            $currentRegionId,     // region_match_score
            $currentRegionId,     // is_perfect_match
            $userId,              // exclude self
            $userRole,            // role match
            $userPhase,           // WHERE phase match 1
            $userPhase,           // WHERE phase match 2
            $userPhaseJsonPath,   // WHERE JSON path check
            $userPhase,           // WHERE cross-phase compatibility
            $currentRegionId      // WHERE regional match
        ]);
        
        $matches = $stmt->fetchAll();
        
        return $matches;
    }

    /**
     * Get matches with teaser information for free users
     * Shows partial information to encourage upgrade
     */
    public function getMatchesWithTeaser($userId, $limit = 20, $offset = 0) {
        $matches = $this->getMatches($userId);
        $canViewFull = PlanHelper::canViewFullMatch('free');
        
        // If user can view full matches, return as is
        if ($canViewFull) {
            return [
                'matches' => $matches,
                'is_teaser' => false,
                'total_matches' => count($matches)
            ];
        }
        
        // Free users get teaser data
        $teaserMatches = [];
        foreach ($matches as $match) {
            $teaserMatches[] = $this->createTeaserMatch($match);
        }
        
        return [
            'matches' => $teaserMatches,
            'is_teaser' => true,
            'total_matches' => count($matches),
            'upgrade_message' => 'Upgrade to view full match details and connect with teachers'
        ];
    }
    
    /**
     * Create teaser version of a match with partial information
     */
    private function createTeaserMatch($match) {
        return [
            'id' => $match['id'],
            'is_teaser' => true,
            'is_perfect_match' => $match['is_perfect_match'] ?? 0,
            'phase_match' => $match['phase_match'] ?? 0, // Added phase match indicator
            
            // Partial user info - blur sensitive data
            'user_name' => $this->blurText($match['user_name'] ?? 'Teacher'),
            'user_role' => $match['user_role'] ?? 'teacher',
            'gender' => $match['gender'] ?? 'male',
            'profile_picture' => null, // Hide profile picture
            
            'teaching_phase' => $match['candidate_teaching_phase'] ?? 'Not specified',
            
            // Show regions (high level) but hide schools/circuits
            'current_region_name' => $match['current_region'] ?? 'Unknown',
            'current_circuit_name' => '●●●●●●', // Blurred
            'current_school_name' => '●●●●●●●●●●', // Blurred
            
            // Hide subjects and grades
            'subjects' => '●●●●●●',
            'grades' => '●●●●',
            
            // Time information for urgency
            'created_at' => $match['created_at'] ?? null,
            'time_posted' => $this->getTimeAgo($match['created_at'] ?? null),
            
            // Match score if available
            'match_score' => $match['match_score'] ?? 96,
            
            // Upgrade prompt
            'unlock_message' => 'Upgrade to view full details and connect'
        ];
    }
    
    /**
     * Blur text to show only first few characters
     */
    private function blurText($text, $visibleChars = 2) {
        if (!$text || strlen($text) <= $visibleChars) {
            return str_repeat('●', 6);
        }
        
        $visible = substr($text, 0, $visibleChars);
        $blurred = str_repeat('●', min(8, strlen($text) - $visibleChars));
        return $visible . $blurred;
    }
    
    /**
     * Get human-readable time ago
     */
    private function getTimeAgo($datetime) {
        if (!$datetime) return 'Recently';
        
        $timestamp = strtotime($datetime);
        $diff = time() - $timestamp;
        
        if ($diff < 3600) {
            $mins = floor($diff / 60);
            return $mins . ' min' . ($mins != 1 ? 's' : '') . ' ago';
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return $hours . ' hour' . ($hours != 1 ? 's' : '') . ' ago';
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return $days . ' day' . ($days != 1 ? 's' : '') . ' ago';
        } else {
            return date('M j', $timestamp);
        }
    }
}
?>
