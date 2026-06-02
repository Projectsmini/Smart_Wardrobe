<?php
require_once __DIR__ . '/includes/config.php';

$db = Database::getInstance();
$new_hash = '$2y$12$rAq5CSY0Ia7mFZiu4Zjexul8ZOEKdqd52qRXYF4DQoYzrVcO3UaNy';

// Update the demo user password
$db->update('users', ['password' => $new_hash], 'username = ?', ['demo_user']);

echo "✓ Password updated successfully!\n";

// Verify it works
$user = $db->query("SELECT * FROM users WHERE username = ?", ['demo_user'])->fetch();
echo "Verifying password: " . (password_verify('password123', $user['password']) ? '✓ SUCCESS' : '✗ FAILED') . "\n";
?>
