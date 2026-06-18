<?php
/**
 * API Request Validator
 * Validates incoming API requests and parameters
 */

class ApiValidator {
    
    private $errors = [];

    /**
     * Validate required field exists
     */
    public function required($data, $field, $label = null) {
        $label = $label ?? ucfirst(str_replace('_', ' ', $field));
        
        if (!isset($data[$field]) || empty(trim((string)$data[$field]))) {
            $this->errors[$field] = "{$label} is required";
        }
        
        return $this;
    }

    /**
     * Validate email format
     */
    public function email($data, $field, $label = null) {
        $label = $label ?? 'Email';
        
        if (isset($data[$field]) && !filter_var($data[$field], FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = "{$label} must be a valid email address";
        }
        
        return $this;
    }

    /**
     * Validate numeric value
     */
    public function numeric($data, $field, $label = null) {
        $label = $label ?? ucfirst(str_replace('_', ' ', $field));
        
        if (isset($data[$field]) && !is_numeric($data[$field])) {
            $this->errors[$field] = "{$label} must be a number";
        }
        
        return $this;
    }

    /**
     * Validate minimum value
     */
    public function min($data, $field, $minValue, $label = null) {
        $label = $label ?? ucfirst(str_replace('_', ' ', $field));
        
        if (isset($data[$field]) && $data[$field] < $minValue) {
            $this->errors[$field] = "{$label} must be at least {$minValue}";
        }
        
        return $this;
    }

    /**
     * Validate maximum value
     */
    public function max($data, $field, $maxValue, $label = null) {
        $label = $label ?? ucfirst(str_replace('_', ' ', $field));
        
        if (isset($data[$field]) && $data[$field] > $maxValue) {
            $this->errors[$field] = "{$label} cannot exceed {$maxValue}";
        }
        
        return $this;
    }

    /**
     * Validate string length
     */
    public function length($data, $field, $min, $max = null, $label = null) {
        $label = $label ?? ucfirst(str_replace('_', ' ', $field));
        
        if (!isset($data[$field])) return $this;
        
        $length = strlen($data[$field]);
        
        if ($length < $min) {
            $this->errors[$field] = "{$label} must be at least {$min} characters";
        } elseif ($max && $length > $max) {
            $this->errors[$field] = "{$label} cannot exceed {$max} characters";
        }
        
        return $this;
    }

    /**
     * Check if validation passed
     */
    public function passes() {
        return empty($this->errors);
    }

    /**
     * Check if validation failed
     */
    public function fails() {
        return !$this->passes();
    }

    /**
     * Get all errors
     */
    public function errors() {
        return $this->errors;
    }

    /**
     * Get errors as string
     */
    public function getErrorString() {
        return implode(', ', array_values($this->errors));
    }
}
?>
