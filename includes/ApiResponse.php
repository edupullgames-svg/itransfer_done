<?php
/**
 * Standardized API Response Handler
 * Provides consistent response formatting across all API endpoints
 */

class ApiResponse {
    
    /**
     * Send a standardized success response
     */
    public static function success($message = 'Success', $data = [], $httpCode = 200) {
        http_response_code($httpCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }

    /**
     * Send a standardized error response
     */
    public static function error($message = 'Error', $errors = [], $httpCode = 400) {
        http_response_code($httpCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }

    /**
     * Send a validation error response
     */
    public static function validationError($fieldErrors = []) {
        self::error('Validation failed', $fieldErrors, 422);
    }

    /**
     * Send an unauthorized response
     */
    public static function unauthorized($message = 'Unauthorized access') {
        self::error($message, [], 401);
    }

    /**
     * Send a forbidden response
     */
    public static function forbidden($message = 'Access forbidden') {
        self::error($message, [], 403);
    }

    /**
     * Send a not found response
     */
    public static function notFound($message = 'Resource not found') {
        self::error($message, [], 404);
    }

    /**
     * Send a server error response
     */
    public static function serverError($message = 'Internal server error') {
        self::error($message, [], 500);
    }
}
?>
