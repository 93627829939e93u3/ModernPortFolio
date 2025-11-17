<?php
/**
 * Authentication Class
 * Handles login, 2FA, TOTP, Email OTP
 */

// Load vendor autoload if exists (Composer dependencies)
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}
require_once __DIR__ . '/../config/config.php';

class Auth {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    /**
     * Login user
     */
    public function login($email, $password) {
        // Check if account is locked
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => false, 'message' => 'Invalid credentials'];
        }
        
        // Check if locked
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $remaining = ceil((strtotime($user['locked_until']) - time()) / 60);
            return ['success' => false, 'message' => "Account locked. Try again in {$remaining} minutes"];
        }
        
        // Verify password
        if (!password_verify($password, $user['password'])) {
            $this->incrementLoginAttempts($user['id']);
            return ['success' => false, 'message' => 'Invalid credentials'];
        }
        
        // Reset login attempts
        $this->resetLoginAttempts($user['id']);
        
        // Check if 2FA is enabled
        if ($user['totp_enabled']) {
            $_SESSION['temp_user_id'] = $user['id'];
            $_SESSION['temp_user_email'] = $user['email'];
            return ['success' => true, 'requires_2fa' => true];
        }
        
        // Login successful
        $this->createSession($user);
        $this->logAction($user['id'], 'login', 'users', $user['id']);
        
        return ['success' => true, 'requires_2fa' => false];
    }
    
    /**
     * Verify TOTP code
     */
    public function verifyTOTP($code) {
        if (!class_exists('OTPHP\TOTP')) {
            return ['success' => false, 'message' => 'TOTP library not installed'];
        }
        
        if (!isset($_SESSION['temp_user_id'])) {
            return ['success' => false, 'message' => 'Invalid session'];
        }
        
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['temp_user_id']]);
        $user = $stmt->fetch();
        
        if (!$user || !$user['totp_secret']) {
            return ['success' => false, 'message' => 'TOTP not configured'];
        }
        
        // Check if account is locked due to too many failed 2FA attempts
        if (!isset($_SESSION['totp_attempts'])) {
            $_SESSION['totp_attempts'] = 0;
            $_SESSION['totp_attempt_time'] = time();
        }
        
        // Reset attempts if more than 1 hour has passed
        if (time() - $_SESSION['totp_attempt_time'] > 3600) {
            $_SESSION['totp_attempts'] = 0;
            $_SESSION['totp_attempt_time'] = time();
        }
        
        // Check if locked (3 attempts)
        if ($_SESSION['totp_attempts'] >= 3) {
            $lockout_time = $_SESSION['totp_attempt_time'] + (6 * 3600); // 6 hours
            if (time() < $lockout_time) {
                $remaining = ceil(($lockout_time - time()) / 60);
                return ['success' => false, 'message' => "Too many failed attempts. Try again in {$remaining} minutes", 'locked' => true];
            } else {
                $_SESSION['totp_attempts'] = 0;
            }
        }
        
        $totp = \OTPHP\TOTP::create($user['totp_secret']);
        
        if ($totp->verify($code)) {
            unset($_SESSION['temp_user_id'], $_SESSION['temp_user_email'], $_SESSION['totp_attempts'], $_SESSION['totp_attempt_time']);
            $this->createSession($user);
            $this->logAction($user['id'], 'login_2fa', 'users', $user['id']);
            return ['success' => true];
        }
        
        // Increment failed attempts
        $_SESSION['totp_attempts']++;
        $remaining_attempts = 3 - $_SESSION['totp_attempts'];
        
        if ($remaining_attempts <= 0) {
            return ['success' => false, 'message' => 'Invalid code. Too many attempts. Account locked for 6 hours.', 'locked' => true];
        }
        
        return ['success' => false, 'message' => "Invalid code. {$remaining_attempts} attempts remaining"];
    }
    
    /**
     * Generate TOTP secret and QR code
     */
    public function generateTOTP($userId) {
        if (!class_exists('OTPHP\TOTP')) {
            return ['error' => 'TOTP library not installed. Run: composer install'];
        }
        
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return null;
        }
        
        $totp = \OTPHP\TOTP::create();
        $totp->setLabel($user['email']);
        $totp->setIssuer('Portfolio System');
        
        $secret = $totp->getSecret();
        
        // Save secret
        $stmt = $this->db->prepare("UPDATE users SET totp_secret = ? WHERE id = ?");
        $stmt->execute([$secret, $userId]);
        
        // Generate QR code
        $qrCodeDataUri = '';
        try {
            $qrCode = \Endroid\QrCode\QrCode::create($totp->getProvisioningUri());
            $writer = new \Endroid\QrCode\Writer\PngWriter();
            $result = $writer->write($qrCode);
            $qrCodeDataUri = $result->getDataUri();
        } catch (Exception $e) {
            // If QR code generation fails, provide a fallback
            $qrCodeDataUri = 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22200%22%3E%3Crect width=%22200%22 height=%22200%22 fill=%22white%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22 font-family=%22Arial%22 font-size=%2214%22 fill=%22black%22%3EQR Code unavailable%3C/text%3E%3C/svg%3E';
        }
        
        return [
            'secret' => $secret,
            'qr_code' => $qrCodeDataUri
        ];
    }
    
    /**
     * Enable TOTP
     */
    public function enableTOTP($userId, $code) {
        if (!class_exists('OTPHP\TOTP')) {
            return false;
        }
        
        $stmt = $this->db->prepare("SELECT totp_secret FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user || !$user['totp_secret']) {
            return false;
        }
        
        $totp = \OTPHP\TOTP::create($user['totp_secret']);
        
        if ($totp->verify($code)) {
            $stmt = $this->db->prepare("UPDATE users SET totp_enabled = 1 WHERE id = ?");
            $stmt->execute([$userId]);
            $this->logAction($userId, 'enable_2fa', 'users', $userId);
            return true;
        }
        
        return false;
    }
    
    /**
     * Disable TOTP
     */
    public function disableTOTP($userId) {
        $stmt = $this->db->prepare("UPDATE users SET totp_enabled = 0, totp_secret = NULL WHERE id = ?");
        $stmt->execute([$userId]);
        $this->logAction($userId, 'disable_2fa', 'users', $userId);
        return true;
    }
    
    /**
     * Send Email OTP
     */
    public function sendEmailOTP($email) {
        $otp = sprintf("%06d", mt_rand(1, 999999));
        $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        
        $stmt = $this->db->prepare("UPDATE users SET email_otp = ?, email_otp_expiry = ? WHERE email = ?");
        $stmt->execute([$otp, $expiry, $email]);
        
        // Send email
        $emailService = new Email();
        $subject = 'Your Login OTP';
        $message = "Your OTP is: <strong>{$otp}</strong><br>Valid for 10 minutes.";
        
        return $emailService->send($email, $subject, $message);
    }
    
    /**
     * Verify Email OTP
     */
    public function verifyEmailOTP($email, $otp) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ? AND email_otp = ?");
        $stmt->execute([$email, $otp]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => false, 'message' => 'Invalid OTP'];
        }
        
        if (strtotime($user['email_otp_expiry']) < time()) {
            return ['success' => false, 'message' => 'OTP expired'];
        }
        
        // Clear OTP
        $stmt = $this->db->prepare("UPDATE users SET email_otp = NULL, email_otp_expiry = NULL WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        $this->createSession($user);
        $this->logAction($user['id'], 'login_email_otp', 'users', $user['id']);
        
        return ['success' => true];
    }
    
    /**
     * Create session
     */
    private function createSession($user) {
        $_SESSION['admin_id'] = $user['id'];
        $_SESSION['admin_email'] = $user['email'];
        $_SESSION['admin_name'] = $user['name'];
        
        // Update last login
        $stmt = $this->db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
    }
    
    /**
     * Logout
     */
    public function logout() {
        session_destroy();
        return true;
    }
    
    /**
     * Increment login attempts
     */
    private function incrementLoginAttempts($userId) {
        $stmt = $this->db->prepare("UPDATE users SET login_attempts = login_attempts + 1 WHERE id = ?");
        $stmt->execute([$userId]);
        
        // Check if should lock
        $stmt = $this->db->prepare("SELECT login_attempts FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if ($user['login_attempts'] >= MAX_LOGIN_ATTEMPTS) {
            $lockUntil = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            $stmt = $this->db->prepare("UPDATE users SET locked_until = ? WHERE id = ?");
            $stmt->execute([$lockUntil, $userId]);
        }
    }
    
    /**
     * Reset login attempts
     */
    private function resetLoginAttempts($userId) {
        $stmt = $this->db->prepare("UPDATE users SET login_attempts = 0, locked_until = NULL WHERE id = ?");
        $stmt->execute([$userId]);
    }
    
    /**
     * Log action
     */
    private function logAction($userId, $action, $table, $recordId, $oldValues = null, $newValues = null) {
        $stmt = $this->db->prepare("
            INSERT INTO admin_logs (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $userId,
            $action,
            $table,
            $recordId,
            $oldValues ? json_encode($oldValues) : null,
            $newValues ? json_encode($newValues) : null,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    }
    
    /**
     * Change password
     */
    public function changePassword($userId, $oldPassword, $newPassword) {
        $stmt = $this->db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!password_verify($oldPassword, $user['password'])) {
            return ['success' => false, 'message' => 'Current password is incorrect'];
        }
        
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashedPassword, $userId]);
        
        $this->logAction($userId, 'change_password', 'users', $userId);
        
        return ['success' => true, 'message' => 'Password changed successfully'];
    }
}
