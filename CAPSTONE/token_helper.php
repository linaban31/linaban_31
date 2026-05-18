<?php
/**
 * Token Helper - Prevents form resubmission and provides CSRF protection
 * To prevent duplicate submission when the system is reloaded
 */

class TokenHelper {
    
    /**
     * Generate CSRF token for form protection
     */
    public static function generateToken($formName = 'default') {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        
        $token = bin2hex(random_bytes(32));
        $_SESSION['form_tokens'][$formName] = $token;
        $_SESSION['form_tokens_time'][$formName] = time();
        
        return $token;
    }
    
    /**
     * Validate token to check if the form is still valid
     */
    public static function validateToken($token, $formName = 'default', $expireTime = 3600) {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        
        // Check if token exists
        if (!isset($_SESSION['form_tokens'][$formName])) {
            return false;
        }
        
        // Check if token matches
        if (!hash_equals($_SESSION['form_tokens'][$formName], $token)) {
            return false;
        }
        
        // Check if token is not expired (1 hour default)
        if (isset($_SESSION['form_tokens_time'][$formName])) {
            if ((time() - $_SESSION['form_tokens_time'][$formName]) > $expireTime) {
                self::removeToken($formName);
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Remove token after successful use to prevent reuse
     */
    public static function removeToken($formName = 'default') {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        
        unset($_SESSION['form_tokens'][$formName]);
        unset($_SESSION['form_tokens_time'][$formName]);
    }
    
    /**
     * Generate form ID for unique identification
     */
    public static function generateFormId() {
        return 'form_' . uniqid() . '_' . time();
    }
    
    /**
     * Check if form was already submitted using form ID
     */
    public static function isFormAlreadySubmitted($formId) {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        
        if (!isset($_SESSION['submitted_forms'])) {
            $_SESSION['submitted_forms'] = [];
        }
        
        // Clean old submitted forms (older than 1 hour)
        $currentTime = time();
        foreach ($_SESSION['submitted_forms'] as $id => $timestamp) {
            if (($currentTime - $timestamp) > 3600) {
                unset($_SESSION['submitted_forms'][$id]);
            }
        }
        
        return isset($_SESSION['submitted_forms'][$formId]);
    }
    
    /**
     * Mark form as submitted
     */
    public static function markFormAsSubmitted($formId) {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        
        if (!isset($_SESSION['submitted_forms'])) {
            $_SESSION['submitted_forms'] = [];
        }
        
        $_SESSION['submitted_forms'][$formId] = time();
    }
    
    /**
     * Generate hidden input fields for token and form ID
     */
    public static function generateHiddenFields($formName = 'default') {
        $token = self::generateToken($formName);
        $formId = self::generateFormId();
        
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">' . 
               '<input type="hidden" name="form_id" value="' . htmlspecialchars($formId) . '">' .
               '<input type="hidden" name="form_name" value="' . htmlspecialchars($formName) . '">';
    }
    
    /**
     * Validate submitted form data
     */
    public static function validateSubmission() {
        $errors = [];
        
        // Check if required fields are present
        if (!isset($_POST['csrf_token']) || !isset($_POST['form_id']) || !isset($_POST['form_name'])) {
            $errors[] = "Missing security fields. Please refresh the page and try again.";
            return $errors;
        }
        
        $token = $_POST['csrf_token'];
        $formId = $_POST['form_id'];
        $formName = $_POST['form_name'];
        
        // Check if form was already submitted
        if (self::isFormAlreadySubmitted($formId)) {
            $errors[] = "This form has already been submitted. Please don't submit again.";
            return $errors;
        }
        
        // Validate CSRF token
        if (!self::validateToken($token, $formName)) {
            $errors[] = "Security token is invalid or expired. Please refresh the page and try again.";
            return $errors;
        }
        
        // If validation passes, mark form as submitted and remove token
        self::markFormAsSubmitted($formId);
        self::removeToken($formName);
        
        return $errors; // Empty array means success
    }
    
    /**
     * Clean up old tokens and submitted forms
     */
    public static function cleanup() {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        
        $currentTime = time();
        
        // Clean old tokens
        if (isset($_SESSION['form_tokens_time'])) {
            foreach ($_SESSION['form_tokens_time'] as $formName => $timestamp) {
                if (($currentTime - $timestamp) > 3600) { // 1 hour
                    unset($_SESSION['form_tokens'][$formName]);
                    unset($_SESSION['form_tokens_time'][$formName]);
                }
            }
        }
        
        // Clean old submitted forms
        if (isset($_SESSION['submitted_forms'])) {
            foreach ($_SESSION['submitted_forms'] as $formId => $timestamp) {
                if (($currentTime - $timestamp) > 3600) { // 1 hour
                    unset($_SESSION['submitted_forms'][$formId]);
                }
            }
        }
    }
}

// Auto cleanup on load
TokenHelper::cleanup();
?>