<?php
/**
 * Authentication Class
 * Handles user registration, login, email verification, and password reset
 */

class Auth {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDBConnection();
    }
    
    /**
     * Register a new user
     * @param string $email
     * @param string $password
     * @return array ['success' => bool, 'message' => string, 'user_id' => int|null]
     */
    public function register(string $email, string $password): array {
        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email address.', 'user_id' => null];
        }
        
        // Check if email exists
        if ($this->emailExists($email)) {
            return ['success' => false, 'message' => 'An account with this email already exists.', 'user_id' => null];
        }
        
        // Validate password strength
        $passwordValidation = $this->validatePassword($password);
        if (!$passwordValidation['valid']) {
            return ['success' => false, 'message' => $passwordValidation['message'], 'user_id' => null];
        }
        
        // Generate verification token
        $verificationToken = bin2hex(random_bytes(32));
        $verificationExpires = date('Y-m-d H:i:s', time() + TOKEN_EXPIRY);
        
        // Hash password
        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => HASH_COST]);
        
        try {
            $this->pdo->beginTransaction();
            
            // Insert user - auto-verify in development mode
            $emailVerified = (ENVIRONMENT === 'development') ? 1 : 0;
            $stmt = $this->pdo->prepare("
                INSERT INTO users (email, password_hash, email_verified, verification_token, verification_expires)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$email, $passwordHash, $emailVerified, $verificationToken, $verificationExpires]);
            $userId = $this->pdo->lastInsertId();
            
            // Create empty profile
            $stmt = $this->pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)");
            $stmt->execute([$userId]);
            
            $this->pdo->commit();
            
            // Send verification email (skip in development)
            if (ENVIRONMENT !== 'development') {
                $this->sendVerificationEmail($email, $verificationToken);
            }
            
            $message = (ENVIRONMENT === 'development') 
                ? 'Registration successful! You can now sign in.' 
                : 'Registration successful. Please check your email to verify your account.';
            
            return [
                'success' => true,
                'message' => $message,
                'user_id' => $userId
            ];
            
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log("Registration error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Registration failed. Please try again.', 'user_id' => null];
        }
    }
    
    /**
     * Login user
     * @param string $email
     * @param string $password
     * @param bool $remember
     * @return array
     */
    public function login(string $email, string $password, bool $remember = false): array {
        $stmt = $this->pdo->prepare("
            SELECT id, email, password_hash, email_verified, status
            FROM users
            WHERE email = ?
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => false, 'message' => 'Invalid email or password.'];
        }
        
        if (!password_verify($password, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Invalid email or password.'];
        }
        
        if ($user['status'] === 'banned') {
            return ['success' => false, 'message' => 'Your account has been banned.'];
        }
        
        if ($user['status'] === 'suspended') {
            return ['success' => false, 'message' => 'Your account is currently suspended.'];
        }
        
        // In development mode, skip email verification requirement
        if (!$user['email_verified'] && ENVIRONMENT !== 'development') {
            return ['success' => false, 'message' => 'Please verify your email before logging in.', 'needs_verification' => true];
        }
        
        // Update last login
        $stmt = $this->pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        // Set session
        $this->setUserSession($user['id']);
        
        return ['success' => true, 'message' => 'Login successful.', 'user_id' => $user['id']];
    }
    
    /**
     * Verify email with token
     * @param string $token
     * @return array
     */
    public function verifyEmail(string $token): array {
        $stmt = $this->pdo->prepare("
            SELECT id, verification_expires
            FROM users
            WHERE verification_token = ? AND email_verified = 0
        ");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => false, 'message' => 'Invalid or expired verification link.'];
        }
        
        if (strtotime($user['verification_expires']) < time()) {
            return ['success' => false, 'message' => 'Verification link has expired. Please request a new one.'];
        }
        
        $stmt = $this->pdo->prepare("
            UPDATE users
            SET email_verified = 1, verification_token = NULL, verification_expires = NULL
            WHERE id = ?
        ");
        $stmt->execute([$user['id']]);
        
        return ['success' => true, 'message' => 'Email verified successfully. You can now log in.'];
    }
    
    /**
     * Request password reset
     * @param string $email
     * @return array
     */
    public function requestPasswordReset(string $email): array {
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        // Always return success to prevent email enumeration
        if (!$user) {
            return ['success' => true, 'message' => 'If an account exists with this email, you will receive a password reset link.'];
        }
        
        $resetToken = bin2hex(random_bytes(32));
        $resetExpires = date('Y-m-d H:i:s', time() + TOKEN_EXPIRY);
        
        $stmt = $this->pdo->prepare("
            UPDATE users
            SET reset_token = ?, reset_expires = ?
            WHERE id = ?
        ");
        $stmt->execute([$resetToken, $resetExpires, $user['id']]);
        
        $this->sendPasswordResetEmail($email, $resetToken);
        
        return ['success' => true, 'message' => 'If an account exists with this email, you will receive a password reset link.'];
    }
    
    /**
     * Reset password with token
     * @param string $token
     * @param string $newPassword
     * @return array
     */
    public function resetPassword(string $token, string $newPassword): array {
        $stmt = $this->pdo->prepare("
            SELECT id, reset_expires
            FROM users
            WHERE reset_token = ?
        ");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => false, 'message' => 'Invalid or expired reset link.'];
        }
        
        if (strtotime($user['reset_expires']) < time()) {
            return ['success' => false, 'message' => 'Reset link has expired. Please request a new one.'];
        }
        
        $passwordValidation = $this->validatePassword($newPassword);
        if (!$passwordValidation['valid']) {
            return ['success' => false, 'message' => $passwordValidation['message']];
        }
        
        $passwordHash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => HASH_COST]);
        
        $stmt = $this->pdo->prepare("
            UPDATE users
            SET password_hash = ?, reset_token = NULL, reset_expires = NULL
            WHERE id = ?
        ");
        $stmt->execute([$passwordHash, $user['id']]);
        
        return ['success' => true, 'message' => 'Password reset successful. You can now log in with your new password.'];
    }
    
    /**
     * Resend verification email
     * @param string $email
     * @return array
     */
    public function resendVerification(string $email): array {
        $stmt = $this->pdo->prepare("
            SELECT id, email_verified
            FROM users
            WHERE email = ?
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => true, 'message' => 'If an account exists, a verification email will be sent.'];
        }
        
        if ($user['email_verified']) {
            return ['success' => false, 'message' => 'This email is already verified.'];
        }
        
        $verificationToken = bin2hex(random_bytes(32));
        $verificationExpires = date('Y-m-d H:i:s', time() + TOKEN_EXPIRY);
        
        $stmt = $this->pdo->prepare("
            UPDATE users
            SET verification_token = ?, verification_expires = ?
            WHERE id = ?
        ");
        $stmt->execute([$verificationToken, $verificationExpires, $user['id']]);
        
        $this->sendVerificationEmail($email, $verificationToken);
        
        return ['success' => true, 'message' => 'Verification email sent. Please check your inbox.'];
    }
    
    /**
     * Logout user
     */
    public function logout(): void {
        $_SESSION = [];
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
    }
    
    /**
     * Check if user is logged in
     * @return bool
     */
    public function isLoggedIn(): bool {
        return isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0;
    }
    
    /**
     * Get current user ID
     * @return int|null
     */
    public function getCurrentUserId(): ?int {
        return $_SESSION['user_id'] ?? null;
    }
    
    /**
     * Get current user data
     * @return array|null
     */
    public function getCurrentUser(): ?array {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        $stmt = $this->pdo->prepare("
            SELECT u.id, u.email, u.status, u.created_at,
                   p.full_name, p.phone, p.city, p.province, p.profile_picture, p.average_rating
            FROM users u
            LEFT JOIN profiles p ON u.id = p.user_id
            WHERE u.id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch() ?: null;
    }
    
    /**
     * Set user session
     * @param int $userId
     */
    private function setUserSession(int $userId): void {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        $_SESSION['login_time'] = time();
    }
    
    /**
     * Check if email exists
     * @param string $email
     * @return bool
     */
    private function emailExists(string $email): bool {
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch() !== false;
    }
    
    /**
     * Validate password strength
     * @param string $password
     * @return array
     */
    private function validatePassword(string $password): array {
        if (strlen($password) < 8) {
            return ['valid' => false, 'message' => 'Password must be at least 8 characters long.'];
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            return ['valid' => false, 'message' => 'Password must contain at least one uppercase letter.'];
        }
        
        if (!preg_match('/[a-z]/', $password)) {
            return ['valid' => false, 'message' => 'Password must contain at least one lowercase letter.'];
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            return ['valid' => false, 'message' => 'Password must contain at least one number.'];
        }
        
        return ['valid' => true, 'message' => ''];
    }
    
    /**
     * Send verification email
     * @param string $email
     * @param string $token
     */
    private function sendVerificationEmail(string $email, string $token): void {
        $verifyUrl = SITE_URL . "/verify.php?token=" . $token;
        
        $subject = "Verify your " . SITE_NAME . " account";
        $message = "
            <html>
            <head><title>Email Verification</title></head>
            <body>
                <h2>Welcome to " . SITE_NAME . "!</h2>
                <p>Please click the link below to verify your email address:</p>
                <p><a href='{$verifyUrl}'>{$verifyUrl}</a></p>
                <p>This link will expire in 24 hours.</p>
                <p>If you didn't create an account, please ignore this email.</p>
            </body>
            </html>
        ";
        
        $this->sendEmail($email, $subject, $message);
    }
    
    /**
     * Send password reset email
     * @param string $email
     * @param string $token
     */
    private function sendPasswordResetEmail(string $email, string $token): void {
        $resetUrl = SITE_URL . "/reset-password.php?token=" . $token;
        
        $subject = "Reset your " . SITE_NAME . " password";
        $message = "
            <html>
            <head><title>Password Reset</title></head>
            <body>
                <h2>Password Reset Request</h2>
                <p>Click the link below to reset your password:</p>
                <p><a href='{$resetUrl}'>{$resetUrl}</a></p>
                <p>This link will expire in 24 hours.</p>
                <p>If you didn't request this, please ignore this email.</p>
            </body>
            </html>
        ";
        
        $this->sendEmail($email, $subject, $message);
    }
    
    /**
     * Send email (basic implementation - can be enhanced with PHPMailer)
     * @param string $to
     * @param string $subject
     * @param string $message
     * @return bool
     */
    private function sendEmail(string $to, string $subject, string $message): bool {
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=utf-8',
            'From: ' . SMTP_FROM_NAME . ' <' . SMTP_FROM . '>',
            'Reply-To: ' . SMTP_FROM,
            'X-Mailer: PHP/' . phpversion()
        ];
        
        // In development, log email instead of sending
        if (ENVIRONMENT === 'development') {
            error_log("Email to: {$to}, Subject: {$subject}");
            error_log("Message: " . strip_tags($message));
            return true;
        }
        
        return mail($to, $subject, $message, implode("\r\n", $headers));
    }
}

