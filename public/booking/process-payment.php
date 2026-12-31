<?php
// public/booking/process-payment.php - ULTRA SIMPLE VERSION
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['cart_id'])) {
    $_SESSION['cart_id'] = session_id() . '_' . uniqid();
    header("Location: cart.php");
    exit;
}
$cart_id = $_SESSION['cart_id'];

$stmt = $db->prepare("SELECT * FROM booking_cart WHERE session_id = ?");
$stmt->execute([$cart_id]);
$cart_items = $stmt->fetchAll();

if (empty($cart_items)) {
    header("Location: cart.php");
    exit;
}

// Get POST data
$guest_name = trim($_POST['guest_name'] ?? '');
$guest_email = trim($_POST['guest_email'] ?? '');
$guest_phone = trim($_POST['guest_phone'] ?? '');
$payment_amount = floatval($_POST['payment_amount'] ?? 0);
$payment_method = $_POST['payment_method'] ?? '';

// Calculate totals
$cart_total = 0;
foreach ($cart_items as $item) {
    $cart_total += $item['subtotal'];
}
$tax = $cart_total * 0.10;
$grand_total = $cart_total + $tax;

// Validate
$errors = [];
if (empty($guest_name)) $errors[] = "Guest name is required";
if (empty($guest_email)) $errors[] = "Email is required";
if (!filter_var($guest_email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";
if (empty($guest_phone)) $errors[] = "Phone number is required";

if (!empty($errors)) {
    $_SESSION['checkout_errors'] = $errors;
    $_SESSION['checkout_data'] = $_POST;
    header("Location: checkout.php");
    exit;
}

// Check availability
foreach ($cart_items as $item) {
    $check_query = $db->prepare("
        SELECT COUNT(*) as count FROM bookings b
        JOIN booking_items bi ON b.id = bi.booking_id
        WHERE bi.room_id = ? AND b.booking_status IN ('confirmed', 'checked_in')
    ");
    $check_query->execute([$item['room_id']]);
    $result = $check_query->fetch();
    
    if ($result['count'] > 0) {
        $_SESSION['checkout_errors'] = ["Sorry, a room is no longer available"];
        header("Location: cart.php");
        exit;
    }
}

$booking_ref = 'BK' . date('Ymd') . rand(1000, 9999);
$user_id = $_SESSION['user_id'] ?? null;
$first_item = $cart_items[0];

try {
    $db->beginTransaction();
    
    // SIMPLE INSERT - ONLY BASIC COLUMNS
    $booking_stmt = $db->prepare("
        INSERT INTO bookings (
            booking_reference, 
            guest_name, 
            guest_email, 
            guest_phone,
            room_id,
            check_in_date, 
            check_out_date, 
            total_amount,
            booking_status,
            created_at
        ) VALUES (
            ?, ?, ?, ?,
            ?, ?, ?, ?,
            'confirmed',
            NOW()
        )
    ");
    
    $booking_stmt->execute([
        $booking_ref,
        $guest_name,
        $guest_email,
        $guest_phone,
        $first_item['room_id'],
        $first_item['check_in_date'],
        $first_item['check_out_date'],
        $grand_total
    ]);
    
    $booking_id = $db->lastInsertId();
    
    // Insert booking items
    foreach ($cart_items as $item) {
        $item_stmt = $db->prepare("
            INSERT INTO booking_items (
                booking_id, room_id, room_rate, nights, subtotal
            ) VALUES (?, ?, ?, ?, ?)
        ");
        $item_stmt->execute([
            $booking_id,
            $item['room_id'],
            $item['price_per_night'],
            $item['nights'],
            $item['subtotal']
        ]);
    }
    
    // Record payment
    if ($payment_amount > 0) {
        $payment_ref = 'PAY' . date('Ymd') . rand(1000, 9999);
        $payment_stmt = $db->prepare("
            INSERT INTO payments (
                booking_id, payment_reference, amount, payment_method
            ) VALUES (?, ?, ?, ?)
        ");
        $payment_stmt->execute([$booking_id, $payment_ref, $payment_amount, $payment_method]);
    }
    
    // Clear cart
    $db->prepare("DELETE FROM booking_cart WHERE session_id = ?")->execute([$cart_id]);
    
    $db->commit();
    
    $_SESSION['last_booking'] = [
        'id' => $booking_id,
        'reference' => $booking_ref,
        'guest_name' => $guest_name,
        'guest_email' => $guest_email,
        'total' => $grand_total,
        'paid' => $payment_amount
    ];
    
    header("Location: payment-success.php?ref=" . $booking_ref);
    exit;
    
} catch (Exception $e) {
    $db->rollBack();
    error_log("Payment Error: " . $e->getMessage());
    $_SESSION['checkout_errors'] = ["Payment failed: " . $e->getMessage()];
    header("Location: checkout.php");
    exit;
}
?>