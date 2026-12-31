<?php
// public/booking/process-booking.php - WITH PAYMENT PROCESSING
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get and validate POST data
$room_id = isset($_POST['room_id']) ? (int)$_POST['room_id'] : 0;
$check_in = $_POST['check_in'] ?? '';
$check_out = $_POST['check_out'] ?? '';
$adults = isset($_POST['adults']) ? (int)$_POST['adults'] : 1;
$children = isset($_POST['children']) ? (int)$_POST['children'] : 0;
$guest_name = trim($_POST['guest_name'] ?? '');
$guest_email = trim($_POST['guest_email'] ?? '');
$guest_phone = trim($_POST['guest_phone'] ?? '');
$special_requests = trim($_POST['special_requests'] ?? '');
$advance_paid = isset($_POST['advance_paid']) ? floatval($_POST['advance_paid']) : 0;
$payment_method = $_POST['payment_method'] ?? '';
$total_amount = isset($_POST['total_amount']) ? floatval($_POST['total_amount']) : 0;

// Card details (if paying by card)
$card_number = $_POST['card_number'] ?? '';
$card_expiry = $_POST['card_expiry'] ?? '';
$card_cvv = $_POST['card_cvv'] ?? '';
$card_name = $_POST['card_name'] ?? '';

// Validate required fields
$errors = [];

