<?php
// create_admin.php
require_once '../public/includes/db_connect.php';

$email = 'admin@hotel.com';
$password = 'Admin@123';
$hash = password_hash($password, PASSWORD_DEFAULT);

// Check if user exists
$check = $db->prepare("SELECT id FROM users WHERE email = ?");
$check->execute([$email]);
$user = $check->fetch();

if ($user) {
    // Update existing user
    $update = $db->prepare("UPDATE users SET password_hash = ?, role_id = 1 WHERE email = ?");
    $update->execute([$hash, $email]);
    echo "✅ Updated admin password for $email<br>";
} else {
    // Insert new admin
    $insert = $db->prepare("INSERT INTO users (username, email, password_hash, first_name, last_name, role_id, branch_id, is_active) VALUES (?, ?, ?, ?, ?, 1, 1, 1)");
    $insert->execute(['admin', $email, $hash, 'Super', 'Admin']);
    echo "✅ Created new admin: $email<br>";
}

echo "Password: $password<br>";
echo "Hash: $hash<br>";
echo "<a href='admin/login.php'>Go to Admin Login</a>";
?>