<?php
// public/my-bookings.php
$page_title = 'My Bookings';
require_once 'includes/db_connect.php';
require_once 'includes/auth.php';

// Require login
requireLogin();

// Get user's bookings
$stmt = $db->prepare("
    SELECT b.*, r.name as room_name, r.featured_image, r.room_number 
    FROM bookings b 
    JOIN rooms r ON b.room_id = r.id 
    WHERE b.user_id = ? 
    ORDER BY b.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$bookings = $stmt->fetchAll();

// Get booking stats
$stats = $db->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN booking_status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
        SUM(CASE WHEN booking_status = 'checked_in' THEN 1 ELSE 0 END) as active,
        SUM(CASE WHEN booking_status = 'checked_out' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN booking_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
        COALESCE(SUM(total_amount), 0) as total_spent
    FROM bookings 
    WHERE user_id = ?
");
$stats->execute([$_SESSION['user_id']]);
$user_stats = $stats->fetch();

include 'includes/header.php';
?>

<div class="back_re">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="title">
                    <h2>My Bookings</h2>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 50px 0;">
    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div style="background: #e3f2fd; padding: 20px; border-radius: 10px; text-align: center;">
                <h3 style="font-size: 28px; margin: 0;"><?php echo $user_stats['total']; ?></h3>
                <p style="margin: 5px 0 0; color: #1976d2;">Total Bookings</p>
            </div>
        </div>
        <div class="col-md-3">
            <div style="background: #fff3e0; padding: 20px; border-radius: 10px; text-align: center;">
                <h3 style="font-size: 28px; margin: 0;"><?php echo $user_stats['active']; ?></h3>
                <p style="margin: 5px 0 0; color: #f57c00;">Active Stays</p>
            </div>
        </div>
        <div class="col-md-3">
            <div style="background: #e8f5e8; padding: 20px; border-radius: 10px; text-align: center;">
                <h3 style="font-size: 28px; margin: 0;"><?php echo $user_stats['completed']; ?></h3>
                <p style="margin: 5px 0 0; color: #388e3c;">Completed</p>
            </div>
        </div>
        <div class="col-md-3">
            <div style="background: #f3e5f5; padding: 20px; border-radius: 10px; text-align: center;">
                <h3 style="font-size: 28px; margin: 0;">$<?php echo number_format($user_stats['total_spent'], 2); ?></h3>
                <p style="margin: 5px 0 0; color: #7b1fa2;">Total Spent</p>
            </div>
        </div>
    </div>
    
    <!-- Bookings List -->
    <div style="background: white; border-radius: 10px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <h3 style="margin-bottom: 20px;">Your Booking History</h3>
        
        <?php if (empty($bookings)): ?>
        <div style="text-align: center; padding: 50px;">
            <p style="font-size: 18px; color: #666; margin-bottom: 20px;">You haven't made any bookings yet.</p>
            <a href="rooms.php" style="background: #fe0000; color: white; padding: 12px 30px; border-radius: 5px; text-decoration: none; display: inline-block;">
                Browse Rooms
            </a>
        </div>
        <?php else: ?>
            <?php foreach ($bookings as $booking): 
                $status_colors = [
                    'pending' => ['bg' => '#fff3cd', 'text' => '#856404'],
                    'confirmed' => ['bg' => '#d4edda', 'text' => '#155724'],
                    'checked_in' => ['bg' => '#cce5ff', 'text' => '#004085'],
                    'checked_out' => ['bg' => '#e2e3e5', 'text' => '#383d41'],
                    'cancelled' => ['bg' => '#f8d7da', 'text' => '#721c24']
                ];
                $status_color = $status_colors[$booking['booking_status']] ?? ['bg' => '#e2e3e5', 'text' => '#383d41'];
            ?>
            <div style="border: 1px solid #eee; border-radius: 10px; padding: 20px; margin-bottom: 20px;">
                <div class="row">
                    <div class="col-md-2">
                        <img src="assets/images/<?php echo $booking['featured_image']; ?>" 
                             style="width: 100%; border-radius: 5px;">
                    </div>
                    <div class="col-md-7">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h4 style="margin: 0;"><?php echo htmlspecialchars($booking['room_name']); ?></h4>
                            <span style="background: <?php echo $status_color['bg']; ?>; color: <?php echo $status_color['text']; ?>; padding: 5px 15px; border-radius: 20px; font-size: 12px;">
                                <?php echo ucfirst($booking['booking_status']); ?>
                            </span>
                        </div>
                        
                        <p style="margin: 5px 0;">
                            <strong>Booking Ref:</strong> #<?php echo $booking['booking_reference']; ?>
                        </p>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <small style="color: #666;">Check In</small><br>
                                <strong><?php echo date('M d, Y', strtotime($booking['check_in_date'])); ?></strong>
                            </div>
                            <div class="col-md-4">
                                <small style="color: #666;">Check Out</small><br>
                                <strong><?php echo date('M d, Y', strtotime($booking['check_out_date'])); ?></strong>
                            </div>
                            <div class="col-md-4">
                                <small style="color: #666;">Nights</small><br>
                                <strong><?php echo $booking['total_nights']; ?></strong>
                            </div>
                        </div>
                        
                        <?php if ($booking['special_requests']): ?>
                        <p style="margin: 10px 0 0; font-size: 13px; color: #666;">
                            <strong>Special Requests:</strong> <?php echo htmlspecialchars($booking['special_requests']); ?>
                        </p>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-3 text-right">
                        <div style="margin-bottom: 10px;">
                            <small style="color: #666;">Total Amount</small><br>
                            <strong style="font-size: 20px; color: #fe0000;">$<?php echo number_format($booking['total_amount'], 2); ?></strong>
                        </div>
                        
                        <?php if ($booking['booking_status'] == 'confirmed'): ?>
                        <a href="booking/cancel.php?id=<?php echo $booking['id']; ?>" 
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('Are you sure you want to cancel this booking?');"
                           style="background: #dc3545; color: white; padding: 5px 15px; border-radius: 5px; text-decoration: none; display: inline-block;">
                            Cancel Booking
                        </a>
                        <?php endif; ?>
                        
                        <?php if ($booking['booking_status'] == 'checked_in'): ?>
                        <a href="booking/view-details.php?id=<?php echo $booking['id']; ?>" 
                           style="background: #17a2b8; color: white; padding: 5px 15px; border-radius: 5px; text-decoration: none; display: inline-block;">
                            View Details
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>