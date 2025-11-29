<?php
// Global Error Handler
class ErrorHandler {
    
    public static function register() {
        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }
    
    /**
     * Handle errors
     */
    public static function handleError($errno, $errstr, $errfile, $errline) {
        if (!(error_reporting() & $errno)) {
            return false;
        }
        
        $errorType = self::getErrorType($errno);
        $logMessage = "[$errorType] $errstr in $errfile on line $errline";
        
        // Log to file
        error_log($logMessage, 3, __DIR__ . '/../logs/error.log');
        
        // Log to database for critical errors
        if (in_array($errno, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            self::logToDatabase($errorType, $errstr, $errfile, $errline);
        }
        
        // Display error page for user
        if (!isProduction()) {
            throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
        } else {
            self::showErrorPage(500);
        }
        
        return true;
    }
    
    /**
     * Handle exceptions
     */
    public static function handleException($exception) {
        $logMessage = sprintf(
            "[%s] %s in %s on line %d\nStack trace:\n%s",
            get_class($exception),
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
            $exception->getTraceAsString()
        );
        
        error_log($logMessage, 3, __DIR__ . '/../logs/exception.log');
        self::logToDatabase(get_class($exception), $exception->getMessage(), $exception->getFile(), $exception->getLine());
        
        if (!isProduction()) {
            // Show detailed error in development
            echo '<div style="padding: 20px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px;">';
            echo '<h3>System Error</h3>';
            echo '<p>' . $exception->getMessage() . '</p>';
            echo '<pre>' . $exception->getTraceAsString() . '</pre>';
            echo '</div>';
        } else {
            // Show user-friendly error page
            self::showErrorPage(500);
        }
    }
    
    /**
     * Handle fatal errors
     */
    public static function handleShutdown() {
        $error = error_get_last();
        if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            self::handleError($error['type'], $error['message'], $error['file'], $error['line']);
        }
    }
    
    /**
     * Log error to database
     */
    private static function logToDatabase($type, $message, $file, $line) {
        try {
            $pdo = getDatabaseConnection();
            $userId = getCurrentUserId() ?? 0;
            
            $stmt = $pdo->prepare("INSERT INTO system_errors (error_type, message, file, line, user_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $type,
                $message,
                $file,
                $line,
                $userId
            ]);
        } catch (Exception $e) {
            // If database logging fails, log to file
            error_log("Failed to log error to database: " . $e->getMessage(), 3, __DIR__ . '/../logs/error.log');
        }
    }
    
    /**
     * Show error page
     */
    private static function showErrorPage($code) {
        http_response_code($code);
        include __DIR__ . '/../views/error/' . $code . '.php';
        exit;
    }
    
    /**
     * Get error type name
     */
    private static function getErrorType($errno) {
        $errorTypes = [
            E_ERROR => 'Fatal Error',
            E_WARNING => 'Warning',
            E_PARSE => 'Parse Error',
            E_NOTICE => 'Notice',
            E_CORE_ERROR => 'Core Error',
            E_CORE_WARNING => 'Core Warning',
            E_COMPILE_ERROR => 'Compile Error',
            E_COMPILE_WARNING => 'Compile Warning',
            E_USER_ERROR => 'User Error',
            E_USER_WARNING => 'User Warning',
            E_USER_NOTICE => 'User Notice',
            E_STRICT => 'Strict Standards',
            E_RECOVERABLE_ERROR => 'Recoverable Error',
            E_DEPRECATED => 'Deprecated',
            E_USER_DEPRECATED => 'User Deprecated',
        ];
        
        return $errorTypes[$errno] ?? 'Unknown Error';
    }
}

// Helper function to check if in production
function isProduction() {
    return $_SERVER['SERVER_NAME'] !== 'localhost' && !preg_match('/^192\.168\.\d+\.\d+$/', $_SERVER['SERVER_NAME']);
}