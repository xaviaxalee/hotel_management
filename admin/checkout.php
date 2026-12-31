<?php
// admin/checkout.php
$page_title = 'Check-Out Guest';
require_once 'includes/admin_header.php';

$message = '';
$error = '';

// Get currently checked-in guests
$guests = $db->query("
    SELECT b.*, r.name as room_name, r.room_number,
           DATEDIFF(NOW(), b.check_in_date) as nights_stayed,
           (SELECT COALESCE(SUM(total), 0) FROM folio_charges WHERE booking_id = b.id) as extra_charges
    FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    WHERE b.booking_status = 'checked_in'
    ORDER BY b.check_out_date ASC
")->fetchAll();

// Process checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'])) {
    $booking_id = $_POST['booking_id'];
    $payment_method = $_POST['payment_method'] ?? 'cash';
    $amount_paid = $_POST['amount_paid'] ?? 0;
    $notes = $_POST['notes'] ?? '';
    
    try {
        $db->beginTransaction();
        
        // Get booking details
        $booking = $db->prepare("SELECT * FROM bookings WHERE id = ?")->execute([$booking_id])->fetch();
        
        // Update booking
        $update = $db->prepare("
            UPDATE bookings SET 
                booking_status = 'checked_out',
                checked_out_at = NOW(),
                checked_out_by = ?
            WHERE id = ?
        ");
        $update->execute([$_SESSION['admin_id'], $booking_id]);
        
        // Update room status
        $room_update = $db->prepare("UPDATE rooms SET status = 'cleaning' WHERE room_number = ?");
        $room_update->execute([$booking['room_number']]);
        
        // Record payment if any
        if ($amount_paid > 0) {
            $payment_ref = 'PAY' . date('Ymd') . rand(1000, 9999);
            $payment = $db->prepare("
                INSERT INTO payments (booking_id, payment_reference, amount, payment_method, notes, received_by)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $payment->execute([$booking_id, $payment_ref, $amount_paid, $payment_method, $notes, $_SESSION['admin_id']]);
        }
        
        $db->commit();
        $message = "Guest checked out successfully!";
        
        // Refresh the list
        $guests = $db->query("
            SELECT b.*, r.name as room_name, r.room_number
            FROM bookings b
            JOIN rooms r ON b.room_id = r.id
            WHERE b.booking_status = 'checked_in'
            ORDER BY b.check_out_date ASC
        ")->fetchAll();
        
    } catch (Exception $e) {
        $db->rollBack();
        $error = "Checkout failed: " . $e->getMessage();
    }
}
?>

<div class="checkout-page">
    <h2>Check-Out Guest</h2>
    
    <?php if ($message): ?>
    <div class="alert alert-success"><?php echo $message; ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (empty($guests)): ?>
    <div class="card">
        <p style="text-align: center; padding: 40px; color: #666;">No guests currently checked in.</p>
    </div>
    <?php else: ?>
        <?php foreach ($guests as $guest): 
            $total_bill = $guest['total_amount'] + ($guest['extra_charges'] ?? 0);
            $balance = $total_bill - $guest['advance_paid'];
        ?>
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-header">
                <h3>Room <?php echo $guest['room_number']; ?> - <?php echo htmlspecialchars($guest['guest_name']); ?></h3>
                <span class="badge">Check-out: <?php echo date('M d, Y', strtotime($guest['check_out_date'])); ?></span>
            </div>
            
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table">
                            <tr>
                                <td><strong>Booking Reference:</strong></td>
                                <td>#<?php echo $guest['booking_reference']; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Room:</strong></td>
                                <td><?php echo $guest['room_name']; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Check-in Date:</strong></td>
                                <td><?php echo date('M d, Y', strtotime($guest['check_in_date'])); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Nights Stayed:</strong></td>
                                <td><?php echo $guest['nights_stayed']; ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table">
                            <tr>
                                <td><strong>Room Charges:</strong></td>
                                <td>$<?php echo number_format($guest['total_amount'], 2); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Extra Charges:</strong></td>
                                <td>$<?php echo number_format($guest['extra_charges'] ?? 0, 2); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Total Bill:</strong></td>
                                <td>$<?php echo number_format($total_bill, 2); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Advance Paid:</strong></td>
                                <td>$<?php echo number_format($guest['advance_paid'], 2); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Balance Due:</strong></td>
                                <td><strong style="color: #dc3545;">$<?php echo number_format($balance, 2); ?></strong></td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <?php if ($balance > 0): ?>
                <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
                    <h4>Process Payment</h4>
                    <form method="POST" class="form-row" onsubmit="return confirm('Confirm check-out for this guest?');">
                        <input type="hidden" name="booking_id" value="<?php echo $guest['id']; ?>">
                        
                        <div class="form-group" style="flex: 1;">
                            <label>Payment Method</label>
                            <select name="payment_method" required>
                                <option value="cash">Cash</option>
                                <option value="card">Credit/Debit Card</option>
                                <option value="bank_transfer">Bank Transfer</option>
                            </select>
                        </div>
                        
                        <div class="form-group" style="flex: 1;">
                            <label>Amount Paid</label>
                            <input type="number" name="amount_paid" step="0.01" value="<?php echo $balance; ?>" required>
                        </div>
                        
                        <div class="form-group" style="flex: 1;">
                            <label>Notes</label>
                            <input type="text" name="notes" placeholder="Optional">
                        </div>
                        
                        <div class="form-group" style="display: flex; align-items: flex-end;">
                            <button type="submit" class="btn btn-success">Process Checkout</button>
                        </div>
                    </form>
                </div>
                <?php else: ?>
                <div style="margin-top: 20px; text-align: right;">
                    <form method="POST" onsubmit="return confirm('Confirm check-out for this guest?');">
                        <input type="hidden" name="booking_id" value="<?php echo $guest['id']; ?>">
                        <input type="hidden" name="amount_paid" value="0">
                        <button type="submit" class="btn btn-success">Check Out (No Payment Due)</button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<style>
.checkout-page {
    padding: 20px;
}

.checkout-page h2 {
    margin-bottom: 30px;
}

.table {
    width: 100%;
}

.table td {
    padding: 8px 0;
}

.form-row {
    display: flex;
    gap: 15px;
    align-items: flex-end;
}

@media (max-width: 768px) {
    .form-row {
        flex-direction: column;
    }
}
</style>

<?php require_once 'includes/admin_footer.php'; ?>