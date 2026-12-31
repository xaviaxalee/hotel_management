<?php
// public/room-detail.php
require_once 'includes/db_connect.php';

$slug = isset($_GET['slug']) ? $_GET['slug'] : '';

if (empty($slug)) {
    header('Location: rooms.php');
    exit;
}

// Get room details
$stmt = $db->prepare("SELECT * FROM rooms WHERE slug = :slug AND is_available = 1");
$stmt->execute([':slug' => $slug]);
$room = $stmt->fetch();

if (!$room) {
    header('Location: rooms.php');
    exit;
}

$page_title = $room['name'];
$meta_description = $room['meta_description'] ?: $room['short_description'];
$body_class = 'inner_page';

include 'includes/header.php';

// Decode amenities
$amenities = json_decode($room['amenities'], true);
$images = json_decode($room['images'], true);
?>

<div class="back_re">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="title">
                    <h2><?php echo $room['name']; ?></h2>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Room Detail -->
<div class="container" style="padding: 50px 0;">
    <div class="row">
        <!-- Room Images -->
        <div class="col-md-8">
            <div class="main-image mb-4">
                <img src="assets/images/<?php echo $room['featured_image']; ?>" alt="<?php echo $room['name']; ?>" class="img-fluid w-100" style="border-radius:10px;">
            </div>
            
            <?php if (!empty($images) && is_array($images)): ?>
            <div class="row">
                <?php foreach ($images as $image): ?>
                <div class="col-md-4 mb-3">
                    <img src="assets/images/<?php echo $image; ?>" alt="<?php echo $room['name']; ?>" class="img-fluid w-100" style="border-radius:5px; height:120px; object-fit:cover;">
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <!-- Room Description -->
            <div class="room-description mt-4">
                <h3 style="margin-bottom:20px;">About This Room</h3>
                <p style="line-height:1.8;"><?php echo nl2br($room['description']); ?></p>
            </div>
            
            <!-- Amenities -->
            <?php if (!empty($amenities) && is_array($amenities)): ?>
            <div class="amenities-section mt-4">
                <h3 style="margin-bottom:20px;">Amenities</h3>
                <div class="row">
                    <?php foreach ($amenities as $amenity): ?>
                    <div class="col-md-4 mb-3">
                        <i class="fa fa-check-circle" style="color:#fe0000; margin-right:10px;"></i>
                        <?php echo $amenity; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Booking Sidebar -->
        <div class="col-md-4">
            <div class="booking-sidebar" style="background:#f8f9fa; padding:30px; border-radius:10px; position:sticky; top:100px;">
                <h3 style="margin-bottom:20px;">Book This Room</h3>
                
                <div class="price mb-4" style="font-size:24px; color:#fe0000; font-weight:bold;">
                    $<?php echo number_format($room['price_per_night'], 2); ?> 
                    <span style="font-size:14px; color:#666; font-weight:normal;">/ night</span>
                </div>
                
                <?php if ($room['discount_price']): ?>
                <div class="discount mb-4" style="background:#28a745; color:white; padding:10px; border-radius:5px;">
                    Special Offer: $<?php echo number_format($room['discount_price'], 2); ?>/night
                </div>
                <?php endif; ?>
                
                <form action="booking/book.php" method="GET">
                    <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                    
                    <div class="form-group mb-3">
                        <label class="mb-2">Check In</label>
                        <input type="date" name="check_in" class="form-control" required 
                               min="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="mb-2">Check Out</label>
                        <input type="date" name="check_out" class="form-control" required 
                               min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" value="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="mb-2">Guests</label>
                        <select name="guests" class="form-control" required>
                            <?php for ($i = 1; $i <= $room['max_guests']; $i++): ?>
                            <option value="<?php echo $i; ?>"><?php echo $i; ?> Guest<?php echo $i > 1 ? 's' : ''; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-block" style="background:#fe0000; color:white; width:100%; padding:15px; font-size:18px; margin-top:20px;">
                        Check Availability
                    </button>
                </form>
                
                <div class="room-details mt-4">
                    <h4 style="margin-bottom:15px;">Room Details</h4>
                    <table class="table table-borderless">
                        <tr>
                            <td><i class="fa fa-bed"></i> Bed Type:</td>
                            <td><?php echo $room['bed_type']; ?></td>
                        </tr>
                        <tr>
                            <td><i class="fa fa-user"></i> Max Guests:</td>
                            <td><?php echo $room['max_guests']; ?></td>
                        </tr>
                        <?php if ($room['size_sqft']): ?>
                        <tr>
                            <td><i class="fa fa-arrows-alt"></i> Room Size:</td>
                            <td><?php echo $room['size_sqft']; ?> sqft</td>
                        </tr>
                        <?php endif; ?>
                        <?php if ($room['view']): ?>
                        <tr>
                            <td><i class="fa fa-eye"></i> View:</td>
                            <td><?php echo $room['view']; ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Related Rooms -->
    <?php
    $related_query = "SELECT * FROM rooms WHERE room_type = :room_type AND id != :id AND is_available = 1 LIMIT 3";
    $related_stmt = $db->prepare($related_query);
    $related_stmt->execute([
        ':room_type' => $room['room_type'],
        ':id' => $room['id']
    ]);
    $related_rooms = $related_stmt->fetchAll();
    ?>
    
    <?php if (!empty($related_rooms)): ?>
    <div class="related-rooms mt-5">
        <h3 style="margin:40px 0 20px;">Similar Rooms You Might Like</h3>
        <div class="row">
            <?php foreach ($related_rooms as $related): ?>
            <div class="col-md-4">
                <div class="room">
                    <div class="room_img">
                        <img src="assets/images/<?php echo $related['featured_image']; ?>" alt="<?php echo $related['name']; ?>" class="img-fluid">
                    </div>
                    <div class="bed_room">
                        <h3><?php echo $related['name']; ?></h3>
                        <p><?php echo $related['short_description']; ?></p>
                        <div class="price" style="color:#fe0000; font-weight:bold; margin:10px 0;">
                            $<?php echo number_format($related['price_per_night'], 2); ?>/night
                        </div>
                        <!-- Replace existing book now button with this -->
                        <a href="booking/cart.php?action=add&room_id=<?php echo $room['id']; ?>" 
                        class="btn btn-primary" style="background: #fe0000; color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none; display: inline-block;">
                        Add to Cart
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>