<?php
// public/subscribe.php
require_once 'includes/db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);

if (!$email) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address']);
    exit;
}

// Check if already subscribed
$check = $db->prepare("SELECT id FROM newsletter_subscribers WHERE email = :email");
$check->execute([':email' => $email]);
$existing = $check->fetch();

if ($existing) {
    // Update if unsubscribed
    $update = $db->prepare("UPDATE newsletter_subscribers SET is_active = 1, unsubscribed_at = NULL WHERE email = :email");
    $update->execute([':email' => $email]);
} else {
    // Insert new subscriber
    $insert = $db->prepare("INSERT INTO newsletter_subscribers (email, ip_address) VALUES (:email, :ip)");
    $insert->execute([
        ':email' => $email,
        ':ip' => $_SERVER['REMOTE_ADDR']
    ]);
}

echo json_encode(['success' => true, 'message' => 'Successfully subscribed to newsletter']);