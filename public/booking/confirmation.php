<?php
// public/booking/confirmation.php
$page_title = 'Booking Confirmed';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

$ref = $_GET['ref'] ?? '';

if (empty($ref)) {
    header('Location: ../index.php');
    exit;
}

// Get booking details
$stmt = $db->prepare("
    SELECT b.*, r.name as room_name, r.featured_image 
    FROM bookings b 
    JOIN rooms r ON b.room_id = r.id 
    WHERE b.booking_reference = ?
");
$stmt->execute([$ref]);
$booking = $stmt->fetch();

if (!$booking) {
    // Check if we have it in session
    if (isset($_SESSION['last_booking']) && $_SESSION['last_booking']['reference'] == $ref) {
        $booking = $_SESSION['last_booking'];
        $booking['room_name'] = $booking['room_name'] ?? 'Selected Room';
        $booking['featured_image'] = 'room1.jpg'; // Default image
    } else {
        header('Location: ../index.php');
        exit;
    }
}

include '../includes/header.php';
?>

<div class="back_re">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="title">
                    <h2>Booking Confirmed!</h2>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 50px 0;">
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <!-- Success Message -->
            <div style="background: #d4edda; color: #155724; padding: 30px; border-radius: 10px; text-align: center; margin-bottom: 30px;">
                <div style="font-size: 64px; margin-bottom: 20px;">✅</div>
                <h2 style="margin-bottom: 15px;">Thank You for Your Booking!</h2>
                <p style="font-size: 18px;">Your booking reference is: <strong><?php echo $booking['booking_reference']; ?></strong></p>
                <p>A confirmation email has been sent to <?php echo htmlspecialchars($booking['guest_email']); ?></p>
            </div>
            
            <!-- Booking Details -->
            <div style="background: white; border-radius: 10px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                <h3 style="margin-bottom: 20px;">Booking Details</h3>
                
                <div class="row">
                    <div class="col-md-4 text-center">
                        <img src="../assets/images/<?php echo $booking['featured_image'] ?? 'room1.jpg'; ?>" 
                             style="width: 100%; border-radius: 10px; margin-bottom: 15px;">
                    </div>
                    <div class="col-md-8">
                        <h4 style="color: #fe0000; margin-bottom: 15px;"><?php echo htmlspecialchars($booking['room_name']); ?></h4>
                        
                        <table style="width: 100%;">
                            <tr>
                                <td style="padding: 8px 0;"><strong>Check In:</strong></td>
                                <td><?php echo date('F d, Y', strtotime($booking['check_in_date'])); ?></td>
                            </tr>
                            <tr>
                                <td style="padding: 8px 0;"><strong>Check Out:</strong></td>
                                <td><?php echo date('F d, Y', strtotime($booking['check_out_date'])); ?></td>
                            </tr>
                            <tr>
                                <td style="padding: 8px 0;"><strong>Nights:</strong></td>
                                <td><?php 
                                    $nights = (strtotime($booking['check_out_date']) - strtotime($booking['check_in_date'])) / (60*60*24);
                                    echo $nights; 
                                ?></td>
                            </tr>
                            <tr>
                                <td style="padding: 8px 0;"><strong>Guests:</strong></td>
                                <td><?php echo $booking['adults'] ?? 1; ?> Adults, <?php echo $booking['children'] ?? 0; ?> Children</td>
                            </tr>
                            <tr>
                                <td style="padding: 8px 0;"><strong>Total Amount:</strong></td>
                                <td><strong style="color: #fe0000;">$<?php echo number_format($booking['total_amount'], 2); ?></strong></td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee;">
                    <h4 style="margin-bottom: 15px;">Guest Information</h4>
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($booking['guest_name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($booking['guest_email']); ?></p>
                    <?php if (!empty($booking['guest_phone'])): ?>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($booking['guest_phone']); ?></p>
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($booking['special_requests'])): ?>
                <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
                    <h4 style="margin-bottom: 15px;">Special Requests</h4>
                    <p><?php echo nl2br(htmlspecialchars($booking['special_requests'])); ?></p>
                </div>
                <?php endif; ?>
                
                <div style="margin-top: 30px; text-align: center;">
                    <a href="../index.php" style="background: #fe0000; color: white; padding: 12px 30px; border-radius: 5px; text-decoration: none; display: inline-block; margin-right: 10px;">
                        Return to Home
                    </a>
                    <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="../my-bookings.php" style="background: #333; color: white; padding: 12px 30px; border-radius: 5px; text-decoration: none; display: inline-block;">
                        View My Bookings
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add this after the guest information section -->
<?php if ($booking['advance_paid'] > 0): ?>
<div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
    <h4 style="margin-bottom: 15px;">Payment Information</h4>
    <div class="row">
        <div class="col-md-6">
            <p><strong>Amount Paid:</strong> $<?php echo number_format($booking['advance_paid'], 2); ?></p>
            <p><strong>Payment Status:</strong> 
                <span style="background: <?php 
                    echo $booking['advance_paid'] >= $booking['total_amount'] ? '#d4edda' : '#fff3cd'; 
                ?>; color: <?php 
                    echo $booking['advance_paid'] >= $booking['total_amount'] ? '#155724' : '#856404'; 
                ?>; padding: 3px 10px; border-radius: 20px;">
                    <?php echo $booking['advance_paid'] >= $booking['total_amount'] ? 'Fully Paid' : 'Partial Payment'; ?>
                </span>
            </p>
        </div>
        <div class="col-md-6">
            <p><strong>Balance Due at Check-in:</strong> $<?php echo number_format($booking['total_amount'] - $booking['advance_paid'], 2); ?></p>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>