<?php
/**
 * RoleHelper - Centralized role management utility
 * Handles role detection, display names, and theming for all user roles
 */
class RoleHelper {
    
    /**
     * Non-teaching roles that skip subject/phase selection during onboarding
     * These roles don't teach subjects, so they bypass the teaching info step
     */
    private static array $nonTeachingRoles = [
        'secretary',
        'catering_matron',
        'chief_matron',
        'household_matron',
        'childcare_matron',
        'cleaner',
        'clerk'
    ];
    
    /**
     * Admin roles that have elevated access
     */
    private static array $adminRoles = [
        'admin',
        'super_admin',
        'sales_admin',
        'account_manager'
    ];
    
    /**
     * Teaching roles that require subject selection during onboarding
     */
    private static array $teachingRoles = [
        'teacher',
        'hod',
        'principal',
        'deputy_principal'
    ];
    
    /**
     * All valid roles in the system
     */
    private static array $allRoles = [
        'teacher',
        'hod',
        'principal',
        'deputy_principal',
        'secretary',
        'catering_matron',
        'chief_matron',
        'household_matron',
        'childcare_matron',
        'cleaner',
        'clerk',
        'sales_admin',
        'admin',
        'account_manager',
        'super_admin',
        'user'
    ];
    
    /**
     * Roles that can be selected during public registration
     */
    private static array $publicRoles = [
        'teacher',
        'hod',
        'principal',
        'deputy_principal',
        'secretary',
        'catering_matron',
        'chief_matron',
        'household_matron',
        'childcare_matron',
        'cleaner',
        'clerk'
    ];
    
    /**
     * Check if a role is a non-teaching role (skips subject selection)
     */
    public static function isNonTeachingRole(?string $role): bool {
        if (empty($role)) return false;
        return in_array(strtolower($role), self::$nonTeachingRoles, true);
    }
    
    /**
     * Check if a role is a teaching role (requires subject selection)
     */
    public static function isTeachingRole(?string $role): bool {
        if (empty($role)) return false;
        return in_array(strtolower($role), self::$teachingRoles, true);
    }
    
    /**
     * Check if a role is an admin role
     */
    public static function isAdminRole(?string $role): bool {
        if (empty($role)) return false;
        return in_array(strtolower($role), self::$adminRoles, true);
    }
    
    /**
     * Check if a role is valid
     */
    public static function isValidRole(?string $role): bool {
        if (empty($role)) return false;
        return in_array(strtolower($role), self::$allRoles, true);
    }
    
    /**
     * Check if a role can be selected during public registration
     */
    public static function isPublicRole(?string $role): bool {
        if (empty($role)) return false;
        return in_array(strtolower($role), self::$publicRoles, true);
    }
    
    /**
     * Get display name for a role
     */
    public static function getDisplayName(?string $role): string {
        $names = [
            'teacher' => 'Teacher',
            'hod' => 'Head of Department',
            'principal' => 'Principal',
            'deputy_principal' => 'Deputy Principal',
            'secretary' => 'Secretary',
            'catering_matron' => 'Catering Matron',
            'chief_matron' => 'Chief Matron',
            'household_matron' => 'Household Matron',
            'childcare_matron' => 'Childcare Matron',
            'cleaner' => 'Cleaner',
            'clerk' => 'Clerk',
            'sales_admin' => 'Sales Admin',
            'admin' => 'Administrator',
            'account_manager' => 'Account Manager',
            'super_admin' => 'Super Administrator',
            'user' => 'User'
        ];
        
        $key = strtolower($role ?? 'teacher');
        return $names[$key] ?? ucfirst(str_replace('_', ' ', $role ?? 'Teacher'));
    }
    
