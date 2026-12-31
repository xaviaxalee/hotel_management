<?php
// public/booking/availability.php
require_once '../includes/db_connect.php';

$page_title = 'Check Availability';
$body_class = 'inner_page';

// Get parameters
$check_in = $_GET['check_in'] ?? date('Y-m-d');
$check_out = $_GET['check_out'] ?? date('Y-m-d', strtotime('+1 day'));
$guests = $_GET['guests'] ?? 2;

// Validate dates
if (strtotime($check_out) <= strtotime($check_in)) {
    $check_out = date('Y-m-d', strtotime($check_in . ' +1 day'));
}

$nights = (strtotime($check_out) - strtotime($check_in)) / (60 * 60 * 24);

// Get available rooms (simplified - in production you'd check actual bookings)
$query = "SELECT * FROM rooms WHERE is_available = 1 AND max_guests >= :guests ORDER BY price_per_night";
$stmt = $db->prepare($query);
$stmt->execute([':guests' => $guests]);
$available_rooms = $stmt->fetchAll();

include 'header.php';
?>

<div class="back_re">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="title">
                    <h2>Check Availability</h2>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 50px;">
    <!-- Booking Summary -->
    <div class="booking-summary" style="background:#f8f9fa; padding:30px; border-radius:10px; margin-bottom:30px;">
        <div class="row">
            <div class="col-md-12">
                <h3 style="margin-bottom:20px;">Your Stay Details</h3>
            </div>
            <div class="col-md-3">
                <strong>Check In:</strong><br>
                <?php echo date('F d, Y', strtotime($check_in)); ?>
            </div>
            <div class="col-md-3">
                <strong>Check Out:</strong><br>
                <?php echo date('F d, Y', strtotime($check_out)); ?>
            </div>
            <div class="col-md-2">
                <strong>Nights:</strong><br>
                <?php echo $nights; ?> Night<?php echo $nights > 1 ? 's' : ''; ?>
            </div>
            <div class="col-md-2">
                <strong>Guests:</strong><br>
                <?php echo $guests; ?> Guest<?php echo $guests > 1 ? 's' : ''; ?>
            </div>
            <div class="col-md-2 text-right">
                <a href="../index.php" style="color:#fe0000;">← Modify</a>
            </div>
        </div>
    </div>
    
    <!-- Available Rooms -->
    <h3 style="margin-bottom:30px;">Available Rooms</h3>
    
    <?php if (empty($available_rooms)): ?>
    <div class="alert alert-warning" style="background:#fff3cd; color:#856404; padding:20px; border-radius:10px;">
        <h4>No rooms available for your selected dates</h4>
        <p>Please try different dates or contact us directly for assistance.</p>
        <a href="../index.php" class="btn" style="background:#fe0000; color:white; margin-top:15px;">Modify Search</a>
    </div>
    <?php else: ?>
        <?php foreach ($available_rooms as $room): 
            $total_price = $room['price_per_night'] * $nights;
        ?>
        <div class="room-card" style="background:white; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.1); margin-bottom:20px; overflow:hidden;">
            <div class="row">
                <div class="col-md-4">
                    <img src="../assets/images/<?php echo $room['featured_image']; ?>" alt="<?php echo $room['name']; ?>" style="width:100%; height:200px; object-fit:cover;">
                </div>
                <div class="col-md-8" style="padding:20px;">
                    <div class="row">
                        <div class="col-md-8">
                            <h4 style="margin-bottom:10px;"><?php echo $room['name']; ?></h4>
                            <p style="color:#666;"><?php echo $room['short_description']; ?></p>
                            
                            <!-- Quick amenities -->
                            <?php 
                            $amenities = json_decode($room['amenities'], true);
                            if (!empty($amenities) && is_array($amenities)): 
                            ?>
                            <div style="margin:15px 0;">
                                <?php foreach (array_slice($amenities, 0, 4) as $amenity): ?>
                                <span style="background:#f0f0f0; padding:3px 10px; border-radius:15px; font-size:12px; margin-right:5px;">
                                    <?php echo $amenity; ?>
                                </span>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                            
                            <div>
                                <span><i class="fa fa-user"></i> Max <?php echo $room['max_guests']; ?> guests</span>
                                <span class="ml-3"><i class="fa fa-bed"></i> <?php echo $room['bed_type']; ?></span>
                            </div>
                        </div>
                        <div class="col-md-4 text-right">
                            <div style="font-size:28px; color:#fe0000; font-weight:bold;">
                                $<?php echo number_format($room['price_per_night'], 2); ?>
                                <span style="font-size:14px; color:#666; font-weight:normal;">/night</span>
                            </div>
                            <div style="margin:15px 0;">
                                Total: <strong>$<?php echo number_format($total_price, 2); ?></strong>
                            </div>
                            <a href="book.php?room_id=<?php echo $room['id']; ?>&check_in=<?php echo $check_in; ?>&check_out=<?php echo $check_out; ?>&guests=<?php echo $guests; ?>" 
                               class="btn" style="background:#fe0000; color:white; padding:10px 30px; border-radius:5px;">
                                Book Now
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>