<?php
// public/booking/cart.php
$page_title = 'Your Booking Cart';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate or get session ID for cart
if (!isset($_SESSION['cart_id'])) {
    $_SESSION['cart_id'] = session_id() . '_' . uniqid();
}
$cart_id = $_SESSION['cart_id'];

// Clear expired cart items
$db->query("DELETE FROM booking_cart WHERE expires_at < NOW()");

// Handle add to cart
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $room_id = (int)$_POST['room_id'];
    $check_in = $_POST['check_in'];
    $check_out = $_POST['check_out'];
    $quantity = (int)$_POST['quantity'];
    
    // Validate dates
    if (strtotime($check_in) < strtotime(date('Y-m-d'))) {
        $_SESSION['cart_error'] = "Check-in date cannot be in the past";
        header("Location: ../rooms.php");
        exit;
    }
    
    if (strtotime($check_out) <= strtotime($check_in)) {
        $_SESSION['cart_error'] = "Check-out must be after check-in";
        header("Location: ../rooms.php");
        exit;
    }
    
    // Get room details
    $stmt = $db->prepare("SELECT * FROM rooms WHERE id = ? AND is_available = 1");
    $stmt->execute([$room_id]);
    $room = $stmt->fetch();
    
    if (!$room) {
        $_SESSION['cart_error'] = "Room not available";
        header("Location: ../rooms.php");
        exit;
    }
    
    // Check if room is available for these dates
    $check_query = $db->prepare("
        SELECT COUNT(*) as count FROM bookings b
        JOIN booking_items bi ON b.id = bi.booking_id
        WHERE bi.room_id = ? 
        AND b.booking_status IN ('confirmed', 'checked_in')
        AND b.payment_confirmed = 1
        AND (
            (b.check_in_date <= ? AND b.check_out_date > ?) OR
            (b.check_in_date < ? AND b.check_out_date >= ?) OR
            (? BETWEEN b.check_in_date AND b.check_out_date) OR
            (? BETWEEN b.check_in_date AND b.check_out_date)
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
        $_SESSION['cart_error'] = "Room is not available for selected dates";
        header("Location: ../rooms.php");
        exit;
    }
    
    // Calculate nights and subtotal
    $nights = (strtotime($check_out) - strtotime($check_in)) / (60 * 60 * 24);
    $subtotal = $room['price_per_night'] * $nights * $quantity;
    
    // Add to cart
    $expires_at = date('Y-m-d H:i:s', strtotime('+30 minutes'));
    
    $insert = $db->prepare("
        INSERT INTO booking_cart (
            session_id, room_id, room_name, price_per_night,
            check_in_date, check_out_date, nights, subtotal, quantity, expires_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $insert->execute([
        $cart_id,
        $room_id,
        $room['name'],
        $room['price_per_night'],
        $check_in,
        $check_out,
        $nights,
        $subtotal,
        $quantity,
        $expires_at
    ]);
    
    $_SESSION['cart_message'] = "Room added to cart!";
    header("Location: cart.php");
    exit;
}

// Handle remove from cart
if (isset($_GET['remove'])) {
    $item_id = (int)$_GET['remove'];
    $stmt = $db->prepare("DELETE FROM booking_cart WHERE id = ? AND session_id = ?");
    $stmt->execute([$item_id, $cart_id]);
    header("Location: cart.php");
    exit;
}

// Handle update quantity
if (isset($_POST['action']) && $_POST['action'] === 'update') {
    $item_id = (int)$_POST['item_id'];
    $quantity = (int)$_POST['quantity'];
    
    if ($quantity < 1) {
        $quantity = 1;
    }
    
    // Get item details
    $stmt = $db->prepare("SELECT * FROM booking_cart WHERE id = ? AND session_id = ?");
    $stmt->execute([$item_id, $cart_id]);
    $item = $stmt->fetch();
    
    if ($item) {
        $new_subtotal = $item['price_per_night'] * $item['nights'] * $quantity;
        $update = $db->prepare("UPDATE booking_cart SET quantity = ?, subtotal = ? WHERE id = ?");
        $update->execute([$quantity, $new_subtotal, $item_id]);
    }
    
    header("Location: cart.php");
    exit;
}

// Get cart items
$stmt = $db->prepare("SELECT * FROM booking_cart WHERE session_id = ? ORDER BY added_at DESC");
$stmt->execute([$cart_id]);
$cart_items = $stmt->fetchAll();

// Calculate cart totals
$cart_total = 0;
$tax = 0;
$grand_total = 0;
$earliest_check_in = null;
$latest_check_out = null;

foreach ($cart_items as $item) {
    $cart_total += $item['subtotal'];
    if (!$earliest_check_in || $item['check_in_date'] < $earliest_check_in) {
        $earliest_check_in = $item['check_in_date'];
    }
    if (!$latest_check_out || $item['check_out_date'] > $latest_check_out) {
        $latest_check_out = $item['check_out_date'];
    }
}
$tax = $cart_total * 0.10;
$grand_total = $cart_total + $tax;

include '../includes/header.php';
?>

<div class="back_re">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="title">
                    <h2>Your Booking Cart</h2>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 50px 0;">
    <?php if (isset($_SESSION['cart_message'])): ?>
    <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
        <?php echo $_SESSION['cart_message']; unset($_SESSION['cart_message']); ?>
    </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['cart_error'])): ?>
    <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
        <?php echo $_SESSION['cart_error']; unset($_SESSION['cart_error']); ?>
    </div>
    <?php endif; ?>
    
    <?php if (empty($cart_items)): ?>
    <div style="text-align: center; padding: 60px; background: white; border-radius: 10px;">
        <div style="font-size: 64px; margin-bottom: 20px;">🛒</div>
        <h3 style="margin-bottom: 20px;">Your cart is empty</h3>
        <p style="margin-bottom: 30px; color: #666;">Start by adding rooms to your booking.</p>
        <a href="../rooms.php" style="background: #fe0000; color: white; padding: 12px 30px; border-radius: 5px; text-decoration: none; display: inline-block;">
            Browse Rooms
        </a>
    </div>
    <?php else: ?>
    
    <div class="row">
        <div class="col-md-8">
            <?php foreach ($cart_items as $item): ?>
            <div style="background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                <div class="row">
                    <div class="col-md-8">
                        <h4 style="margin: 0 0 10px;"><?php echo htmlspecialchars($item['room_name']); ?></h4>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <small style="color: #666;">Check In</small><br>
                                <strong><?php echo date('M d, Y', strtotime($item['check_in_date'])); ?></strong>
                            </div>
                            <div class="col-md-4">
                                <small style="color: #666;">Check Out</small><br>
                                <strong><?php echo date('M d, Y', strtotime($item['check_out_date'])); ?></strong>
                            </div>
                            <div class="col-md-4">
                                <small style="color: #666;">Nights</small><br>
                                <strong><?php echo $item['nights']; ?></strong>
                            </div>
                        </div>
                        
                        <div style="margin-top: 15px;">
                            <small style="color: #666;">Price per night: $<?php echo number_format($item['price_per_night'], 2); ?></small>
                        </div>
                    </div>
                    
                    <div class="col-md-4 text-right">
                        <div style="margin-bottom: 10px;">
                            <form method="POST" style="display: inline-block; width: 80px;">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" 
                                       style="width: 60px; padding: 5px; border: 1px solid #ddd; border-radius: 3px;"
                                       onchange="this.form.submit()">
                            </form>
                        </div>
                        
                        <div style="font-size: 20px; color: #fe0000; font-weight: bold;">
                            $<?php echo number_format($item['subtotal'], 2); ?>
                        </div>
                        
                        <div style="margin-top: 10px;">
                            <a href="?remove=<?php echo $item['id']; ?>" 
                               style="color: #dc3545; text-decoration: none; font-size: 13px;"
                               onclick="return confirm('Remove this room from cart?');">
                                Remove
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
            <div style="margin-top: 20px;">
                <a href="../rooms.php" style="color: #fe0000; text-decoration: none;">← Add More Rooms</a>
            </div>
        </div>
        
        <div class="col-md-4">
            <div style="background: white; border-radius: 10px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); position: sticky; top: 100px;">
                <h4 style="margin-bottom: 20px;">Booking Summary</h4>
                
                <table style="width: 100%; margin-bottom: 20px;">
                    <tr>
                        <td style="padding: 5px 0;">Subtotal:</td>
                        <td class="text-right">$<?php echo number_format($cart_total, 2); ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 5px 0;">Tax (10%):</td>
                        <td class="text-right">$<?php echo number_format($tax, 2); ?></td>
                    </tr>
                    <tr style="border-top: 1px solid #ddd;">
                        <td style="padding: 15px 0; font-size: 18px;"><strong>Total:</strong></td>
                        <td class="text-right" style="font-size: 24px; color: #fe0000;"><strong>$<?php echo number_format($grand_total, 2); ?></strong></td>
                    </tr>
                </table>
                
                <?php if ($earliest_check_in && $latest_check_out): ?>
                <p style="color: #666; font-size: 13px; margin-bottom: 20px;">
                    <i class="fa fa-info-circle"></i> 
                    Your stay: <?php echo date('M d', strtotime($earliest_check_in)); ?> - <?php echo date('M d, Y', strtotime($latest_check_out)); ?>
                </p>
                <?php endif; ?>
                
                <a href="checkout.php" style="background: #fe0000; color: white; padding: 15px 0; border-radius: 5px; text-decoration: none; display: block; text-align: center; font-size: 18px; font-weight: bold;">
                    Proceed to Checkout
                </a>
                
                <p style="margin-top: 15px; color: #666; font-size: 12px; text-align: center;">
                    Cart expires in 30 minutes. Complete booking to secure your rooms.
                </p>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.text-right {
    text-align: right;
}
</style>

<?php include '../includes/footer.php'; ?>
