<?php
/**
 * Unified Input Validation Class
 * Validates and sanitizes user input across all portals
 * 
 * @package Shared
 * @version 1.0.0
 * @date 2025-10-12
 */

class Validator {
    
    private $errors = [];
    private $data = [];
    
    /**
     * Constructor
     * 
     * @param array $data Data to validate
     */
    public function __construct($data = []) {
        $this->data = $data;
    }
    
    /**
     * Validate required field
     * 
     * @param string $field
     * @param string $label
     * @return self
     */
    public function required($field, $label = null) {
        $label = $label ?? ucfirst($field);
        
        if (!isset($this->data[$field]) || trim($this->data[$field]) === '') {
            $this->errors[$field][] = "{$label} is required";
        }
        
        return $this;
    }
    
    /**
     * Validate email
     * 
     * @param string $field
     * @param string $label
     * @return self
     */
    public function email($field, $label = null) {
        $label = $label ?? ucfirst($field);
        
        if (isset($this->data[$field]) && !filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field][] = "{$label} must be a valid email address";
        }
        
        return $this;
    }
    
    /**
     * Validate minimum length
     * 
     * @param string $field
     * @param int $min
     * @param string $label
     * @return self
     */
    public function min($field, $min, $label = null) {
        $label = $label ?? ucfirst($field);
        
        if (isset($this->data[$field]) && strlen($this->data[$field]) < $min) {
            $this->errors[$field][] = "{$label} must be at least {$min} characters";
        }
        
        return $this;
    }
    
    /**
     * Validate maximum length
     * 
     * @param string $field
     * @param int $max
     * @param string $label
     * @return self
     */
    public function max($field, $max, $label = null) {
        $label = $label ?? ucfirst($field);
        
        if (isset($this->data[$field]) && strlen($this->data[$field]) > $max) {
            $this->errors[$field][] = "{$label} must not exceed {$max} characters";
        }
        
        return $this;
    }
    
    /**
     * Validate numeric value
     * 
     * @param string $field
     * @param string $label
     * @return self
     */
    public function numeric($field, $label = null) {
        $label = $label ?? ucfirst($field);
        
        if (isset($this->data[$field]) && !is_numeric($this->data[$field])) {
            $this->errors[$field][] = "{$label} must be a number";
        }
        
        return $this;
    }
    
    /**
     * Validate value is in array
     * 
     * @param string $field
     * @param array $values
     * @param string $label
     * @return self
     */
    public function in($field, $values, $label = null) {
        $label = $label ?? ucfirst($field);
        
        if (isset($this->data[$field]) && !in_array($this->data[$field], $values, true)) {
            $this->errors[$field][] = "{$label} must be one of: " . implode(', ', $values);
        }
        
        return $this;
    }
    
    /**
     * Validate date format
     * 
     * @param string $field
     * @param string $format
     * @param string $label
     * @return self
     */
    public function date($field, $format = 'Y-m-d', $label = null) {
        $label = $label ?? ucfirst($field);
        
        if (isset($this->data[$field])) {
            $d = DateTime::createFromFormat($format, $this->data[$field]);
            if (!$d || $d->format($format) !== $this->data[$field]) {
                $this->errors[$field][] = "{$label} must be a valid date in format {$format}";
            }
        }
        
        return $this;
    }
    
    /**
     * Validate matches another field
     * 
     * @param string $field
     * @param string $matchField
     * @param string $label
     * @return self
     */
    public function matches($field, $matchField, $label = null) {
        $label = $label ?? ucfirst($field);
        $matchLabel = ucfirst($matchField);
        
        if (isset($this->data[$field]) && isset($this->data[$matchField])) {
            if ($this->data[$field] !== $this->data[$matchField]) {
                $this->errors[$field][] = "{$label} must match {$matchLabel}";
            }
        }
        
        return $this;
    }
    
    /**
     * Custom validation rule
     * 
     * @param string $field
     * @param callable $callback
     * @param string $message
     * @return self
     */
    public function custom($field, $callback, $message) {
        if (isset($this->data[$field])) {
            if (!$callback($this->data[$field])) {
                $this->errors[$field][] = $message;
            }
        }
        
        return $this;
    }
    
    /**
     * Check if validation passed
     * 
     * @return bool
     */
    public function passes() {
        return empty($this->errors);
    }
    
    /**
     * Check if validation failed
     * 
     * @return bool
     */
    public function fails() {
        return !$this->passes();
    }
    
    /**
     * Get validation errors
     * 
     * @return array
     */
    public function errors() {
        return $this->errors;
    }
    
    /**
     * Get first error for a field
     * 
     * @param string $field
     * @return string|null
     */
    public function firstError($field) {
        return $this->errors[$field][0] ?? null;
    }
    
    /**
     * Get validated data
     * 
     * @return array
     */
    public function validated() {
        return $this->data;
    }
    
    /**
     * Sanitize string
     * 
     * @param string $value
     * @return string
     */
    public static function sanitize($value) {
        return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Sanitize array of data
     * 
     * @param array $data
     * @return array
     */
    public static function sanitizeArray($data) {
        $sanitized = [];
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $sanitized[$key] = self::sanitizeArray($value);
            } else {
                $sanitized[$key] = self::sanitize($value);
            }
        }
        return $sanitized;
    }
}
