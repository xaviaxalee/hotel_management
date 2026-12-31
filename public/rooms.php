<?php
// public/rooms.php
$page_title = 'Our Rooms';
$meta_description = 'Explore our luxurious rooms and suites. Find the perfect accommodation for your stay.';
$body_class = 'inner_page';

require_once 'includes/db_connect.php';

// Get filter parameters
$room_type = isset($_GET['type']) ? $_GET['type'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'price_asc';

// Build query
$query = "SELECT * FROM rooms WHERE is_available = 1";
$params = [];

if (!empty($room_type)) {
    $query .= " AND room_type = :room_type";
    $params[':room_type'] = $room_type;
}

// Apply sorting
switch ($sort) {
    case 'price_asc':
        $query .= " ORDER BY price_per_night ASC";
        break;
    case 'price_desc':
        $query .= " ORDER BY price_per_night DESC";
        break;
    case 'name_asc':
        $query .= " ORDER BY name ASC";
        break;
    default:
        $query .= " ORDER BY sort_order, name ASC";
}

$stmt = $db->prepare($query);
$stmt->execute($params);
$rooms = $stmt->fetchAll();

// Get room types for filter
$type_query = "SELECT DISTINCT room_type, COUNT(*) as count FROM rooms WHERE is_available = 1 GROUP BY room_type";
$type_stmt = $db->query($type_query);
$room_types = $type_stmt->fetchAll();

include 'includes/header.php';
?>

<div class="back_re">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="title">
                    <h2>Our Rooms</h2>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- our_room -->
<div class="our_room">
    <div class="container">
        <!-- Filter Bar -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="filter-bar" style="background:#f8f9fa; padding:20px; border-radius:10px;">
                    <form method="GET" class="row align-items-center">
                        <div class="col-md-4">
                            <label class="mb-2">Room Type</label>
                            <select name="type" class="form-control">
                                <option value="">All Types</option>
                                <?php foreach ($room_types as $type): ?>
                                <option value="<?php echo $type['room_type']; ?>" <?php echo $room_type == $type['room_type'] ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($type['room_type']); ?> (<?php echo $type['count']; ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="mb-2">Sort By</label>
                            <select name="sort" class="form-control">
                                <option value="price_asc" <?php echo $sort == 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                                <option value="price_desc" <?php echo $sort == 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
                                <option value="name_asc" <?php echo $sort == 'name_asc' ? 'selected' : ''; ?>>Name: A to Z</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="mb-2">&nbsp;</label>
                            <button type="submit" class="btn btn-block" style="background:#fe0000; color:white; width:100%; padding:10px;">Apply Filters</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Results Count -->
        <div class="row mb-3">
            <div class="col-md-12">
                <p>Found <strong><?php echo count($rooms); ?></strong> rooms matching your criteria</p>
            </div>
        </div>
        
        <!-- Room Grid -->
        <div class="row">
            <?php if (empty($rooms)): ?>
            <div class="col-md-12 text-center py-5">
                <h3>No rooms found</h3>
                <p>Please try different filter criteria.</p>
            </div>
            <?php else: ?>
                <?php foreach ($rooms as $room): ?>
                <div class="col-md-4 col-sm-6">
                    <div id="serv_hover" class="room">
                        <div class="room_img position-relative">
                            <figure><img src="assets/images/<?php echo $room['featured_image']; ?>" alt="<?php echo $room['name']; ?>"/></figure>
                            <div class="price-tag" style="position:absolute; top:10px; right:10px; background:#fe0000; color:white; padding:5px 15px; border-radius:25px; font-weight:bold;">
                                $<?php echo number_format($room['price_per_night'], 2); ?>/night
                            </div>
                        </div>
                        <div class="bed_room">
                            <h3><?php echo $room['name']; ?></h3>
                            <p><?php echo $room['short_description']; ?></p>
                            
                            <!-- Amenities preview -->
                            <?php 
                            $amenities = json_decode($room['amenities'], true);
                            if (!empty($amenities) && is_array($amenities)): 
                            ?>
                            <div class="amenities mt-3" style="margin:15px 0;">
                                <?php foreach (array_slice($amenities, 0, 3) as $amenity): ?>
                                <span style="display:inline-block; background:#f0f0f0; padding:3px 10px; margin:2px; border-radius:15px; font-size:12px;">
                                    <?php echo $amenity; ?>
                                </span>
                                <?php endforeach; ?>
                                <?php if (count($amenities) > 3): ?>
                                <span style="display:inline-block; background:#f0f0f0; padding:3px 10px; margin:2px; border-radius:15px; font-size:12px;">
                                    +<?php echo count($amenities) - 3; ?> more
                                </span>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                            
                            <div class="room-meta d-flex justify-content-between align-items-center mt-3">
                                <span><i class="fa fa-user"></i> Max <?php echo $room['max_guests']; ?> guests</span>
                                <span><i class="fa fa-bed"></i> <?php echo $room['bed_type']; ?></span>
                                <?php if ($room['size_sqft']): ?>
                                <span><i class="fa fa-arrows-alt"></i> <?php echo $room['size_sqft']; ?> sqft</span>
                                <?php endif; ?>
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
            <?php endif; ?>
        </div>
    </div>
</div>
<!-- end our_room -->

<?php include 'includes/footer.php'; ?>