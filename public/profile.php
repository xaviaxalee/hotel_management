<?php
// public/profile.php
$page_title = 'My Profile';
require_once 'includes/db_connect.php';
require_once 'includes/auth.php';

// Require login
requireLogin();

// Get user data
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Get user's bookings
$bookings = $db->prepare("
    SELECT b.*, r.name as room_name, r.featured_image 
    FROM bookings b 
    JOIN rooms r ON b.room_id = r.id 
    WHERE b.user_id = ? 
    ORDER BY b.created_at DESC 
    LIMIT 5
");
$bookings->execute([$_SESSION['user_id']]);
$recent_bookings = $bookings->fetchAll();

include 'includes/header.php';
?>

<div class="back_re">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="title">
                    <h2>My Profile</h2>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 50px 0;">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-3">
            <div style="background: #f8f9fa; border-radius: 10px; overflow: hidden;">
                <div style="background: #fe0000; color: white; padding: 20px; text-align: center;">
                    <div style="font-size: 48px; margin-bottom: 10px;">👤</div>
                    <h4 style="margin: 0;"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h4>
                    <p style="margin: 5px 0 0; opacity: 0.9;">Member since <?php echo date('M Y', strtotime($user['created_at'])); ?></p>
                </div>
                
                <div style="padding: 20px;">
                    <ul style="list-style: none; padding: 0;">
                        <li style="margin-bottom: 10px;">
                            <a href="profile.php" style="color: #fe0000; text-decoration: none; font-weight: bold;">📊 Dashboard</a>
                        </li>
                        <li style="margin-bottom: 10px;">
                            <a href="my-bookings.php" style="color: #333; text-decoration: none;">📅 My Bookings</a>
                        </li>
                        <li style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
                            <a href="logout.php" style="color: #dc3545; text-decoration: none;">🚪 Logout</a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-md-9">
            <!-- Profile Info -->
            <div style="background: white; border-radius: 10px; padding: 30px; margin-bottom: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                <h3 style="margin-bottom: 20px;">Profile Information</h3>
                
                <div class="row">
                    <div class="col-md-6" style="margin-bottom: 15px;">
                        <strong>Name:</strong><br>
                        <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                    </div>
                    <div class="col-md-6" style="margin-bottom: 15px;">
                        <strong>Email:</strong><br>
                        <?php echo htmlspecialchars($user['email']); ?>
                    </div>
                    <div class="col-md-6" style="margin-bottom: 15px;">
                        <strong>Phone:</strong><br>
                        <?php echo htmlspecialchars($user['phone'] ?? 'Not provided'); ?>
                    </div>
                </div>
            </div>
            
            <!-- Recent Bookings -->
            <div style="background: white; border-radius: 10px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                <h3 style="margin-bottom: 20px;">Recent Bookings</h3>
                
                <?php if (empty($recent_bookings)): ?>
                <p style="color: #666; text-align: center; padding: 30px;">You haven't made any bookings yet.</p>
                <div style="text-align: center;">
                    <a href="rooms.php" style="background: #fe0000; color: white; padding: 12px 30px; border-radius: 5px; text-decoration: none; display: inline-block;">
                        Browse Rooms
                    </a>
                </div>
                <?php else: ?>
                    <?php foreach ($recent_bookings as $booking): ?>
                    <div style="border: 1px solid #eee; border-radius: 8px; padding: 15px; margin-bottom: 15px;">
                        <div class="row">
                            <div class="col-md-2">
                                <img src="assets/images/<?php echo $booking['featured_image']; ?>" style="width: 100%; border-radius: 5px;">
                            </div>
                            <div class="col-md-6">
                                <h4 style="margin: 0 0 5px;"><?php echo htmlspecialchars($booking['room_name']); ?></h4>
                                <p style="margin: 0; color: #666;">
                                    <?php echo date('M d, Y', strtotime($booking['check_in_date'])); ?> - 
                                    <?php echo date('M d, Y', strtotime($booking['check_out_date'])); ?>
                                </p>
                                <p style="margin: 5px 0; color: #666;">Booking #: <?php echo $booking['booking_reference']; ?></p>
                            </div>
                            <div class="col-md-2">
                                <span style="background: <?php 
                                    echo $booking['booking_status'] == 'confirmed' ? '#d4edda' : 
                                        ($booking['booking_status'] == 'pending' ? '#fff3cd' : '#f8d7da'); 
                                ?>; color: <?php 
                                    echo $booking['booking_status'] == 'confirmed' ? '#155724' : 
                                        ($booking['booking_status'] == 'pending' ? '#856404' : '#721c24'); 
                                ?>; padding: 5px 10px; border-radius: 20px; font-size: 12px;">
                                    <?php echo ucfirst($booking['booking_status']); ?>
                                </span>
                            </div>
                            <div class="col-md-2 text-right">
                                <strong>$<?php echo number_format($booking['total_amount'], 2); ?></strong>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <div style="text-align: right; margin-top: 15px;">
                        <a href="my-bookings.php" style="color: #fe0000; text-decoration: none;">View All Bookings →</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>