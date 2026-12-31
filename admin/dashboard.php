<?php
// admin/dashboard.php
$page_title = 'Dashboard';
require_once 'includes/admin_header.php';

// Get today's stats
$today = date('Y-m-d');

// Today's check-ins
$checkins = $db->prepare("SELECT COUNT(*) as count FROM bookings WHERE check_in_date = ? AND booking_status IN ('confirmed', 'pending')");
$checkins->execute([$today]);
$today_checkins = $checkins->fetch()['count'];

// Today's check-outs
$checkouts = $db->prepare("SELECT COUNT(*) as count FROM bookings WHERE check_out_date = ? AND booking_status = 'checked_in'");
$checkouts->execute([$today]);
$today_checkouts = $checkouts->fetch()['count'];

// Occupied rooms
$occupied = $db->query("SELECT COUNT(*) as count FROM rooms WHERE status = 'occupied'")->fetch()['count'];
$total_rooms = $db->query("SELECT COUNT(*) as count FROM rooms")->fetch()['count'];
$occupancy_rate = $total_rooms > 0 ? round(($occupied / $total_rooms) * 100) : 0;

// Today's revenue
$revenue = $db->prepare("SELECT COALESCE(SUM(total_amount), 0) as total FROM bookings WHERE check_in_date = ? AND booking_status = 'checked_in'");
$revenue->execute([$today]);
$today_revenue = $revenue->fetch()['total'];

