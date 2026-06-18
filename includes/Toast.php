<?php
class Toast {
    public static function show($message, $type = 'success') {
        $_SESSION['toast'] = [
            'message' => $message,
            'type' => $type // success, error, warning, info
        ];
    }
    
    public static function get() {
        if (isset($_SESSION['toast'])) {
            $toast = $_SESSION['toast'];
            unset($_SESSION['toast']);
            return $toast;
        }
        return null;
    }
}
?>
