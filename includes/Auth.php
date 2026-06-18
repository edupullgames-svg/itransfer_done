<?php
require_once __DIR__ . '/EmailService.php';
require_once __DIR__ . '/ErrorLogger.php';
require_once __DIR__ . '/ActivityLogger.php';
require_once __DIR__ . '/AvatarHelper.php';
require_once __DIR__ . '/UnifiedMatchingEngine.php';

class Auth {
    private $pdo;
    private $emailService;
    private $errorLogger;
    private $activityLogger;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->emailService = new EmailService($this->pdo);
        $this->errorLogger = new ErrorLogger($this->pdo);
        $this->activityLogger = new ActivityLogger($this->pdo);
    }
    
    private function getDefaultAvatar($gender) {
        return AvatarHelper::getRegistrationAvatar($gender);
    }

    public function register($name, $email, $phone, $password, $role, $package = 'free', $currentSchool = null, $desiredSchools = null, $subjectsGrades = null, $gender = 'Male') {
        try {
            // Check if email exists
            $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Email already registered'];
            }

            // SECURITY: Only allow public-facing roles via registration
            // Admin/super_admin roles must be assigned by existing admins
            $publicRoles = [
                'teacher', 'hod', 'principal', 'deputy_principal', 'secretary',
                'catering_matron', 'chief_matron', 'household_matron', 
                'childcare_matron', 'cleaner', 'clerk', 'user'
            ];
            $allRoles = [
                'teacher', 'hod', 'principal', 'deputy_principal', 'secretary',
                'catering_matron', 'chief_matron', 'household_matron', 
                'childcare_matron', 'cleaner', 'clerk',
                'sales_admin', 'admin', 'account_manager', 'super_admin', 'user'
            ];
            
            if (!in_array($role, $allRoles)) {
                return ['success' => false, 'message' => 'Invalid role selected: ' . $role];
            }
            
            // Block privilege escalation: only allow admin roles if called internally
            $callerTrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3);
            $isAdminCaller = false;
            foreach ($callerTrace as $frame) {
                if (isset($frame['file']) && strpos($frame['file'], '/admin/') !== false) {
                    $isAdminCaller = true;
                    break;
                }
            }
            
            if (in_array($role, ['admin', 'super_admin', 'sales_admin']) && !$isAdminCaller) {
                error_log("[SECURITY] Privilege escalation attempt blocked: role={$role}, email={$email}, IP=" . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
                $role = 'teacher'; // Downgrade to safe default
            }

            if (!in_array($package, ['free', 'premium', 'ultimate', 'standard'])) {
                $package = 'free';
            }

            // Hash password with bcrypt cost 12 for stronger security
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $userType = $role;
            
            $defaultAvatar = $this->getDefaultAvatar($gender);

            error_log("Registering User: $email, Role: $role, Gender: $gender, Avatar: $defaultAvatar");

            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            
            $this->pdo->beginTransaction();

            try {
                $stmt = $this->pdo->prepare("
                    INSERT INTO users (
                        name, email, phone, password, role, 
                        status, approval_status, selected_package, subscription_plan,
                        current_school, desired_schools, subjects_grades, gender, user_type,
                        profile_picture_url, avatar_url
                    ) 
                    VALUES (?, ?, ?, ?, ?, 'active', 'approved', ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $name, 
                    $email, 
                    $phone, 
                    $hashedPassword, 
                    $role, 
                    $package,
                    $package, // subscription_plan
                    $currentSchool,
                    $desiredSchools,
                    $subjectsGrades,
                    $gender,
                    $userType,
                    $defaultAvatar, // profile_picture_url - CDN URL
                    $defaultAvatar  // avatar_url - CDN URL
                ]);
                
                $userId = $this->pdo->lastInsertId();
                
                if (!$userId) {
                    throw new Exception("Failed to create user - no ID returned");
                }
                
                $stmt = $this->pdo->prepare("SELECT id FROM profiles WHERE user_id = ?");
                $stmt->execute([$userId]);
                if (!$stmt->fetch()) {
                    $stmt = $this->pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)");
                    $stmt->execute([$userId]);
                }

                // Handle Subscription
                $stmt = $this->pdo->prepare("
                    INSERT INTO subscriptions (user_id, plan, plan_type, status, start_date, end_date)
                    VALUES (?, ?, ?, 'active', NOW(), DATE_ADD(NOW(), INTERVAL 1 YEAR))
                ");
                $stmt->execute([$userId, $package, $package]);

                $this->pdo->commit();
                $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

                // Send welcome email
                try {
                    $this->emailService->send($email, 'Welcome to iTransfer Namibia', 'welcome', [
                        'name' => $name,
                        'email' => $email,
                        'plan' => ucfirst($package)
                    ]);
                } catch (Exception $e) {
                    error_log("Welcome email failed: " . $e->getMessage());
                }

                return [
                    'success' => true, 
                    'user_id' => $userId,
                    'message' => 'Registration successful!'
                ];

            } catch (Exception $e) {
                $this->pdo->rollBack();
                $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
                throw $e;
            }

        } catch (PDOException $e) {
            error_log("Registration PDO Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Registration failed. Please try again.'];
        } catch (Exception $e) {
            error_log("Registration Exception: " . $e->getMessage());
            return ['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()];
        }
    }

    public function approveUser($userId, $adminId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, name, email, role, selected_package, current_school 
                FROM users 
                WHERE id = ? AND approval_status = 'pending'
            ");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            if (!$user) {
                return ['success' => false, 'message' => 'User not found or already approved'];
            }

            $stmt = $this->pdo->prepare("
                UPDATE users 
                SET approval_status = 'approved', 
                    status = 'active', 
                    approved_at = NOW(), 
                    approved_by = ? 
                WHERE id = ?
            ");
            $stmt->execute([$adminId, $userId]);

            if (in_array($user['selected_package'], ['premium', 'ultimate'])) {
                $stmt = $this->pdo->prepare("
                    UPDATE subscriptions 
                    SET status = 'active'
                    WHERE user_id = ? AND status = 'pending_payment'
                ");
                $stmt->execute([$userId]);
            }

            $stmt = $this->pdo->prepare("
                INSERT INTO notifications (user_id, title, message, type) 
                VALUES (?, ?, ?, 'approval')
            ");
            $stmt->execute([
                $userId,
                'Registration Approved!',
                'Congratulations! Your registration has been approved. You can now login and start posting transfer requests.',
            ]);

            $emailSent = false;
            if ($this->emailService) {
                try {
                    $emailSent = $this->emailService->send($user['email'], 'Registration Approved - Welcome to iTransfer Namibia!', 'registration_approved', [
                        'name' => $user['name'],
                        'email' => $user['email'],
                        'role' => $user['role'],
                        'package' => $user['selected_package'],
                        'current_school' => $user['current_school'],
                        'approval_date' => date('F j, Y g:i A'),
                        'login_url' => BASE_URL . '/login'
                    ]);
                } catch (Exception $e) {
                    error_log("Failed to send approval email: " . $e->getMessage());
                }
            }

            // v2.8.0: Trigger match calculation for newly approved user
            // This ensures they get matches as soon as they're approved
            try {
                $matchingEngine = new UnifiedMatchingEngine($this->pdo);
                $matches = $matchingEngine->calculateMatchesForUser($userId, 100);
                error_log("Auth::approveUser: Calculated " . count($matches) . " matches for newly approved user $userId");
            } catch (Exception $e) {
                // Non-critical - matches will be calculated by cron if this fails
                error_log("Auth::approveUser: Match calculation error (non-critical): " . $e->getMessage());
            }

            return ['success' => true, 'message' => 'User approved successfully and notification email sent'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Approval failed: ' . $e->getMessage()];
        }
    }

    public function rejectUser($userId, $adminId, $reason = null) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE users 
                SET approval_status = 'rejected', 
                    status = 'banned', 
                    approved_by = ? 
                WHERE id = ?
            ");
            $stmt->execute([$adminId, $userId]);

            $stmt = $this->pdo->prepare("SELECT name, email FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            if ($user && $this->emailService) {
                try {
                    $this->emailService->send($user['email'], 'Registration Status Update', 'registration_rejected', [
                        'name' => $user['name'],
                        'reason' => $reason ?? 'Please contact support for more information.',
                        'rejection_date' => date('F j, Y g:i A'),
                        'support_email' => 'support@itransfernamibia.com'
                    ]);
                } catch (Exception $e) {
                    error_log("Failed to send rejection email: " . $e->getMessage());
                }
            }

            return ['success' => true, 'message' => 'User registration rejected and notification email sent'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Rejection failed: ' . $e->getMessage()];
        }
    }

    public function login($email, $password) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user) {
                $this->errorLogger->logLoginFailed($email, 'User not found', 'AUTH_005');
                return ['success' => false, 'message' => 'Invalid credentials', 'error_code' => 'AUTH_005'];
            }

            if (!password_verify($password, $user['password'])) {
                $this->errorLogger->logLoginFailed($email, 'Incorrect password', 'AUTH_006');
                return ['success' => false, 'message' => 'Invalid credentials', 'error_code' => 'AUTH_006'];
            }

            if ($user['status'] === 'banned') {
                $this->errorLogger->logLoginFailed($email, 'Account is banned', 'AUTH_002');
                return ['success' => false, 'message' => 'Your account has been suspended', 'error_code' => 'AUTH_002'];
            }

            if ($user['approval_status'] === 'pending') {
                $this->errorLogger->logLoginFailed($email, 'Registration pending approval', 'AUTH_003');
                return ['success' => false, 'message' => 'Your registration is pending admin approval. You will be notified via email once approved.', 'error_code' => 'AUTH_003'];
            }

            if ($user['approval_status'] === 'rejected') {
                $this->errorLogger->logLoginFailed($email, 'Registration was rejected', 'AUTH_004');
                return ['success' => false, 'message' => 'Your registration was not approved. Please contact support for more information.', 'error_code' => 'AUTH_004'];
            }

            // Update last login
            $stmt = $this->pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$user['id']]);

            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['name'];

            return [
                'success' => true,
                'message' => 'Login successful',
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ]
            ];

        } catch (PDOException $e) {
            error_log("Login Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Login failed. Please try again.'];
        }
    }

    public function logout() {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
        return ['success' => true, 'message' => 'Logged out successfully'];
    }

    public static function check() {
        return isset($_SESSION['user_id']);
    }

    public static function user() {
        if (!self::check()) return null;
        global $pdo;
        
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            return $stmt->fetch();
        } catch (Exception $e) {
            return null;
        }
    }

    public static function id() {
        return $_SESSION['user_id'] ?? null;
    }

    public static function isAdmin() {
        if (!self::check()) {
            return false;
        }
        
        // Check role in session (most reliable)
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
            return true;
        }
        
        // Check user_role as fallback
        if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
            return true;
        }
        
        return false;
    }

    public static function getRole() {
        if (!self::check()) {
            return null;
        }
        
        return $_SESSION['role'] ?? $_SESSION['user_role'] ?? null;
    }

    public function getUserById($userId) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }

    public function updateProfile($userId, $data) {
        $fields = [];
        $params = [];

        if (isset($data['name'])) {
            $fields[] = "name = ?";
            $params[] = $data['name'];
        }
        if (isset($data['phone'])) {
            $fields[] = "phone = ?";
            $params[] = $data['phone'];
        }
        if (isset($data['gender'])) {
            $fields[] = "gender = ?";
            $params[] = $data['gender'];
            
            if (!isset($data['profile_picture_url'])) {
                $user = $this->getUserById($userId);
                $currentAvatar = $user['profile_picture_url'] ?? '';
                // Check if using default avatar (CDN or local)
                if (empty($currentAvatar) || 
                    strpos($currentAvatar, 'avator') !== false ||
                    strpos($currentAvatar, 'avatar') !== false ||
                    strpos($currentAvatar, 'blob.vercel-storage.com') !== false) {
                    $newAvatar = $this->getDefaultAvatar($data['gender']);
                    $fields[] = "profile_picture_url = ?";
                    $params[] = $newAvatar;
                    $fields[] = "avatar_url = ?";
                    $params[] = $newAvatar;
                }
            }
        }
        if (isset($data['profile_picture_url'])) {
            $fields[] = "profile_picture_url = ?";
            $params[] = $data['profile_picture_url'];
            $fields[] = "avatar_url = ?";
            $params[] = $data['profile_picture_url'];
        }
        
        if (empty($fields)) {
            return ['success' => false, 'message' => 'No changes to update'];
        }

        $params[] = $userId;
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return ['success' => true, 'message' => 'Profile updated successfully'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Update failed: ' . $e->getMessage()];
        }
    }

    public function changePassword($userId, $currentPassword, $newPassword) {
        try {
            $stmt = $this->pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($currentPassword, $user['password'])) {
                return ['success' => false, 'message' => 'Current password is incorrect'];
            }

            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, $userId]);

            return ['success' => true, 'message' => 'Password changed successfully'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Failed to change password'];
        }
    }

    public function requestPasswordReset($email) {
        try {
            $stmt = $this->pdo->prepare("SELECT id, name FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user) {
                return ['success' => true, 'message' => 'If an account exists, a reset link has been sent'];
            }

            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $stmt = $this->pdo->prepare("DELETE FROM password_resets WHERE user_id = ?");
            $stmt->execute([$user['id']]);

            $stmt = $this->pdo->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)");
            $stmt->execute([$user['id'], $token, $expires]);

            // Send email
            try {
                $resetLink = (defined('APP_URL') ? APP_URL : '') . (defined('BASE_PATH') ? BASE_PATH : '') . '/reset-password?token=' . $token;
                $this->emailService->send($email, 'Password Reset Request', 'reset_password', [
                    'name' => $user['name'],
                    'reset_link' => $resetLink
                ]);
            } catch (Exception $e) {
                error_log("Password reset email failed: " . $e->getMessage());
            }

            return ['success' => true, 'message' => 'Password reset link sent to your email'];
        } catch (Exception $e) {
            error_log("Password reset error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to process request'];
        }
    }

    public function resetPassword($token, $newPassword) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT pr.user_id, u.email 
                FROM password_resets pr 
                JOIN users u ON pr.user_id = u.id 
                WHERE pr.token = ? AND pr.expires_at > NOW()
            ");
            $stmt->execute([$token]);
            $reset = $stmt->fetch();

            if (!$reset) {
                return ['success' => false, 'message' => 'Invalid or expired reset link'];
            }

            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, $reset['user_id']]);

            $stmt = $this->pdo->prepare("DELETE FROM password_resets WHERE user_id = ?");
            $stmt->execute([$reset['user_id']]);

            return ['success' => true, 'message' => 'Password reset successfully'];
        } catch (Exception $e) {
            error_log("Reset password error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to reset password'];
        }
    }

    public static function isAccountManager() {
        if (!self::check()) return false;
        $user = self::user();
        return $user && $user['role'] === 'account_manager';
    }

    public static function canAccessFinancials() {
        if (!self::check()) return false;
        $user = self::user();
        // Only Super Admin and Admin can access financial sections
        return $user && in_array($user['role'], ['super_admin', 'admin']);
    }

    public static function isAdminLevel() {
        if (!self::check()) return false;
        $user = self::user();
        // Admin-level includes Super Admin, Admin, and Account Manager
        return $user && in_array($user['role'], ['super_admin', 'admin', 'account_manager']);
    }

    public static function requireFinancialAccess() {
        if (!self::canAccessFinancials()) {
            header('Location: ' . BASE_PATH . '/admin/dashboard?error=access_denied');
            exit;
        }
    }
}
?>