    /**
     * Get role colors for dashboard theming
     * Returns array with gradient, bg, text, light, border, ring, accent, glow, hex
     */
    public static function getRoleColors(?string $role): array {
        $colors = [
            'teacher' => [
                'gradient' => 'from-blue-500 to-indigo-600',
                'bg' => 'bg-blue-500',
                'text' => 'text-blue-600',
                'light' => 'bg-blue-50',
                'border' => 'border-blue-200',
                'ring' => 'ring-blue-500/20',
                'accent' => 'blue',
                'glow' => 'shadow-blue-500/25',
                'hex' => '#3b82f6'
            ],
            'hod' => [
                'gradient' => 'from-violet-500 to-purple-600',
                'bg' => 'bg-violet-500',
                'text' => 'text-violet-600',
                'light' => 'bg-violet-50',
                'border' => 'border-violet-200',
                'ring' => 'ring-violet-500/20',
                'accent' => 'violet',
                'glow' => 'shadow-violet-500/25',
                'hex' => '#8b5cf6'
            ],
            'principal' => [
                'gradient' => 'from-emerald-500 to-teal-600',
                'bg' => 'bg-emerald-500',
                'text' => 'text-emerald-600',
                'light' => 'bg-emerald-50',
                'border' => 'border-emerald-200',
                'ring' => 'ring-emerald-500/20',
                'accent' => 'emerald',
                'glow' => 'shadow-emerald-500/25',
                'hex' => '#10b981'
            ],
            'deputy_principal' => [
                'gradient' => 'from-cyan-500 to-blue-600',
                'bg' => 'bg-cyan-500',
                'text' => 'text-cyan-600',
                'light' => 'bg-cyan-50',
                'border' => 'border-cyan-200',
                'ring' => 'ring-cyan-500/20',
                'accent' => 'cyan',
                'glow' => 'shadow-cyan-500/25',
                'hex' => '#06b6d4'
            ],
            'secretary' => [
                'gradient' => 'from-rose-500 to-pink-600',
                'bg' => 'bg-rose-500',
                'text' => 'text-rose-600',
                'light' => 'bg-rose-50',
                'border' => 'border-rose-200',
                'ring' => 'ring-rose-500/20',
                'accent' => 'rose',
                'glow' => 'shadow-rose-500/25',
                'hex' => '#f43f5e'
            ],
            'catering_matron' => [
                'gradient' => 'from-amber-500 to-orange-600',
                'bg' => 'bg-amber-500',
                'text' => 'text-amber-600',
                'light' => 'bg-amber-50',
                'border' => 'border-amber-200',
                'ring' => 'ring-amber-500/20',
                'accent' => 'amber',
                'glow' => 'shadow-amber-500/25',
                'hex' => '#f59e0b'
            ],
            'chief_matron' => [
                'gradient' => 'from-purple-500 to-violet-600',
                'bg' => 'bg-purple-500',
                'text' => 'text-purple-600',
                'light' => 'bg-purple-50',
                'border' => 'border-purple-200',
                'ring' => 'ring-purple-500/20',
                'accent' => 'purple',
                'glow' => 'shadow-purple-500/25',
                'hex' => '#a855f7'
            ],
            'household_matron' => [
                'gradient' => 'from-teal-500 to-cyan-600',
                'bg' => 'bg-teal-500',
                'text' => 'text-teal-600',
                'light' => 'bg-teal-50',
                'border' => 'border-teal-200',
                'ring' => 'ring-teal-500/20',
                'accent' => 'teal',
                'glow' => 'shadow-teal-500/25',
                'hex' => '#14b8a6'
            ],
            'childcare_matron' => [
                'gradient' => 'from-pink-500 to-rose-600',
                'bg' => 'bg-pink-500',
                'text' => 'text-pink-600',
                'light' => 'bg-pink-50',
                'border' => 'border-pink-200',
                'ring' => 'ring-pink-500/20',
                'accent' => 'pink',
                'glow' => 'shadow-pink-500/25',
                'hex' => '#ec4899'
            ],
            'cleaner' => [
                'gradient' => 'from-green-500 to-emerald-600',
                'bg' => 'bg-green-500',
                'text' => 'text-green-600',
                'light' => 'bg-green-50',
                'border' => 'border-green-200',
                'ring' => 'ring-green-500/20',
                'accent' => 'green',
                'glow' => 'shadow-green-500/25',
                'hex' => '#22c55e'
            ],
            'clerk' => [
                'gradient' => 'from-slate-500 to-gray-600',
                'bg' => 'bg-slate-500',
                'text' => 'text-slate-600',
                'light' => 'bg-slate-50',
                'border' => 'border-slate-200',
                'ring' => 'ring-slate-500/20',
                'accent' => 'slate',
                'glow' => 'shadow-slate-500/25',
                'hex' => '#64748b'
            ]
        ];
        
        $key = strtolower($role ?? 'teacher');
        return $colors[$key] ?? $colors['teacher'];
    }
    
    /**
     * Get all non-teaching roles
     */
    public static function getNonTeachingRoles(): array {
        return self::$nonTeachingRoles;
    }
    
    /**
     * Get all teaching roles
     */
    public static function getTeachingRoles(): array {
        return self::$teachingRoles;
    }
    
    /**
     * Get all admin roles
     */
    public static function getAdminRoles(): array {
        return self::$adminRoles;
    }
    
    /**
     * Get all public registration roles
     */
    public static function getPublicRoles(): array {
        return self::$publicRoles;
    }
    
    /**
     * Get all valid roles
     */
    public static function getAllRoles(): array {
        return self::$allRoles;
    }
    
    /**
     * Get role options for HTML select dropdown
     * Returns array of [value => display_name]
     */
    public static function getRoleOptions(bool $includeAdmin = false): array {
        $roles = $includeAdmin ? self::$allRoles : self::$publicRoles;
        $options = [];
        
        foreach ($roles as $role) {
            $options[$role] = self::getDisplayName($role);
        }
        
        return $options;
    }
}
