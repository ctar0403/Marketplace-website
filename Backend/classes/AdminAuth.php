<?php
/**
 * Admin Authentication Class
 * Handles admin login and session management
 */

class AdminAuth {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDBConnection();
    }
    
    /**
     * Admin login
     * @param string $username
     * @param string $password
     * @return array
     */
    public function login(string $username, string $password): array {
        $stmt = $this->pdo->prepare("
            SELECT id, username, email, password_hash, full_name, role, is_active
            FROM admin_users
            WHERE username = ? OR email = ?
        ");
        $stmt->execute([$username, $username]);
        $admin = $stmt->fetch();
        
        if (!$admin) {
            return ['success' => false, 'message' => 'Invalid credentials.'];
        }
        
        if (!password_verify($password, $admin['password_hash'])) {
            return ['success' => false, 'message' => 'Invalid credentials.'];
        }
        
        if (!$admin['is_active']) {
            return ['success' => false, 'message' => 'This admin account is disabled.'];
        }
        
        // Update last login
        $stmt = $this->pdo->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$admin['id']]);
        
        // Set session
        $this->setAdminSession($admin);
        
        return ['success' => true, 'message' => 'Login successful.', 'admin_id' => $admin['id']];
    }
    
    /**
     * Logout admin
     */
    public function logout(): void {
        unset($_SESSION['admin_id']);
        unset($_SESSION['admin_role']);
        unset($_SESSION['admin_username']);
    }
    
    /**
     * Check if admin is logged in
     * @return bool
     */
    public function isLoggedIn(): bool {
        return isset($_SESSION['admin_id']) && $_SESSION['admin_id'] > 0;
    }
    
    /**
     * Get current admin ID
     * @return int|null
     */
    public function getCurrentAdminId(): ?int {
        return $_SESSION['admin_id'] ?? null;
    }
    
    /**
     * Get current admin role
     * @return string|null
     */
    public function getCurrentAdminRole(): ?string {
        return $_SESSION['admin_role'] ?? null;
    }
    
    /**
     * Check if current admin has specific role
     * @param string|array $roles
     * @return bool
     */
    public function hasRole($roles): bool {
        if (!$this->isLoggedIn()) {
            return false;
        }
        
        $currentRole = $this->getCurrentAdminRole();
        
        if (is_string($roles)) {
            $roles = [$roles];
        }
        
        // Super admin has access to everything
        if ($currentRole === 'super_admin') {
            return true;
        }
        
        return in_array($currentRole, $roles);
    }
    
    /**
     * Get current admin data
     * @return array|null
     */
    public function getCurrentAdmin(): ?array {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        $stmt = $this->pdo->prepare("
            SELECT id, username, email, full_name, role, last_login
            FROM admin_users
            WHERE id = ?
        ");
        $stmt->execute([$_SESSION['admin_id']]);
        return $stmt->fetch() ?: null;
    }
    
    /**
     * Change admin password
     * @param int $adminId
     * @param string $currentPassword
     * @param string $newPassword
     * @return array
     */
    public function changePassword(int $adminId, string $currentPassword, string $newPassword): array {
        $stmt = $this->pdo->prepare("SELECT password_hash FROM admin_users WHERE id = ?");
        $stmt->execute([$adminId]);
        $admin = $stmt->fetch();
        
        if (!$admin) {
            return ['success' => false, 'message' => 'Admin not found.'];
        }
        
        if (!password_verify($currentPassword, $admin['password_hash'])) {
            return ['success' => false, 'message' => 'Current password is incorrect.'];
        }
        
        if (strlen($newPassword) < 8) {
            return ['success' => false, 'message' => 'New password must be at least 8 characters.'];
        }
        
        $passwordHash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => HASH_COST]);
        
        $stmt = $this->pdo->prepare("UPDATE admin_users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$passwordHash, $adminId]);
        
        return ['success' => true, 'message' => 'Password changed successfully.'];
    }
    
    /**
     * Set admin session
     * @param array $admin
     */
    private function setAdminSession(array $admin): void {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_role'] = $admin['role'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_login_time'] = time();
    }
}

