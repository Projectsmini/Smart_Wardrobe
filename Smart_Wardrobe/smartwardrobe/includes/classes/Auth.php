<?php
/**
 * SmartWardrobe AI - Authentication Class
 * Handles user registration, login, logout, and session management
 * 
 * @package SmartWardrobe
 * @version 1.0.0
 */

class Auth {
    private $db;
    private $user = null;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->checkSession();
    }
    
    /**
     * Check and restore session
     */
    private function checkSession() {
        if (isset($_SESSION['user_id'])) {
            $user = $this->db->query(
                "SELECT * FROM users WHERE user_id = ? AND is_active = 1",
                [$_SESSION['user_id']]
            )->fetch();
            
            if ($user) {
                $this->user = $user;
            } else {
                $this->logout();
            }
        }
    }
    
    /**
     * Register new user
     */
    public function register($data) {
        // Validate required fields
        $required = ['username', 'email', 'password'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'error' => "Field '{$field}' is required"];
            }
        }
        
        // Validate email
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Invalid email address'];
        }
        
        // Validate username
        if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $data['username'])) {
            return ['success' => false, 'error' => 'Username must be 3-50 characters, letters, numbers, and underscores only'];
        }
        
        // Validate password
        if (strlen($data['password']) < 6) {
            return ['success' => false, 'error' => 'Password must be at least 6 characters'];
        }
        
        // Check if username exists
        if ($this->db->exists('users', 'username = ?', [$data['username']])) {
            return ['success' => false, 'error' => 'Username already taken'];
        }
        
        // Check if email exists
        if ($this->db->exists('users', 'email = ?', [$data['email']])) {
            return ['success' => false, 'error' => 'Email already registered'];
        }
        
        // Hash password
        $hashedPassword = password_hash($data['password'], HASH_ALGO, ['cost' => HASH_COST]);
        
        // Insert user
        $userId = $this->db->insert('users', [
            'username' => sanitize($data['username']),
            'email' => sanitize($data['email']),
            'password' => $hashedPassword,
            'first_name' => sanitize($data['first_name'] ?? ''),
            'last_name' => sanitize($data['last_name'] ?? ''),
            'gender' => $data['gender'] ?? 'other',
            'birth_date' => $data['birth_date'] ?? null,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        if ($userId) {
            // Auto-login after registration
            $this->loginById($userId);
            return ['success' => true, 'user_id' => $userId];
        }
        
        return ['success' => false, 'error' => 'Registration failed. Please try again.'];
    }
    
    /**
     * Login user
     */
    public function login($username, $password, $remember = false) {
        // Find user by username or email
        $user = $this->db->query(
            "SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1",
            [$username, $username]
        )->fetch();
        
        if (!$user) {
            return ['success' => false, 'error' => 'Invalid username or password'];
        }
        
        // Verify password
        if (!password_verify($password, $user['password'])) {
            return ['success' => false, 'error' => 'Invalid username or password'];
        }
        
        // Login successful
        $this->loginById($user['user_id']);
        
        // Update last login
        $this->db->update('users', ['last_login' => date('Y-m-d H:i:s')], 'user_id = ?', [$user['user_id']]);
        
        return ['success' => true, 'user' => $this->getSafeUser()];
    }
    
    /**
     * Login by ID
     */
    private function loginById($userId) {
        $_SESSION['user_id'] = $userId;
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
        
        $this->user = $this->db->findById('users', $userId, 'user_id');
    }
    
    /**
     * Logout user
     */
    public function logout() {
        $this->user = null;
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
     */
    public function isLoggedIn() {
        return $this->user !== null;
    }
    
    /**
     * Get current user
     */
    public function getUser() {
        return $this->user;
    }
    
    /**
     * Get safe user data (without password)
     */
    public function getSafeUser() {
        if (!$this->user) return null;
        
        $safeUser = $this->user;
        unset($safeUser['password']);
        unset($safeUser['reset_token']);
        unset($safeUser['reset_token_expires']);
        
        return $safeUser;
    }
    
    /**
     * Get user ID
     */
    public function getUserId() {
        return $this->user ? $this->user['user_id'] : null;
    }
    
    /**
     * Update user profile
     */
    public function updateProfile($data) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'error' => 'Not logged in'];
        }
        
        $allowedFields = ['first_name', 'last_name', 'gender', 'birth_date', 'bio', 'style_preference'];
        $updateData = [];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = sanitize($data[$field]);
            }
        }
        
        if (!empty($updateData)) {
            $this->db->update('users', $updateData, 'user_id = ?', [$this->getUserId()]);
            $this->user = $this->db->findById('users', $this->getUserId(), 'user_id');
        }
        
        return ['success' => true, 'user' => $this->getSafeUser()];
    }
    
    /**
     * Change password
     */
    public function changePassword($currentPassword, $newPassword) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'error' => 'Not logged in'];
        }
        
        if (!password_verify($currentPassword, $this->user['password'])) {
            return ['success' => false, 'error' => 'Current password is incorrect'];
        }
        
        if (strlen($newPassword) < 6) {
            return ['success' => false, 'error' => 'New password must be at least 6 characters'];
        }
        
        $hashedPassword = password_hash($newPassword, HASH_ALGO, ['cost' => HASH_COST]);
        
        $this->db->update('users', ['password' => $hashedPassword], 'user_id = ?', [$this->getUserId()]);
        
        return ['success' => true, 'message' => 'Password changed successfully'];
    }
    
    /**
     * Request password reset
     */
    public function requestPasswordReset($email) {
        $user = $this->db->query("SELECT * FROM users WHERE email = ?", [$email])->fetch();
        
        if (!$user) {
            // Don't reveal if email exists or not
            return ['success' => true, 'message' => 'If the email exists, a reset link has been sent'];
        }
        
        $token = generateToken(32);
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $this->db->update('users', [
            'reset_token' => $token,
            'reset_token_expires' => $expires
        ], 'user_id = ?', [$user['user_id']]);
        
        // In production, send email with reset link
        // For demo, return token
        return [
            'success' => true,
            'message' => 'If the email exists, a reset link has been sent',
            'debug_token' => APP_DEBUG ? $token : null
        ];
    }
    
    /**
     * Reset password with token
     */
    public function resetPassword($token, $newPassword) {
        $user = $this->db->query(
            "SELECT * FROM users WHERE reset_token = ? AND reset_token_expires > NOW()",
            [$token]
        )->fetch();
        
        if (!$user) {
            return ['success' => false, 'error' => 'Invalid or expired reset token'];
        }
        
        if (strlen($newPassword) < 6) {
            return ['success' => false, 'error' => 'Password must be at least 6 characters'];
        }
        
        $hashedPassword = password_hash($newPassword, HASH_ALGO, ['cost' => HASH_COST]);
        
        $this->db->update('users', [
            'password' => $hashedPassword,
            'reset_token' => null,
            'reset_token_expires' => null
        ], 'user_id = ?', [$user['user_id']]);
        
        return ['success' => true, 'message' => 'Password reset successfully'];
    }
    
    /**
     * Update profile picture
     */
    public function updateProfilePicture($imagePath) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'error' => 'Not logged in'];
        }
        
        $this->db->update('users', ['profile_pic_url' => $imagePath], 'user_id = ?', [$this->getUserId()]);
        $this->user['profile_pic_url'] = $imagePath;
        
        return ['success' => true, 'image_url' => $imagePath];
    }
    
    /**
     * Require login (redirect if not logged in)
     */
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                jsonResponse(false, 'Authentication required', null, 401);
            } else {
                header('Location: ' . APP_URL . '/index.php');
                exit;
            }
        }
    }
}