// Recent bookings
$recent = $db->query("
    SELECT b.*, r.name as room_name, r.room_number 
    FROM bookings b 
    JOIN rooms r ON b.room_id = r.id 
    ORDER BY b.created_at DESC 
    LIMIT 10
")->fetchAll();

// Current guests (checked-in)
$current_guests = $db->query("
    SELECT b.*, r.name as room_name, r.room_number 
    FROM bookings b 
    JOIN rooms r ON b.room_id = r.id 
    WHERE b.booking_status = 'checked_in'
    ORDER BY b.check_out_date ASC
")->fetchAll();
?>

<div class="dashboard">
    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background: #e3f2fd; color: #1976d2;">📅</div>
            <div class="stat-details">
                <h3><?php echo $today_checkins; ?></h3>
                <p>Today's Check-ins</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #fff3e0; color: #f57c00;">🚪</div>
            <div class="stat-details">
                <h3><?php echo $today_checkouts; ?></h3>
                <p>Today's Check-outs</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #e8f5e8; color: #388e3c;">🏨</div>
            <div class="stat-details">
                <h3><?php echo $occupied; ?> / <?php echo $total_rooms; ?></h3>
                <p>Rooms Occupied (<?php echo $occupancy_rate; ?>%)</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: #f3e5f5; color: #7b1fa2;">💰</div>
            <div class="stat-details">
                <h3>$<?php echo number_format($today_revenue, 2); ?></h3>
                <p>Today's Revenue</p>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="quick-actions">
        <h2>Quick Actions</h2>
        <div class="action-buttons">
            <a href="checkin.php" class="action-btn" style="background: #1976d2;">
                <span class="action-icon">📋</span>
                Check-In Guest
            </a>
            <a href="checkout.php" class="action-btn" style="background: #f57c00;">
                <span class="action-icon">💰</span>
                Check-Out Guest
            </a>
            <a href="bookings.php?status=pending" class="action-btn" style="background: #388e3c;">
                <span class="action-icon">⏳</span>
                Pending Bookings
            </a>
            <a href="rooms.php" class="action-btn" style="background: #7b1fa2;">
                <span class="action-icon">🛏️</span>
                Room Status
            </a>
        </div>
    </div>
    
    <!-- Two Column Layout -->
    <div class="dashboard-grid">
        <!-- Current Guests -->
        <div class="dashboard-card">
            <div class="card-header">
                <h3>Currently Checked-In Guests</h3>
                <a href="checkout.php" class="view-all">View All →</a>
            </div>
            
            <div class="card-body">
                <?php if (empty($current_guests)): ?>
                <p class="no-data">No guests currently checked in.</p>
                <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Room</th>
                            <th>Guest</th>
                            <th>Check-out</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($current_guests, 0, 5) as $guest): ?>
                        <tr>
                            <td><strong><?php echo $guest['room_number']; ?></strong></td>
                            <td><?php echo htmlspecialchars($guest['guest_name']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($guest['check_out_date'])); ?></td>
                            <td>
                                <a href="folio.php?booking_id=<?php echo $guest['id']; ?>" class="btn-small">View Bill</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Recent Bookings -->
        <div class="dashboard-card">
            <div class="card-header">
                <h3>Recent Bookings</h3>
                <a href="bookings.php" class="view-all">View All →</a>
            </div>
            
            <div class="card-body">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Ref</th>
                            <th>Guest</th>
                            <th>Room</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent as $booking): ?>
                        <tr>
                            <td><?php echo $booking['booking_reference']; ?></td>
                            <td><?php echo htmlspecialchars($booking['guest_name']); ?></td>
                            <td><?php echo $booking['room_name']; ?></td>
                            <td><?php echo getStatusBadge($booking['booking_status']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Room Status Grid -->
    <div class="dashboard-card">
        <div class="card-header">
            <h3>Room Status Overview</h3>
            <a href="rooms.php" class="view-all">Manage Rooms →</a>
        </div>
        
        <div class="card-body">
            <div class="room-grid">
                <?php
                $rooms = $db->query("SELECT room_number, status FROM rooms ORDER BY room_number LIMIT 12")->fetchAll();
                foreach ($rooms as $room):
                    $status_colors = [
                        'available' => '#4caf50',
                        'occupied' => '#f44336',
                        'maintenance' => '#ff9800',
                        'reserved' => '#2196f3',
                        'cleaning' => '#9c27b0',
                        'checking_out' => '#ffc107'
                    ];
                    $color = $status_colors[$room['status']] ?? '#9e9e9e';
                ?>
                <div class="room-status-item" style="border-left-color: <?php echo $color; ?>;">
                    <span class="room-number">Room <?php echo $room['room_number']; ?></span>
                    <span class="room-status"><?php echo ucfirst($room['status']); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<style>
.dashboard {
    padding: 20px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    border-radius: 10px;
    padding: 20px;
    display: flex;
    align-items: center;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 30px;
    margin-right: 20px;
}

.stat-details h3 {
    font-size: 28px;
    margin: 0 0 5px;
}

.stat-details p {
    color: #666;
    margin: 0;
    font-size: 14px;
}

.quick-actions {
    background: white;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 30px;
}

.quick-actions h2 {
    margin: 0 0 20px;
    font-size: 18px;
}

.action-buttons {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}

.action-btn {
    padding: 15px;
    border-radius: 8px;
    color: white;
    text-decoration: none;
    display: flex;
    align-items: center;
    transition: transform 0.2s;
}

.action-btn:hover {
    transform: translateY(-2px);
}

.action-icon {
    font-size: 24px;
    margin-right: 10px;
}

.dashboard-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 30px;
}

.dashboard-card {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.card-header {
    padding: 15px 20px;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.card-header h3 {
    margin: 0;
    font-size: 16px;
}

.view-all {
    color: #fe0000;
    text-decoration: none;
    font-size: 13px;
}

.card-body {
    padding: 20px;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table th {
    text-align: left;
    padding: 10px;
    border-bottom: 2px solid #eee;
    color: #666;
    font-weight: 500;
    font-size: 13px;
}

.data-table td {
    padding: 10px;
    border-bottom: 1px solid #f0f0f0;
}

.btn-small {
    background: #f8f9fa;
    color: #333;
    padding: 5px 10px;
    border-radius: 3px;
    text-decoration: none;
    font-size: 12px;
}

.no-data {
    text-align: center;
    color: #999;
    padding: 30px;
    margin: 0;
}

.room-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    gap: 10px;
}

.room-status-item {
    padding: 10px;
    border-left: 4px solid;
    background: #f8f9fa;
    border-radius: 3px;
}

.room-number {
    font-weight: bold;
    display: block;
    margin-bottom: 5px;
}

.room-status {
    font-size: 12px;
    color: #666;
}

@media (max-width: 768px) {
    .dashboard-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php require_once 'includes/admin_footer.php'; ?>