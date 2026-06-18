<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';

$auth = new Auth($pdo);

// Check if admin is already logged in
if (Auth::check()) {
    $user = Auth::user();
    if ($user && in_array($user['role'], ['admin', 'super_admin', 'sales_admin'])) {
        header('Location: ' . BASE_PATH . '/admin/dashboard');
        exit;
    } else {
        // Not an admin, log them out
        $auth->logout();
    }
}

// Handle admin login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password';
    } else {
        $result = $auth->login($email, $password);
        
        if ($result['success']) {
            $user = Auth::user();
            if ($user && in_array($user['role'], ['admin', 'super_admin', 'sales_admin'])) {
                header('Location: ' . BASE_PATH . '/admin/dashboard');
                exit;
            } else {
                $auth->logout();
                $error = 'Access denied. Admin credentials required.';
            }
        } else {
            $error = $result['message'] ?? 'Invalid email or password';
        }
    }
}
?>
