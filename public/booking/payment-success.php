<?php
// public/booking/payment-success.php
$page_title = 'Payment Successful';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

$ref = $_GET['ref'] ?? '';

if (empty($ref)) {
    header('Location: ../index.php');
    exit;
}

// Get booking details with items
$stmt = $db->prepare("
    SELECT b.*, 
           GROUP_CONCAT(DISTINCT CONCAT(bi.quantity, 'x ', r.name) SEPARATOR '<br>') as room_details
    FROM bookings b
    LEFT JOIN booking_items bi ON b.id = bi.booking_id
    LEFT JOIN rooms r ON bi.room_id = r.id
    WHERE b.booking_reference = ?
    GROUP BY b.id
");
$stmt->execute([$ref]);
$booking = $stmt->fetch();

if (!$booking) {
    header('Location: ../index.php');
    exit;
}

include '../includes/header.php';
?>

<div class="container" style="padding: 50px 0;">
    <div style="max-width: 800px; margin: 0 auto;">
        <!-- Success Message -->
        <div style="background: #d4edda; color: #155724; padding: 40px; border-radius: 10px; text-align: center; margin-bottom: 30px;">
            <div style="font-size: 80px; margin-bottom: 20px;">✅</div>
            <h1 style="margin-bottom: 15px;">Payment Successful!</h1>
            <p style="font-size: 18px;">Your booking is now confirmed.</p>
            <p style="font-size: 24px; font-weight: bold; margin-top: 20px;">Booking #: <?php echo $booking['booking_reference']; ?></p>
        </div>
        
        <!-- Booking Details -->
        <div style="background: white; border-radius: 10px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <h3 style="margin-bottom: 20px;">Booking Details</h3>
            
            <div style="margin-bottom: 25px;">
                <h4 style="color: #666; margin-bottom: 10px;">Rooms Booked:</h4>
                <div style="background: #f8f9fa; padding: 15px; border-radius: 5px;">
                    <?php echo $booking['room_details']; ?>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Check In:</strong> <?php echo date('F d, Y', strtotime($booking['check_in_date'])); ?></p>
                    <p><strong>Check Out:</strong> <?php echo date('F d, Y', strtotime($booking['check_out_date'])); ?></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Guest Name:</strong> <?php echo htmlspecialchars($booking['guest_name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($booking['guest_email']); ?></p>
                </div>
            </div>
            
            <!-- Payment Summary -->
            <div style="margin-top: 25px; padding: 20px; background: #e7f3ff; border-radius: 5px;">
                <h4 style="margin-bottom: 15px;">Payment Summary</h4>
                <table style="width: 100%;">
                    <tr>
                        <td>Total Amount:</td>
                        <td class="text-right">$<?php echo number_format($booking['total_amount'], 2); ?></td>
                    </tr>
                    <tr>
                        <td>Amount Paid:</td>
                        <td class="text-right">$<?php echo number_format($booking['advance_paid'], 2); ?></td>
                    </tr>
                    <tr style="border-top: 1px solid #ccc;">
                        <td style="padding-top: 10px;"><strong>Balance Due:</strong></td>
                        <td style="padding-top: 10px;" class="text-right">
                            <strong style="color: <?php echo ($booking['total_amount'] - $booking['advance_paid']) > 0 ? '#fe0000' : '#28a745'; ?>;">
                                $<?php echo number_format($booking['total_amount'] - $booking['advance_paid'], 2); ?>
                            </strong>
                        </td>
                    </tr>
                </table>
            </div>
            
            <!-- Action Buttons -->
            <div style="margin-top: 30px; text-align: center;">
                <a href="../index.php" style="background: #fe0000; color: white; padding: 12px 30px; border-radius: 5px; text-decoration: none; display: inline-block; margin-right: 10px;">
                    Return to Home
                </a>
                <a href="javascript:window.print()" style="background: #333; color: white; padding: 12px 30px; border-radius: 5px; text-decoration: none; display: inline-block;">
                    Print Confirmation
                </a>
            </div>
            
            <p style="margin-top: 30px; color: #666; font-size: 13px; text-align: center;">
                A confirmation email has been sent to <?php echo htmlspecialchars($booking['guest_email']); ?>
            </p>
        </div>
    </div>
</div>

<style>
.text-right {
    text-align: right;
}
</style>

<?php include '../includes/footer.php'; ?>