<?php
// admin/bookings.php
$page_title = 'All Bookings';
require_once 'includes/admin_header.php';

// Filters
$status = $_GET['status'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$query = "
    SELECT b.*, r.name as room_name, r.room_number,
           (SELECT COUNT(*) FROM payments WHERE booking_id = b.id) as payment_count
    FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    WHERE 1=1
";
$params = [];

if ($status) {
    $query .= " AND b.booking_status = ?";
    $params[] = $status;
}

if ($date_from) {
    $query .= " AND b.check_in_date >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $query .= " AND b.check_out_date <= ?";
    $params[] = $date_to;
}

if ($search) {
    $query .= " AND (b.booking_reference LIKE ? OR b.guest_name LIKE ? OR b.guest_email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY b.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

// Get stats
$stats = $db->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN booking_status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN booking_status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
        SUM(CASE WHEN booking_status = 'checked_in' THEN 1 ELSE 0 END) as active,
        SUM(CASE WHEN booking_status = 'checked_out' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN booking_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
        COALESCE(SUM(total_amount), 0) as total_revenue
    FROM bookings
")->fetch();
?>

<div class="bookings-page">
    <div class="card">
        <div class="card-header">
            <h3>Booking Statistics</h3>
        </div>
        <div class="card-body">
            <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px;">
                <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; text-align: center;">
                    <strong style="font-size: 24px;"><?php echo $stats['total']; ?></strong>
                    <p style="margin: 5px 0 0; color: #666;">Total</p>
                </div>
                <div style="background: #fff3cd; padding: 15px; border-radius: 5px; text-align: center;">
                    <strong style="font-size: 24px; color: #856404;"><?php echo $stats['pending']; ?></strong>
                    <p style="margin: 5px 0 0; color: #856404;">Pending</p>
                </div>
                <div style="background: #d4edda; padding: 15px; border-radius: 5px; text-align: center;">
                    <strong style="font-size: 24px; color: #155724;"><?php echo $stats['confirmed']; ?></strong>
                    <p style="margin: 5px 0 0; color: #155724;">Confirmed</p>
                </div>
                <div style="background: #cce5ff; padding: 15px; border-radius: 5px; text-align: center;">
                    <strong style="font-size: 24px; color: #004085;"><?php echo $stats['active']; ?></strong>
                    <p style="margin: 5px 0 0; color: #004085;">Active</p>
                </div>
                <div style="background: #d6d8d9; padding: 15px; border-radius: 5px; text-align: center;">
                    <strong style="font-size: 24px; color: #383d41;"><?php echo $stats['completed']; ?></strong>
                    <p style="margin: 5px 0 0; color: #383d41;">Completed</p>
                </div>
                <div style="background: #f8d7da; padding: 15px; border-radius: 5px; text-align: center;">
                    <strong style="font-size: 24px; color: #721c24;"><?php echo $stats['cancelled']; ?></strong>
                    <p style="margin: 5px 0 0; color: #721c24;">Cancelled</p>
                </div>
                <div style="background: #e8f5e8; padding: 15px; border-radius: 5px; text-align: center; grid-column: span 2;">
                    <strong style="font-size: 24px; color: #388e3c;">$<?php echo number_format($stats['total_revenue'], 2); ?></strong>
                    <p style="margin: 5px 0 0; color: #388e3c;">Total Revenue</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h3>Filter Bookings</h3>
        </div>
        <div class="card-body">
            <form method="GET" class="form-row">
                <div class="form-group" style="flex: 1;">
                    <label>Status</label>
                    <select name="status">
                        <option value="">All Status</option>
                        <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="confirmed" <?php echo $status == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="checked_in" <?php echo $status == 'checked_in' ? 'selected' : ''; ?>>Checked In</option>
                        <option value="checked_out" <?php echo $status == 'checked_out' ? 'selected' : ''; ?>>Checked Out</option>
                        <option value="cancelled" <?php echo $status == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                
                <div class="form-group" style="flex: 1;">
                    <label>From Date</label>
                    <input type="date" name="date_from" value="<?php echo $date_from; ?>">
                </div>
                
                <div class="form-group" style="flex: 1;">
                    <label>To Date</label>
                    <input type="date" name="date_to" value="<?php echo $date_to; ?>">
                </div>
                
                <div class="form-group" style="flex: 2;">
                    <label>Search</label>
                    <input type="text" name="search" placeholder="Reference, Guest name or Email" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="form-group" style="display: flex; align-items: flex-end;">
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="bookings.php" class="btn" style="margin-left: 10px;">Reset</a>
                </div>
            </form>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h3>Bookings List (<?php echo count($bookings); ?>)</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Ref</th>
                            <th>Guest</th>
                            <th>Room</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td><strong>#<?php echo $booking['booking_reference']; ?></strong></td>
                            <td>
                                <?php echo htmlspecialchars($booking['guest_name']); ?><br>
                                <small style="color: #666;"><?php echo $booking['guest_email']; ?></small>
                            </td>
                            <td><?php echo $booking['room_name']; ?> (<?php echo $booking['room_number']; ?>)</td>
                            <td><?php echo date('M d, Y', strtotime($booking['check_in_date'])); ?></td>
                            <td><?php echo date('M d, Y', strtotime($booking['check_out_date'])); ?></td>
                            <td><strong>$<?php echo number_format($booking['total_amount'], 2); ?></strong></td>
                            <td><?php echo getStatusBadge($booking['booking_status']); ?></td>
                            <td>
                                <a href="booking-detail.php?id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-primary">View</a>
                                <?php if ($booking['booking_status'] == 'pending'): ?>
                                <a href="booking-confirm.php?id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-success">Confirm</a>
                                <?php endif; ?>
                                <?php if ($booking['booking_status'] == 'confirmed'): ?>
                                <a href="checkin.php?search=<?php echo $booking['booking_reference']; ?>" class="btn btn-sm btn-info">Check In</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/admin_footer.php'; ?>