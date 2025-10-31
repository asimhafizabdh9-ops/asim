<?php
function isAuthenticated() {
    return isset($_SESSION['user_id']);
}

function requireAuth() {
    if (!isAuthenticated()) {
        $target = $_SERVER['REQUEST_URI'] ?? '';
        if (!$target) {
            $target = 'dashboard.php';
        }
        $encoded = urlencode($target);
        http_response_code(401);
        header('Location: login.php?redirect=' . $encoded);
        exit;
    }
}

function requireAdmin($pdo) {
    requireAuth();
    
    if (!is_admin($_SESSION['user_id'], $pdo)) {
        http_response_code(403);
        die('بدون صلاحيات');
    }
}

function is_admin($user_id, $pdo) {
    $stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ? AND is_admin = TRUE");
    $stmt->execute([$user_id]);
    return (bool) $stmt->fetch();
}

function sanitizeInput($input) {
    if (is_array($input)) {
        return array_map('sanitizeInput', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePhone($phone) {
    return preg_match('/^[+]?[(]?[0-9]{3}[)]?[-\s.]?[0-9]{3}[-\s.]?[0-9]{4,6}$/', $phone);
}

function validatePassword($password) {
    if (strlen($password) < 8) {
        return false;
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        return false;
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        return false;
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        return false;
    }
    
    return true;
}

function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    if (empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function rateLimit($key, $max_attempts = 5, $window = 60) {
    $cache_key = "ratelimit_" . $key;
    
    if (!isset($_SESSION[$cache_key])) {
        $_SESSION[$cache_key] = ['attempts' => 0, 'reset_at' => time() + $window];
    }
    
    $limit = $_SESSION[$cache_key];
    
    if (time() > $limit['reset_at']) {
        $_SESSION[$cache_key] = ['attempts' => 0, 'reset_at' => time() + $window];
        return true;
    }
    
    if ($limit['attempts'] >= $max_attempts) {
        return false;
    }
    
    $_SESSION[$cache_key]['attempts']++;
    return true;
}

function logSecurityEvent($pdo, $user_id, $event_type, $details = []) {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $stmt = $pdo->prepare("
            INSERT INTO audit_logs (user_id, action, entity_type, new_values, ip_address, user_agent)
            VALUES (?, ?, 'security', ?, ?, ?)
        ");
        
        $stmt->execute([
            $user_id,
            $event_type,
            json_encode($details),
            $ip,
            $user_agent
        ]);
    } catch (Exception $e) {
        error_log("خطأ في تسجيل حدث الأمان: " . $e->getMessage());
    }
}

function checkIPBlacklist($pdo, $ip) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM audit_logs 
        WHERE ip_address = ? AND action = 'failed_login' 
        AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ");
    $stmt->execute([$ip]);
    $result = $stmt->fetch();
    
    return $result['count'] > 10;
}

function encryptSensitiveData($data, $key = null) {
    require_once __DIR__ . '/classes/Encryption.php';
    $encryptor = new Encryption($key);
    return $encryptor->encryptSensitiveData($data);
}

function decryptSensitiveData($encrypted_data, $key = null) {
    require_once __DIR__ . '/classes/Encryption.php';
    $encryptor = new Encryption($key);
    return $encryptor->decryptSensitiveData($encrypted_data);
}

function validateAmount($amount, $min = 0, $max = PHP_FLOAT_MAX) {
    if (!is_numeric($amount)) {
        return false;
    }
    
    $amount = floatval($amount);
    
    if ($amount < $min || $amount > $max) {
        return false;
    }
    
    if ($amount <= 0) {
        return false;
    }
    
    return true;
}

function validateCoinSymbol($symbol) {
    return preg_match('/^[A-Z]{1,10}$/', $symbol);
}

function maskEmail($email) {
    list($name, $domain) = explode('@', $email);
    $name = substr($name, 0, 2) . str_repeat('*', strlen($name) - 2);
    return $name . '@' . $domain;
}

function maskWalletAddress($address) {
    if (strlen($address) < 10) {
        return $address;
    }
    return substr($address, 0, 6) . '...' . substr($address, -4);
}
?>
