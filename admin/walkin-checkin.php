<?php
// admin/walkin-checkin.php - FIXED VERSION (No ip_address)
$page_title = 'Walk-in Check-in';
require_once 'includes/admin_header.php';

$message = '';
$error = '';

// Get available rooms - simplified query without room_types
$rooms = $db->query("
    SELECT * FROM rooms 
    WHERE status = 'available'
    ORDER BY room_number
")->fetchAll();

// Process walk-in check-in
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_id = $_POST['room_id'] ?? 0;
    $guest_name = trim($_POST['guest_name'] ?? '');
    $guest_email = trim($_POST['guest_email'] ?? '');
    $guest_phone = trim($_POST['guest_phone'] ?? '');
    $check_in = $_POST['check_in'] ?? date('Y-m-d');
    $check_out = $_POST['check_out'] ?? date('Y-m-d', strtotime('+1 day'));
    $adults = $_POST['adults'] ?? 1;
    $children = $_POST['children'] ?? 0;
    $id_proof_type = $_POST['id_proof_type'] ?? '';
    $id_proof_number = $_POST['id_proof_number'] ?? '';
    $advance_paid = floatval($_POST['advance_paid'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? 'cash';
    $notes = $_POST['notes'] ?? '';
    
    // Validate
    $errors = [];
    if (!$room_id) $errors[] = "Please select a room";
    if (empty($guest_name)) $errors[] = "Guest name is required";
    if (empty($guest_email)) $errors[] = "Email is required";
    if (!filter_var($guest_email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";
    
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // Get room details
            $room_stmt = $db->prepare("SELECT * FROM rooms WHERE id = ?");
            $room_stmt->execute([$room_id]);
            $room = $room_stmt->fetch();
            
            if (!$room) {
                throw new Exception("Room not found");
            }
            
            // Calculate nights and total
            $nights = (strtotime($check_out) - strtotime($check_in)) / (60 * 60 * 24);
            if ($nights <= 0) {
                throw new Exception("Invalid dates - check-out must be after check-in");
            }
            $total = $room['price_per_night'] * $nights;
            
            // Generate booking reference
            $booking_ref = 'WK' . date('Ymd') . rand(1000, 9999);
            
            // Check which columns exist in your bookings table
            // This is a safer INSERT without ip_address
            $booking_stmt = $db->prepare("
                INSERT INTO bookings (
                    booking_reference, 
                    guest_name, 
                    guest_email, 
                    guest_phone,
                    room_id, 
                    check_in_date, 
                    check_out_date, 
                    adults, 
                    children,
                    room_rate, 
                    total_amount, 
                    advance_paid,
                    booking_source, 
                    booking_status,
                    checked_in_at, 
                    checked_in_by,
                    id_proof_type, 
                    id_proof_number, 
                    room_key_given,
                    special_requests
                ) VALUES (
                    ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?,
                    'walk_in', 'checked_in',
                    NOW(), ?,
                    ?, ?, 1,
                    ?
                )
            ");
            
            $booking_stmt->execute([
                $booking_ref,
                $guest_name,
                $guest_email,
                $guest_phone,
                $room_id,
                $check_in,
                $check_out,
                $adults,
                $children,
                $room['price_per_night'],
                $total,
                $advance_paid,
                $_SESSION['admin_id'],
                $id_proof_type,
                $id_proof_number,
                $notes
            ]);
            
            $booking_id = $db->lastInsertId();
            
            // Update room status
            $update_room = $db->prepare("UPDATE rooms SET status = 'occupied' WHERE id = ?");
            $update_room->execute([$room_id]);
            
            // Record payment if any
            if ($advance_paid > 0) {
                $payment_ref = 'PAY' . date('Ymd') . rand(1000, 9999);
                
                // Check if payments table has received_by column
                $payment = $db->prepare("
                    INSERT INTO payments (
                        booking_id, 
                        payment_reference, 
                        amount, 
                        payment_method, 
                        received_by, 
                        notes
                    ) VALUES (?, ?, ?, ?, ?, ?)
                ");
                
                $payment->execute([
                    $booking_id, 
                    $payment_ref, 
                    $advance_paid, 
                    $payment_method, 
                    $_SESSION['admin_id'],
                    'Walk-in advance payment'
                ]);
            }
            
            $db->commit();
            
            $message = "Guest checked in successfully! Room " . $room['room_number'] . " assigned. Booking #: " . $booking_ref;
            
            // Clear form
            $_POST = [];
            
        } catch (Exception $e) {
            $db->rollBack();
            $error = "Check-in failed: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>

<div class="walkin-page">
    <h2>Walk-in Guest Check-in</h2>
    
    <?php if ($message): ?>
    <div class="alert alert-success"><?php echo $message; ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h3>New Walk-in Guest</h3>
        </div>
        <div class="card-body">
            <form method="POST" class="walkin-form">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Select Room *</label>
                        <select name="room_id" id="room_id" required onchange="calculateTotal()">
                            <option value="">-- Choose Room --</option>
                            <?php foreach ($rooms as $room): ?>
                            <option value="<?php echo $room['id']; ?>" 
                                    data-price="<?php echo $room['price_per_night']; ?>"
                                    data-room="<?php echo $room['room_number']; ?>"
                                <?php echo (isset($_POST['room_id']) && $_POST['room_id'] == $room['id']) ? 'selected' : ''; ?>>
                                Room <?php echo $room['room_number']; ?> - <?php echo $room['name']; ?> 
                                ($<?php echo number_format($room['price_per_night'], 2); ?>/night)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group col-md-6">
                        <label>Guest Name *</label>
                        <input type="text" name="guest_name" required 
                               value="<?php echo htmlspecialchars($_POST['guest_name'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Email *</label>
                        <input type="email" name="guest_email" required 
                               value="<?php echo htmlspecialchars($_POST['guest_email'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group col-md-6">
                        <label>Phone</label>
                        <input type="text" name="guest_phone" 
                               value="<?php echo htmlspecialchars($_POST['guest_phone'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Check-in Date *</label>
                        <input type="date" name="check_in" id="check_in" required 
                               value="<?php echo htmlspecialchars($_POST['check_in'] ?? date('Y-m-d')); ?>"
                               min="<?php echo date('Y-m-d'); ?>" onchange="calculateTotal()">
                    </div>
                    
                    <div class="form-group col-md-4">
                        <label>Check-out Date *</label>
                        <input type="date" name="check_out" id="check_out" required 
                               value="<?php echo htmlspecialchars($_POST['check_out'] ?? date('Y-m-d', strtotime('+1 day'))); ?>"
                               min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" onchange="calculateTotal()">
                    </div>
                    
                    <div class="form-group col-md-2">
                        <label>Adults</label>
                        <input type="number" name="adults" min="1" max="10" 
                               value="<?php echo htmlspecialchars($_POST['adults'] ?? 1); ?>">
                    </div>
                    
                    <div class="form-group col-md-2">
                        <label>Children</label>
                        <input type="number" name="children" min="0" max="10" 
                               value="<?php echo htmlspecialchars($_POST['children'] ?? 0); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>ID Proof Type</label>
                        <select name="id_proof_type">
                            <option value="">-- Select --</option>
                            <option value="passport" <?php echo (isset($_POST['id_proof_type']) && $_POST['id_proof_type'] == 'passport') ? 'selected' : ''; ?>>Passport</option>
                            <option value="driving_license" <?php echo (isset($_POST['id_proof_type']) && $_POST['id_proof_type'] == 'driving_license') ? 'selected' : ''; ?>>Driving License</option>
                            <option value="national_id" <?php echo (isset($_POST['id_proof_type']) && $_POST['id_proof_type'] == 'national_id') ? 'selected' : ''; ?>>National ID</option>
                            <option value="other" <?php echo (isset($_POST['id_proof_type']) && $_POST['id_proof_type'] == 'other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group col-md-4">
                        <label>ID Proof Number</label>
                        <input type="text" name="id_proof_number" 
                               value="<?php echo htmlspecialchars($_POST['id_proof_number'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group col-md-4">
                        <label>Room Key</label>
                        <div style="padding-top: 10px;">
                            <label>
                                <input type="checkbox" name="room_key_given" value="1" checked disabled> 
                                Key will be given at check-in
                            </label>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Advance Payment ($)</label>
                        <input type="number" name="advance_paid" id="advance_paid" step="0.01" min="0"
                               value="<?php echo htmlspecialchars($_POST['advance_paid'] ?? 0); ?>"
                               oninput="updateBalance()">
                    </div>
                    
                    <div class="form-group col-md-4">
                        <label>Payment Method</label>
                        <select name="payment_method" id="payment_method">
                            <option value="cash" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'cash') ? 'selected' : ''; ?>>Cash</option>
                            <option value="card" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'card') ? 'selected' : ''; ?>>Credit/Debit Card</option>
                            <option value="bank_transfer" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'bank_transfer') ? 'selected' : ''; ?>>Bank Transfer</option>
                        </select>
                    </div>
                    
                    <div class="form-group col-md-4">
                        <label>Total Amount</label>
                        <input type="text" id="total_amount" class="form-control" readonly value="$0.00">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group col-md-12">
                        <label>Special Requests / Notes</label>
                        <textarea name="notes" rows="3"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-success" style="padding: 12px 40px;">
                        <i class="fa fa-sign-in"></i> Check In Walk-in Guest
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function calculateTotal() {
    const roomSelect = document.getElementById('room_id');
    const checkIn = document.getElementById('check_in').value;
    const checkOut = document.getElementById('check_out').value;
    const totalDisplay = document.getElementById('total_amount');
    
    if (!roomSelect.value || !checkIn || !checkOut) {
        totalDisplay.value = '$0.00';
        return;
    }
    
    // Get selected option and its data-price attribute
    const selectedOption = roomSelect.options[roomSelect.selectedIndex];
    const pricePerNight = parseFloat(selectedOption.dataset.price || 0);
    
    if (pricePerNight > 0) {
        // Calculate nights
        const start = new Date(checkIn);
        const end = new Date(checkOut);
        const nights = Math.ceil((end - start) / (1000 * 60 * 60 * 24));
        
        if (nights > 0) {
            const total = pricePerNight * nights;
            totalDisplay.value = '$' + total.toFixed(2);
        }
    }
}

function updateBalance() {
    // This function can be expanded if needed
    calculateTotal();
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    calculateTotal();
});
</script>

<style>
.walkin-page {
    padding: 20px;
}

.walkin-page h2 {
    margin-bottom: 30px;
}

.walkin-form {
    max-width: 1000px;
}

.form-row {
    display: flex;
    flex-wrap: wrap;
    margin-right: -10px;
    margin-left: -10px;
    margin-bottom: 15px;
}

.form-group {
    padding: 0 10px;
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: 500;
    color: #495057;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 14px;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #fe0000;
}

.form-actions {
    margin-top: 30px;
    text-align: center;
}

.col-md-2 { width: 16.666%; }
.col-md-4 { width: 33.333%; }
.col-md-6 { width: 50%; }
.col-md-12 { width: 100%; }

@media (max-width: 768px) {
    .col-md-2, .col-md-4, .col-md-6, .col-md-12 {
        width: 100%;
    }
}
</style>

<?php require_once 'includes/admin_footer.php'; ?>