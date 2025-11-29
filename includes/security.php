<?php
// Advanced Security Features
class Security {
    
    /**
     * Generate CSRF token
     */
    public static function generateCSRFToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Verify CSRF token
     */
    public static function verifyCSRFToken($token) {
        if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            self::logSecurityEvent('CSRF_MISMATCH', ['token' => $token]);
            return false;
        }
        return true;
    }

    /**
     * Sanitize all inputs
     */
    public static function sanitize($data, $type = 'string') {
        if (is_array($data)) {
            return array_map(function($item) use ($type) {
                return self::sanitize($item, $type);
            }, $data);
        }

        $data = trim($data);
        
        switch ($type) {
            case 'string':
                return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
            
            case 'int':
                return (int)$data;
            
            case 'float':
                return (float)$data;
            
            case 'email':
                return filter_var($data, FILTER_SANITIZE_EMAIL);
            
            case 'url':
                return filter_var($data, FILTER_SANITIZE_URL);
            
            case 'phone':
                return preg_replace('/[^0-9+]/', '', $data);
            
            default:
                return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        }
    }

    /**
     * Validate input
     */
    public static function validate($data, $rules) {
        $errors = [];
        
        foreach ($rules as $field => $ruleSet) {
            $value = $data[$field] ?? null;
            $rulesList = explode('|', $ruleSet);
            
            foreach ($rulesList as $rule) {
                $ruleParts = explode(':', $rule);
                $ruleName = $ruleParts[0];
                $ruleParam = $ruleParts[1] ?? null;
                
                switch ($ruleName) {
                    case 'required':
                        if (empty($value)) {
                            $errors[$field][] = "$field is required";
                        }
                        break;
                    
                    case 'email':
                        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $errors[$field][] = "$field must be a valid email";
                        }
                        break;
                    
                    case 'min':
                        if (strlen($value) < $ruleParam) {
                            $errors[$field][] = "$field must be at least $ruleParam characters";
                        }
                        break;
                    
                    case 'max':
                        if (strlen($value) > $ruleParam) {
                            $errors[$field][] = "$field must not exceed $ruleParam characters";
                        }
                        break;
                    
                    case 'numeric':
                        if (!is_numeric($value)) {
                            $errors[$field][] = "$field must be numeric";
                        }
                        break;
                    
                    case 'phone':
                        if (!preg_match('/^\+?[0-9]{10,15}$/', $value)) {
                            $errors[$field][] = "$field must be a valid phone number";
                        }
                        break;
                    
                    case 'in':
                        $allowed = explode(',', $ruleParam);
                        if (!in_array($value, $allowed)) {
                            $errors[$field][] = "$field must be one of: " . implode(', ', $allowed);
                        }
                        break;
                }
            }
        }
        
        return $errors;
    }

    /**
     * Rate limiting
     */
    public static function checkRateLimit($identifier, $maxAttempts = 5, $timeWindow = 3600) {
        $pdo = getDatabaseConnection();
        $key = "rate_limit_$identifier";
        
        $stmt = $pdo->prepare("SELECT attempts, first_attempt FROM rate_limits WHERE key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        
        if (!$result) {
            // First attempt
            $stmt = $pdo->prepare("INSERT INTO rate_limits (key, attempts, first_attempt) VALUES (?, 1, CURRENT_TIMESTAMP)");
            $stmt->execute([$key]);
            return true;
        }
        
        // Check if time window has passed
        $timePassed = time() - strtotime($result['first_attempt']);
        if ($timePassed > $timeWindow) {
            // Reset counter
            $stmt = $pdo->prepare("UPDATE rate_limits SET attempts = 1, first_attempt = CURRENT_TIMESTAMP WHERE key = ?");
            $stmt->execute([$key]);
            return true;
        }
        
        // Check attempt limit
        if ($result['attempts'] >= $maxAttempts) {
            return false;
        }
        
        // Increment counter
        $stmt = $pdo->prepare("UPDATE rate_limits SET attempts = attempts + 1 WHERE key = ?");
        $stmt->execute([$key]);
        
        return true;
    }

    /**
     * Log security events
     */
    public static function logSecurityEvent($eventType, $data = []) {
        $pdo = getDatabaseConnection();
        $userId = getCurrentUserId() ?? 0;
        
        $stmt = $pdo->prepare("INSERT INTO security_events (event_type, user_id, ip_address, user_agent, data) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $eventType,
            $userId,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            json_encode($data)
        ]);
    }
}