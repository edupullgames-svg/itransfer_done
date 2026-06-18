<?php
/**
 * Escrow Status Helper
 * Centralized status definitions and helpers for consistent status handling
 */

class EscrowStatusHelper {
    
    // All valid statuses in workflow order
    const STATUSES = [
        'sent' => [
            'label' => 'Offer Sent',
            'description' => 'Waiting for payee to accept or reject',
            'color' => 'yellow',
            'next' => ['accepted', 'rejected', 'expired', 'cancelled']
        ],
        'accepted' => [
            'label' => 'Accepted',
            'description' => 'Offer accepted, awaiting payment',
            'color' => 'blue',
            'next' => ['payment_uploaded', 'cancelled', 'expired']
        ],
        'rejected' => [
            'label' => 'Rejected',
            'description' => 'Offer was rejected by payee',
            'color' => 'red',
            'next' => [],
            'final' => true
        ],
        'awaiting_payment' => [
            'label' => 'Awaiting Payment',
            'description' => 'Waiting for payer to make payment',
            'color' => 'orange',
            'next' => ['payment_uploaded', 'cancelled', 'expired']
        ],
        'payment_uploaded' => [
            'label' => 'Payment Uploaded',
            'description' => 'Payment proof uploaded, pending admin verification',
            'color' => 'blue',
            'next' => ['payment_verified', 'awaiting_payment', 'disputed']
        ],
        'payment_verified' => [
            'label' => 'Payment Verified',
            'description' => 'Payment confirmed by admin',
            'color' => 'indigo',
            'next' => ['documents_pending', 'transfer_complete', 'disputed']
        ],
        'payment_confirmed' => [
            'label' => 'Payment Confirmed',
            'description' => 'Payment has been confirmed',
            'color' => 'indigo',
            'next' => ['documents_pending', 'transfer_complete', 'disputed']
        ],
        'documents_pending' => [
            'label' => 'Documents Pending',
            'description' => 'Waiting for transfer documents',
            'color' => 'purple',
            'next' => ['documents_uploaded', 'disputed']
        ],
        'documents_uploaded' => [
            'label' => 'Documents Uploaded',
            'description' => 'Documents submitted for review',
            'color' => 'purple',
            'next' => ['documents_verified', 'transfer_complete', 'disputed']
        ],
        'documents_verified' => [
            'label' => 'Documents Verified',
            'description' => 'All documents verified by admin',
            'color' => 'teal',
            'next' => ['transfer_complete']
        ],
        'transfer_complete' => [
            'label' => 'Transfer Complete',
            'description' => 'Transfer completed, payout pending',
            'color' => 'teal',
            'next' => ['payout_initiated', 'disputed']
        ],
        'payout_initiated' => [
            'label' => 'Payout Initiated',
            'description' => 'Payout has been initiated',
            'color' => 'emerald',
            'next' => ['payout_completed', 'completed']
        ],
        'payout_completed' => [
            'label' => 'Payout Completed',
            'description' => 'Payout has been completed',
            'color' => 'green',
            'next' => ['completed']
        ],
        'completed' => [
            'label' => 'Completed',
            'description' => 'Escrow fully completed',
            'color' => 'green',
            'next' => [],
            'final' => true
        ],
        'cancelled' => [
            'label' => 'Cancelled',
            'description' => 'Escrow was cancelled',
            'color' => 'red',
            'next' => [],
            'final' => true
        ],
        'disputed' => [
            'label' => 'Disputed',
            'description' => 'Under dispute resolution',
            'color' => 'red',
            'next' => ['completed', 'refunded', 'cancelled']
        ],
        'expired' => [
            'label' => 'Expired',
            'description' => 'Escrow expired',
            'color' => 'gray',
            'next' => [],
            'final' => true
        ],
        'refunded' => [
            'label' => 'Refunded',
            'description' => 'Escrow was refunded',
            'color' => 'orange',
            'next' => [],
            'final' => true
        ]
    ];
    
