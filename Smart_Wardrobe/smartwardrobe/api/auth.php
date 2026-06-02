<?php
/**
 * SmartWardrobe AI - Auth API
 * Handles authentication AJAX requests
 * 
 * @package SmartWardrobe
 * @version 1.0.0
 */

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$auth = new Auth();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'register':
        handleRegister($auth);
        break;
        
    case 'login':
        handleLogin($auth);
        break;
        
    case 'logout':
        handleLogout($auth);
        break;
        
    case 'check':
        handleCheck($auth);
        break;
        
    case 'update_profile':
        handleUpdateProfile($auth);
        break;
        
    case 'change_password':
        handleChangePassword($auth);
        break;
        
    case 'forgot_password':
        handleForgotPassword($auth);
        break;
        
    case 'reset_password':
        handleResetPassword($auth);
        break;
        
    default:
        jsonResponse(false, 'Invalid action', null, 400);
}

/**
 * Handle registration
 */
function handleRegister($auth) {
    verifyCsrf();
    
    $data = [
        'username' => $_POST['username'] ?? '',
        'email' => $_POST['email'] ?? '',
        'password' => $_POST['password'] ?? '',
        'first_name' => $_POST['first_name'] ?? '',
        'last_name' => $_POST['last_name'] ?? '',
        'gender' => $_POST['gender'] ?? 'other',
        'birth_date' => $_POST['birth_date'] ?? null
    ];
    
    $result = $auth->register($data);
    
    if ($result['success']) {
        jsonResponse(true, 'Registration successful! Welcome to SmartWardrobe AI.', [
            'user' => $auth->getSafeUser(),
            'redirect' => APP_URL . '/pages/dashboard.php'
        ]);
    } else {
        jsonResponse(false, $result['error'], null, 400);
    }
}

/**
 * Handle login
 */
function handleLogin($auth) {
    verifyCsrf();
    
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($username) || empty($password)) {
        jsonResponse(false, 'Username and password are required', null, 400);
    }
    
    $result = $auth->login($username, $password, $remember);
    
    if ($result['success']) {
        jsonResponse(true, 'Login successful! Redirecting...', [
            'user' => $result['user'],
            'redirect' => APP_URL . '/pages/dashboard.php'
        ]);
    } else {
        jsonResponse(false, $result['error'], null, 401);
    }
}

/**
 * Handle logout
 */
function handleLogout($auth) {
    $auth->logout();
    jsonResponse(true, 'Logged out successfully', ['redirect' => APP_URL . '/index.php']);
}

/**
 * Check auth status
 */
function handleCheck($auth) {
    if ($auth->isLoggedIn()) {
        jsonResponse(true, 'Authenticated', ['user' => $auth->getSafeUser()]);
    } else {
        jsonResponse(false, 'Not authenticated', null, 401);
    }
}

/**
 * Handle profile update
 */
function handleUpdateProfile($auth) {
    verifyCsrf();
    
    if (!$auth->isLoggedIn()) {
        jsonResponse(false, 'Not authenticated', null, 401);
    }
    
    $data = [
        'first_name' => $_POST['first_name'] ?? '',
        'last_name' => $_POST['last_name'] ?? '',
        'gender' => $_POST['gender'] ?? 'other',
        'birth_date' => $_POST['birth_date'] ?? null,
        'bio' => $_POST['bio'] ?? '',
        'style_preference' => $_POST['style_preference'] ?? ''
    ];
    
    // Handle profile picture upload
    if (!empty($_FILES['profile_pic'])) {
        $upload = uploadImage($_FILES['profile_pic'], 'profiles');
        if ($upload['success']) {
            $auth->updateProfilePicture($upload['path']);
        }
    }
    
    $result = $auth->updateProfile($data);
    
    if ($result['success']) {
        jsonResponse(true, 'Profile updated successfully', ['user' => $result['user']]);
    } else {
        jsonResponse(false, $result['error'], null, 400);
    }
}

/**
 * Handle password change
 */
function handleChangePassword($auth) {
    verifyCsrf();
    
    if (!$auth->isLoggedIn()) {
        jsonResponse(false, 'Not authenticated', null, 401);
    }
    
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    
    $result = $auth->changePassword($currentPassword, $newPassword);
    
    if ($result['success']) {
        jsonResponse(true, $result['message']);
    } else {
        jsonResponse(false, $result['error'], null, 400);
    }
}

/**
 * Handle forgot password
 */
function handleForgotPassword($auth) {
    verifyCsrf();
    
    $email = $_POST['email'] ?? '';
    
    if (empty($email)) {
        jsonResponse(false, 'Email is required', null, 400);
    }
    
    $result = $auth->requestPasswordReset($email);
    jsonResponse(true, $result['message'], ['debug' => $result['debug_token'] ?? null]);
}

/**
 * Handle password reset
 */
function handleResetPassword($auth) {
    verifyCsrf();
    
    $token = $_POST['token'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    
    $result = $auth->resetPassword($token, $newPassword);
    
    if ($result['success']) {
        jsonResponse(true, $result['message'], ['redirect' => APP_URL . '/index.php']);
    } else {
        jsonResponse(false, $result['error'], null, 400);
    }
}
