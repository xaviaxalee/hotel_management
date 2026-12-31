<?php
// admin/checkin.php
$page_title = 'Check-In Guest';
require_once 'includes/admin_header.php';

$message = '';
$error = '';

// Find booking by reference or email
$booking = null;
$search = $_GET['search'] ?? '';

if ($search) {
    $stmt = $db->prepare("
        SELECT b.*, r.name as room_name, r.room_number 
        FROM bookings b 
        JOIN rooms r ON b.room_id = r.id 
        WHERE b.booking_reference = ? OR b.guest_email = ?
        AND b.booking_status IN ('confirmed', 'pending')
        ORDER BY b.check_in_date ASC
    ");
    $stmt->execute([$search, $search]);
    $bookings = $stmt->fetchAll();
}

// Process check-in
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'])) {
    $booking_id = $_POST['booking_id'];
    $room_number = $_POST['room_number'] ?? '';
    $id_proof_type = $_POST['id_proof_type'] ?? '';
    $id_proof_number = $_POST['id_proof_number'] ?? '';
    $vehicle_reg = $_POST['vehicle_registration'] ?? '';
    
    try {
        $db->beginTransaction();
        
        // Update booking
        $update = $db->prepare("
            UPDATE bookings SET 
                booking_status = 'checked_in',
                checked_in_at = NOW(),
                checked_in_by = ?,
                room_number = ?,
                id_proof_verified = 1,
                id_proof_type = ?,
                id_proof_number = ?,
                vehicle_registration = ?,
                room_key_given = 1
            WHERE id = ?
        ");
        $update->execute([
            $_SESSION['admin_id'],
            $room_number,
            $id_proof_type,
            $id_proof_number,
            $vehicle_reg,
            $booking_id
        ]);
        
        // Update room status
        $room_update = $db->prepare("UPDATE rooms SET status = 'occupied' WHERE room_number = ?");
        $room_update->execute([$room_number]);
        
        $db->commit();
        
        $message = "Guest checked in successfully! Room key assigned.";
        
        // Clear search
        $bookings = null;
        $search = '';
        
    } catch (Exception $e) {
        $db->rollBack();
        $error = "Check-in failed: " . $e->getMessage();
    }
}
?>

<div class="checkin-page">
    <!-- Search Form -->
    <div class="search-section">
        <h2>Find Booking</h2>
        <form method="GET" class="search-form">
            <input type="text" name="search" placeholder="Enter Booking Reference or Email" 
                   value="<?php echo htmlspecialchars($search); ?>" required>
            <button type="submit">Search</button>
        </form>
    </div>
    
    <?php if ($message): ?>
    <div class="alert success"><?php echo $message; ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="alert error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <!-- Search Results -->
    <?php if (isset($bookings) && !empty($bookings)): ?>
        <div class="results-section">
            <h3>Bookings Found</h3>
            
            <?php foreach ($bookings as $booking): ?>
            <div class="booking-card">
                <div class="booking-header">
                    <div>
                        <strong>Reference:</strong> <?php echo $booking['booking_reference']; ?>
                    </div>
                    <div>
                        <strong>Status:</strong> <?php echo getStatusBadge($booking['booking_status']); ?>
                    </div>
                </div>
                
                <div class="booking-details">
                    <div class="detail-row">
                        <div class="detail-col">
                            <label>Guest Name</label>
                            <span><?php echo htmlspecialchars($booking['guest_name']); ?></span>
                        </div>
                        <div class="detail-col">
                            <label>Email</label>
                            <span><?php echo htmlspecialchars($booking['guest_email']); ?></span>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-col">
                            <label>Room</label>
                            <span><?php echo $booking['room_name']; ?></span>
                        </div>
                        <div class="detail-col">
                            <label>Check-in Date</label>
                            <span><?php echo date('M d, Y', strtotime($booking['check_in_date'])); ?></span>
                        </div>
                        <div class="detail-col">
                            <label>Check-out Date</label>
                            <span><?php echo date('M d, Y', strtotime($booking['check_out_date'])); ?></span>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-col">
                            <label>Total Amount</label>
                            <span>$<?php echo number_format($booking['total_amount'], 2); ?></span>
                        </div>
                        <div class="detail-col">
                            <label>Paid</label>
                            <span>$<?php echo number_format($booking['advance_paid'], 2); ?></span>
                        </div>
                        <div class="detail-col">
                            <label>Balance</label>
                            <span class="<?php echo $booking['balance_amount'] > 0 ? 'text-danger' : 'text-success'; ?>">
                                $<?php echo number_format($booking['balance_amount'], 2); ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <?php if ($booking['booking_status'] == 'confirmed' || $booking['booking_status'] == 'pending'): ?>
                <div class="checkin-form">
                    <h4>Check-In Form</h4>
                    <form method="POST" onsubmit="return confirm('Confirm check-in for this guest?');">
                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Room Number *</label>
                                <select name="room_number" required>
                                    <option value="">Select Room</option>
                                    <?php
                                    $rooms = $db->query("SELECT room_number FROM rooms WHERE status = 'available' ORDER BY room_number")->fetchAll();
                                    foreach ($rooms as $room):
                                    ?>
                                    <option value="<?php echo $room['room_number']; ?>">
                                        Room <?php echo $room['room_number']; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>ID Proof Type</label>
                                <select name="id_proof_type">
                                    <option value="passport">Passport</option>
                                    <option value="driving_license">Driving License</option>
                                    <option value="national_id">National ID</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>ID Proof Number</label>
                                <input type="text" name="id_proof_number">
                            </div>
                            
                            <div class="form-group">
                                <label>Vehicle Registration</label>
                                <input type="text" name="vehicle_registration" placeholder="Optional">
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn-checkin">Confirm Check-In</button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    <?php elseif (isset($bookings)): ?>
        <div class="no-results">
            <p>No bookings found matching your search.</p>
        </div>
    <?php endif; ?>
</div>

<style>
.checkin-page {
    padding: 20px;
}

.search-section {
    background: white;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 30px;
}

.search-section h2 {
    margin: 0 0 20px;
    font-size: 18px;
}

.search-form {
    display: flex;
    gap: 10px;
}

.search-form input {
    flex: 1;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 14px;
}

.search-form button {
    padding: 12px 30px;
    background: #fe0000;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

.alert {
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
}

.alert.success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert.error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.booking-card {
    background: white;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.booking-header {
    display: flex;
    justify-content: space-between;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
    margin-bottom: 15px;
}

.booking-details {
    margin-bottom: 20px;
}

.detail-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 15px;
}

.detail-col {
    display: flex;
    flex-direction: column;
}

.detail-col label {
    font-size: 12px;
    color: #666;
    margin-bottom: 5px;
}

.detail-col span {
    font-size: 14px;
    font-weight: 500;
}

.checkin-form {
    border-top: 1px solid #eee;
    padding-top: 20px;
}

.checkin-form h4 {
    margin: 0 0 20px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group label {
    font-size: 13px;
    margin-bottom: 5px;
    color: #666;
}

.form-group input,
.form-group select {
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 5px;
}

.btn-checkin {
    background: #28a745;
    color: white;
    padding: 12px 30px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 16px;
}

.text-danger {
    color: #dc3545;
}

.text-success {
    color: #28a745;
}

.no-results {
    text-align: center;
    padding: 40px;
    background: white;
    border-radius: 10px;
    color: #666;
}
</style>

<?php require_once 'includes/admin_footer.php'; ?>