    // Progress steps for user-facing display
    const PROGRESS_STEPS = [
        'sent' => 1,
        'accepted' => 2,
        'awaiting_payment' => 2,
        'payment_uploaded' => 3,
        'payment_verified' => 4,
        'payment_confirmed' => 4,
        'documents_pending' => 5,
        'documents_uploaded' => 5,
        'documents_verified' => 6,
        'transfer_complete' => 7,
        'payout_initiated' => 8,
        'payout_completed' => 8,
        'completed' => 9
    ];
    
    /**
     * Get status label
     */
    public static function getLabel($status) {
        return self::STATUSES[$status]['label'] ?? ucfirst(str_replace('_', ' ', $status));
    }
    
    /**
     * Get status description
     */
    public static function getDescription($status) {
        return self::STATUSES[$status]['description'] ?? '';
    }
    
    /**
     * Get status color class for Tailwind
     */
    public static function getColorClasses($status, $isPremium = false) {
        $color = self::STATUSES[$status]['color'] ?? 'gray';
        
        $colors = [
            'yellow' => $isPremium 
                ? 'bg-yellow-500/20 text-yellow-400 border-yellow-500/30' 
                : 'bg-yellow-100 text-yellow-800 border-yellow-200',
            'blue' => $isPremium 
                ? 'bg-blue-500/20 text-blue-400 border-blue-500/30' 
                : 'bg-blue-100 text-blue-800 border-blue-200',
            'indigo' => $isPremium 
                ? 'bg-indigo-500/20 text-indigo-400 border-indigo-500/30' 
                : 'bg-indigo-100 text-indigo-800 border-indigo-200',
            'purple' => $isPremium 
                ? 'bg-purple-500/20 text-purple-400 border-purple-500/30' 
                : 'bg-purple-100 text-purple-800 border-purple-200',
            'teal' => $isPremium 
                ? 'bg-teal-500/20 text-teal-400 border-teal-500/30' 
                : 'bg-teal-100 text-teal-800 border-teal-200',
            'emerald' => $isPremium 
                ? 'bg-emerald-500/20 text-emerald-400 border-emerald-500/30' 
                : 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'green' => $isPremium 
                ? 'bg-green-500/20 text-green-400 border-green-500/30' 
                : 'bg-green-100 text-green-800 border-green-200',
            'orange' => $isPremium 
                ? 'bg-orange-500/20 text-orange-400 border-orange-500/30' 
                : 'bg-orange-100 text-orange-800 border-orange-200',
            'red' => $isPremium 
                ? 'bg-red-500/20 text-red-400 border-red-500/30' 
                : 'bg-red-100 text-red-800 border-red-200',
            'gray' => $isPremium 
                ? 'bg-gray-500/20 text-gray-400 border-gray-500/30' 
                : 'bg-gray-100 text-gray-800 border-gray-200',
        ];
        
        return $colors[$color] ?? $colors['gray'];
    }
    
    /**
     * Get admin status badge classes
     */
    public static function getAdminBadgeClasses($status) {
        $color = self::STATUSES[$status]['color'] ?? 'gray';
        
        $colors = [
            'yellow' => 'bg-yellow-100 text-yellow-800',
            'blue' => 'bg-blue-100 text-blue-800',
            'indigo' => 'bg-indigo-100 text-indigo-800',
            'purple' => 'bg-purple-100 text-purple-800',
            'teal' => 'bg-teal-100 text-teal-800',
            'emerald' => 'bg-emerald-100 text-emerald-800',
            'green' => 'bg-green-100 text-green-800',
            'orange' => 'bg-orange-100 text-orange-800',
            'red' => 'bg-red-100 text-red-800',
            'gray' => 'bg-gray-100 text-gray-800',
        ];
        
        return $colors[$color] ?? $colors['gray'];
    }
    
    /**
     * Check if status is final (no further actions possible)
     */
    public static function isFinal($status) {
        return self::STATUSES[$status]['final'] ?? false;
    }
    
    /**
     * Get next possible statuses
     */
    public static function getNextStatuses($status) {
        return self::STATUSES[$status]['next'] ?? [];
    }
    
    /**
     * Check if transition is valid
     */
    public static function canTransition($from, $to) {
        $allowed = self::getNextStatuses($from);
        return in_array($to, $allowed);
    }
    
    /**
     * Get progress percentage for progress bar
     */
    public static function getProgressPercentage($status) {
        $step = self::PROGRESS_STEPS[$status] ?? 0;
        $maxSteps = 9;
        return round(($step / $maxSteps) * 100);
    }
    