if (!$room_id) $errors[] = "Room is required";
if (empty($check_in)) $errors[] = "Check-in date is required";
if (empty($check_out)) $errors[] = "Check-out date is required";
if (empty($guest_name)) $errors[] = "Guest name is required";
if (empty($guest_email)) $errors[] = "Email is required";
if (!filter_var($guest_email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";
if (empty($payment_method)) $errors[] = "Payment method is required";

// Validate deposit amount
$min_deposit = $total_amount * 0.20;
if ($advance_paid < $min_deposit || $advance_paid > $total_amount) {
    $errors[] = "Invalid deposit amount. Minimum deposit is $" . number_format($min_deposit, 2);
}

// Validate card details if paying by card
if ($payment_method === 'card') {
    $card_number_clean = preg_replace('/\s+/', '', $card_number);
    if (strlen($card_number_clean) < 16) {
        $errors[] = "Invalid card number";
    }
    if (!preg_match('/^\d{2}\/\d{2}$/', $card_expiry)) {
        $errors[] = "Invalid expiry date format (MM/YY)";
    }
    if (strlen($card_cvv) < 3) {
        $errors[] = "Invalid CVV";
    }
    if (empty($card_name)) {
        $errors[] = "Cardholder name is required";
    }
}

if (!empty($errors)) {
    $_SESSION['booking_errors'] = $errors;
    $_SESSION['booking_data'] = $_POST;
    header("Location: book.php?room_id=$room_id&check_in=$check_in&check_out=$check_out&guests=$adults");
    exit;
}

// Validate dates
$today = date('Y-m-d');
if ($check_in < $today) {
    $_SESSION['booking_errors'] = ["Check-in date cannot be in the past"];
    header("Location: book.php?room_id=$room_id&check_in=$check_in&check_out=$check_out&guests=$adults");
    exit;
}

if ($check_out <= $check_in) {
    $_SESSION['booking_errors'] = ["Check-out date must be after check-in date"];
    header("Location: book.php?room_id=$room_id&check_in=$check_in&check_out=$check_out&guests=$adults");
    exit;
}

// Get room details
$stmt = $db->prepare("SELECT * FROM rooms WHERE id = ? AND is_available = 1");
$stmt->execute([$room_id]);
$room = $stmt->fetch();

if (!$room) {
    $_SESSION['booking_errors'] = ["Room not found or not available"];
    header("Location: ../rooms.php");
    exit;
}

// Check if room is available for these dates
$check_query = $db->prepare("
    SELECT COUNT(*) as count FROM bookings 
    WHERE room_id = ? 
    AND booking_status IN ('confirmed', 'checked_in')
    AND (
        (check_in_date <= ? AND check_out_date > ?) OR
        (check_in_date < ? AND check_out_date >= ?) OR
        (? BETWEEN check_in_date AND check_out_date) OR
        (? BETWEEN check_in_date AND check_out_date)
    )
");
$check_query->execute([
    $room_id, 
    $check_out, $check_in,
    $check_out, $check_in,
    $check_in, $check_out
]);
$result = $check_query->fetch();

if ($result['count'] > 0) {
    $_SESSION['booking_errors'] = ["Room is not available for selected dates"];
    header("Location: availability.php?check_in=$check_in&check_out=$check_out&guests=$adults");
    exit;
}

// Calculate totals
$nights = (strtotime($check_out) - strtotime($check_in)) / (60 * 60 * 24);
$subtotal = $room['price_per_night'] * $nights;
$tax = $subtotal * 0.10;
$calculated_total = $subtotal + $tax;

// Verify total matches
if (abs($calculated_total - $total_amount) > 0.01) {
    $_SESSION['booking_errors'] = ["Total amount mismatch. Please try again."];
    header("Location: book.php?room_id=$room_id&check_in=$check_in&check_out=$check_out&guests=$adults");
    exit;
}

// Generate unique booking reference
$booking_ref = 'BK' . date('Ymd') . rand(1000, 9999);

// Get user ID if logged in
$user_id = null;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
}

// Determine payment status
$payment_status = 'pending';
if ($advance_paid >= $total_amount) {
    $payment_status = 'paid';
} else if ($advance_paid > 0) {
    $payment_status = 'partial';
}

// Save to database
try {
    $db->beginTransaction();
    
    // Insert booking
    $booking_stmt = $db->prepare("
        INSERT INTO bookings (
            booking_reference, 
            user_id, 
            guest_name, 
            guest_email, 
            guest_phone,
            room_id, 
            check_in_date, 
            check_out_date, 
            adults, 
            children,
            room_rate, 
            tax_amount, 
            total_amount, 
            advance_paid,
            payment_status,
            special_requests,
            booking_source, 
            booking_status,
            ip_address, 
            user_agent
        ) VALUES (
            ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?,
            ?, ?, ?, ?,
            ?, ?,
            ?, 'pending',
            ?, ?
        )
    ");
    
    $booking_stmt->execute([
        $booking_ref,
        $user_id,
        $guest_name,
        $guest_email,
        $guest_phone,
        $room_id,
        $check_in,
        $check_out,
        $adults,
        $children,
        $room['price_per_night'],
        $tax,
        $total_amount,
        $advance_paid,
        $payment_status,
        $special_requests,
        'website',
        $_SERVER['REMOTE_ADDR'] ?? '',
        $_SERVER['HTTP_USER_AGENT'] ?? ''
    ]);
    
    $booking_id = $db->lastInsertId();
    
    // Record payment if advance paid
    if ($advance_paid > 0) {
        $payment_ref = 'PAY' . date('Ymd') . rand(1000, 9999);
        
        // Get card last 4 digits if paying by card
        $card_last_four = '';
        $card_type = '';
        if ($payment_method === 'card') {
            $card_number_clean = preg_replace('/\s+/', '', $card_number);
            $card_last_four = substr($card_number_clean, -4);
            
            // Detect card type
            if (preg_match('/^4/', $card_number_clean)) {
                $card_type = 'Visa';
            } else if (preg_match('/^5[1-5]/', $card_number_clean)) {
                $card_type = 'MasterCard';
            } else if (preg_match('/^3[47]/', $card_number_clean)) {
                $card_type = 'American Express';
            } else if (preg_match('/^6(?:011|5)/', $card_number_clean)) {
                $card_type = 'Discover';
            } else {
                $card_type = 'Other';
            }
        }
        
        $payment_stmt = $db->prepare("
            INSERT INTO payments (
                booking_id,
                payment_reference,
                amount,
                payment_method,
                payment_status,
                card_last_four,
                card_type,
                notes,
                received_at
            ) VALUES (?, ?, ?, ?, 'completed', ?, ?, ?, NOW())
        ");
        
        $payment_notes = "Advance payment for booking $booking_ref";
        $payment_stmt->execute([
            $booking_id,
            $payment_ref,
            $advance_paid,
            $payment_method,
            $card_last_four,
            $card_type,
            $payment_notes
        ]);
    }
    
    $db->commit();
    
    // Store in session for confirmation page
    $_SESSION['last_booking'] = [
        'id' => $booking_id,
        'reference' => $booking_ref,
        'room_name' => $room['name'],
        'check_in' => $check_in,
        'check_out' => $check_out,
        'total' => $total_amount,
        'advance_paid' => $advance_paid,
        'guest_name' => $guest_name,
        'guest_email' => $guest_email
    ];
    
    // Try to send email
    try {
        require_once '../includes/mailer.php';
        $mailer = new Mailer();
        $booking_data = [
            'booking_reference' => $booking_ref,
            'guest_name' => $guest_name,
            'guest_email' => $guest_email,
            'check_in_date' => $check_in,
            'check_out_date' => $check_out,
            'total_nights' => $nights,
            'adults' => $adults,
            'total_amount' => $total_amount,
            'advance_paid' => $advance_paid,
            'special_requests' => $special_requests
        ];
        $mailer->sendBookingConfirmation($booking_data, $room);
    } catch (Exception $e) {
        error_log("Email sending failed: " . $e->getMessage());
    }
    
    // Redirect to confirmation
    header("Location: confirmation.php?ref=" . $booking_ref);
    exit;
    
} catch (Exception $e) {
    $db->rollBack();
    error_log("Booking Error: " . $e->getMessage());
    $_SESSION['booking_errors'] = ["Booking failed: " . $e->getMessage()];
    header("Location: book.php?room_id=$room_id&check_in=$check_in&check_out=$check_out&guests=$adults");
    exit;
}
?>