    /**
     * Get progress step number
     */
    public static function getProgressStep($status) {
        return self::PROGRESS_STEPS[$status] ?? 0;
    }
    
    /**
     * Get all progress labels for display
     */
    public static function getProgressLabels() {
        return [
            1 => 'Offer Sent',
            2 => 'Accepted',
            3 => 'Payment Uploaded',
            4 => 'Payment Verified',
            5 => 'Documents',
            6 => 'Docs Verified',
            7 => 'Transfer Done',
            8 => 'Payout',
            9 => 'Completed'
        ];
    }
    
    /**
     * Get actions available for user based on status and role
     */
    public static function getUserActions($status, $isPayer, $isPayee) {
        $actions = [];
        
        if ($isPayer) {
            switch ($status) {
                case 'sent':
                    $actions[] = ['action' => 'cancel', 'label' => 'Cancel Offer', 'class' => 'danger'];
                    break;
                case 'accepted':
                case 'awaiting_payment':
                    $actions[] = ['action' => 'upload_pop', 'label' => 'Upload Payment Proof', 'class' => 'primary'];
                    $actions[] = ['action' => 'cancel', 'label' => 'Cancel Offer', 'class' => 'danger'];
                    break;
                case 'payment_uploaded':
                    $actions[] = ['action' => 'view_pop', 'label' => 'View Uploaded Proof', 'class' => 'secondary'];
                    break;
            }
        }
        
        if ($isPayee) {
            switch ($status) {
                case 'sent':
                    $actions[] = ['action' => 'accept', 'label' => 'Accept Offer', 'class' => 'primary'];
                    $actions[] = ['action' => 'reject', 'label' => 'Reject Offer', 'class' => 'danger'];
                    break;
                case 'payment_verified':
                case 'payment_confirmed':
                    $actions[] = ['action' => 'confirm_transfer', 'label' => 'Confirm Transfer Complete', 'class' => 'primary'];
                    break;
            }
        }
        
        // Both can raise dispute after payment
        if (($isPayer || $isPayee) && in_array($status, ['payment_verified', 'payment_confirmed', 'documents_pending', 'documents_uploaded', 'transfer_complete'])) {
            $actions[] = ['action' => 'dispute', 'label' => 'Raise Dispute', 'class' => 'warning'];
        }
        
        return $actions;
    }
    
    /**
     * Get admin actions based on status
     */
    public static function getAdminActions($status) {
        $actions = [];
        
        switch ($status) {
            case 'sent':
            case 'accepted':
                $actions[] = ['action' => 'cancel', 'label' => 'Cancel Escrow', 'class' => 'danger'];
                break;
            case 'payment_uploaded':
                $actions[] = ['action' => 'verify_payment', 'label' => 'Verify Payment', 'class' => 'success'];
                $actions[] = ['action' => 'reject_payment', 'label' => 'Reject Payment', 'class' => 'warning'];
                break;
            case 'payment_verified':
            case 'payment_confirmed':
            case 'documents_pending':
            case 'documents_uploaded':
                $actions[] = ['action' => 'verify_documents', 'label' => 'Verify Documents', 'class' => 'success'];
                $actions[] = ['action' => 'complete_transfer', 'label' => 'Mark Transfer Complete', 'class' => 'primary'];
                break;
            case 'transfer_complete':
                $actions[] = ['action' => 'initiate_payout', 'label' => 'Initiate Payout', 'class' => 'success'];
                break;
            case 'payout_initiated':
                $actions[] = ['action' => 'complete_payout', 'label' => 'Complete Payout', 'class' => 'success'];
                break;
            case 'disputed':
                $actions[] = ['action' => 'resolve_dispute', 'label' => 'Resolve Dispute', 'class' => 'primary'];
                $actions[] = ['action' => 'refund', 'label' => 'Issue Refund', 'class' => 'warning'];
                break;
        }
        
        // Always available for non-final statuses
        if (!self::isFinal($status)) {
            $actions[] = ['action' => 'create_dispute', 'label' => 'Create Dispute', 'class' => 'danger'];
        }
        
        return $actions;
    }
}
