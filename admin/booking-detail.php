<?php
// admin/booking-detail.php
$page_title = 'Booking Details';
require_once 'includes/admin_header.php';

$id = $_GET['id'] ?? 0;

if (!$id) {
    header('Location: bookings.php');
    exit;
}

// Get booking details
$stmt = $db->prepare("
    SELECT b.*, r.name as room_name, r.room_number, r.featured_image,
           u.first_name as staff_first, u.last_name as staff_last
    FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    LEFT JOIN users u ON b.checked_in_by = u.id
    WHERE b.id = ?
");
$stmt->execute([$id]);
$booking = $stmt->fetch();

if (!$booking) {
    header('Location: bookings.php');
    exit;
}

// Get folio charges
$charges = $db->prepare("
    SELECT * FROM folio_charges 
    WHERE booking_id = ? 
    ORDER BY created_at DESC
");
$charges->execute([$id]);
$folio_charges = $charges->fetchAll();

// Get payments
$payments = $db->prepare("
    SELECT * FROM payments 
    WHERE booking_id = ? 
    ORDER BY received_at DESC
");
$payments->execute([$id]);
$payment_list = $payments->fetchAll();

// Calculate totals
$total_charges = $booking['total_amount'];
foreach ($folio_charges as $charge) {
    $total_charges += $charge['total'];
}

$total_paid = $booking['advance_paid'];
foreach ($payment_list as $payment) {
    $total_paid += $payment['amount'];
}

$balance = $total_charges - $total_paid;
?>

<div class="booking-detail">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h2>Booking Details - #<?php echo $booking['booking_reference']; ?></h2>
        <div>
            <a href="bookings.php" class="btn">← Back to Bookings</a>
            <?php if ($booking['booking_status'] == 'pending'): ?>
            <a href="booking-confirm.php?id=<?php echo $booking['id']; ?>" class="btn btn-success">Confirm Booking</a>
            <?php endif; ?>
            <?php if ($booking['booking_status'] == 'confirmed'): ?>
            <a href="checkin.php?search=<?php echo $booking['booking_reference']; ?>" class="btn btn-primary">Check In</a>
            <?php endif; ?>
            <?php if ($booking['booking_status'] == 'checked_in'): ?>
            <a href="checkout.php" class="btn btn-warning">Check Out</a>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            <!-- Guest Information -->
            <div class="card">
                <div class="card-header">
                    <h3>Guest Information</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Name:</strong> <?php echo htmlspecialchars($booking['guest_name']); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($booking['guest_email']); ?></p>
                            <p><strong>Phone:</strong> <?php echo htmlspecialchars($booking['guest_phone'] ?? 'Not provided'); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Booking Source:</strong> <?php echo ucfirst($booking['booking_source']); ?></p>
                            <p><strong>Booked On:</strong> <?php echo date('M d, Y h:i A', strtotime($booking['created_at'])); ?></p>
                            <?php if ($booking['checked_in_at']): ?>
                            <p><strong>Checked In:</strong> <?php echo date('M d, Y h:i A', strtotime($booking['checked_in_at'])); ?></p>
                            <p><strong>Checked In By:</strong> <?php echo $booking['staff_first'] . ' ' . $booking['staff_last']; ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if ($booking['special_requests']): ?>
                    <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #eee;">
                        <strong>Special Requests:</strong><br>
                        <p style="background: #f8f9fa; padding: 10px; border-radius: 5px;"><?php echo nl2br(htmlspecialchars($booking['special_requests'])); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Room Information -->
            <div class="card">
                <div class="card-header">
                    <h3>Room Information</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <img src="../public/assets/images/<?php echo $booking['featured_image']; ?>" style="width: 100%; border-radius: 5px;">
                        </div>
                        <div class="col-md-9">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Room:</strong> <?php echo $booking['room_name']; ?></p>
                                    <p><strong>Room Number:</strong> <?php echo $booking['room_number'] ?? 'Not assigned'; ?></p>
                                    <p><strong>Check In:</strong> <?php echo date('M d, Y', strtotime($booking['check_in_date'])); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Check Out:</strong> <?php echo date('M d, Y', strtotime($booking['check_out_date'])); ?></p>
                                    <p><strong>Nights:</strong> <?php echo $booking['total_nights']; ?></p>
                                    <p><strong>Guests:</strong> <?php echo $booking['adults']; ?> Adults, <?php echo $booking['children']; ?> Children</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Folio Charges -->
            <div class="card">
                <div class="card-header">
                    <h3>Folio Charges</h3>
                    <button class="btn btn-sm btn-primary" onclick="showAddChargeModal()">Add Charge</button>
                </div>
                <div class="card-body">
                    <?php if (empty($folio_charges)): ?>
                    <p style="text-align: center; color: #666;">No additional charges</p>
                    <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Type</th>
                                <th>Qty</th>
                                <th>Price</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($folio_charges as $charge): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($charge['charge_date'])); ?></td>
                                <td><?php echo htmlspecialchars($charge['description']); ?></td>
                                <td><?php echo ucfirst($charge['charge_type']); ?></td>
                                <td><?php echo $charge['quantity']; ?></td>
                                <td>$<?php echo number_format($charge['unit_price'], 2); ?></td>
                                <td>$<?php echo number_format($charge['total'], 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <!-- Payment Summary -->
            <div class="card">
                <div class="card-header">
                    <h3>Payment Summary</h3>
                </div>
                <div class="card-body">
                    <table style="width: 100%;">
                        <tr>
                            <td>Room Charges:</td>
                            <td class="text-right">$<?php echo number_format($booking['total_amount'], 2); ?></td>
                        </tr>
                        <tr>
                            <td>Extra Charges:</td>
                            <td class="text-right">$<?php echo number_format($total_charges - $booking['total_amount'], 2); ?></td>
                        </tr>
                        <tr style="border-top: 1px solid #eee;">
                            <td><strong>Total Bill:</strong></td>
                            <td class="text-right"><strong>$<?php echo number_format($total_charges, 2); ?></strong></td>
                        </tr>
                        <tr>
                            <td>Advance Paid:</td>
                            <td class="text-right">$<?php echo number_format($booking['advance_paid'], 2); ?></td>
                        </tr>
                        <tr>
                            <td>Additional Payments:</td>
                            <td class="text-right">$<?php echo number_format($total_paid - $booking['advance_paid'], 2); ?></td>
                        </tr>
                        <tr style="border-top: 2px solid #333;">
                            <td><strong>Balance Due:</strong></td>
                            <td class="text-right"><strong style="color: <?php echo $balance > 0 ? '#dc3545' : '#28a745'; ?>;">
                                $<?php echo number_format($balance, 2); ?>
                            </strong></td>
                        </tr>
                    </table>
                    
                    <?php if ($balance > 0): ?>
                    <div style="margin-top: 20px;">
                        <button class="btn btn-success" style="width: 100%;" onclick="showPaymentModal()">
                            Record Payment
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Payment History -->
            <div class="card">
                <div class="card-header">
                    <h3>Payment History</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($payment_list)): ?>
                    <p style="text-align: center; color: #666;">No payments recorded</p>
                    <?php else: ?>
                    <table style="width: 100%;">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Method</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payment_list as $payment): ?>
                            <tr>
                                <td><?php echo date('M d', strtotime($payment['received_at'])); ?></td>
                                <td><?php echo ucfirst($payment['payment_method']); ?></td>
                                <td class="text-right">$<?php echo number_format($payment['amount'], 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Status Timeline -->
            <div class="card">
                <div class="card-header">
                    <h3>Booking Timeline</h3>
                </div>
                <div class="card-body">
                    <ul style="list-style: none; padding: 0;">
                        <li style="margin-bottom: 15px;">
                            <strong style="color: #28a745;">✓ Booking Created</strong><br>
                            <small style="color: #666;"><?php echo date('M d, Y h:i A', strtotime($booking['created_at'])); ?></small>
                        </li>
                        
                        <?php if ($booking['checked_in_at']): ?>
                        <li style="margin-bottom: 15px;">
                            <strong style="color: #17a2b8;">✓ Checked In</strong><br>
                            <small style="color: #666;"><?php echo date('M d, Y h:i A', strtotime($booking['checked_in_at'])); ?></small>
                        </li>
                        <?php endif; ?>
                        
                        <?php if ($booking['checked_out_at']): ?>
                        <li style="margin-bottom: 15px;">
                            <strong style="color: #6c757d;">✓ Checked Out</strong><br>
                            <small style="color: #666;"><?php echo date('M d, Y h:i A', strtotime($booking['checked_out_at'])); ?></small>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Charge Modal -->
<div id="chargeModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
    <div style="background: white; max-width: 500px; margin: 50px auto; padding: 30px; border-radius: 10px;">
        <h3 style="margin-bottom: 20px;">Add Charge</h3>
        
        <form method="POST" action="add-charge.php">
            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
            
            <div class="form-group">
                <label>Description *</label>
                <input type="text" name="description" required>
            </div>
            
            <div class="form-group">
                <label>Charge Type *</label>
                <select name="charge_type" required>
                    <option value="restaurant">Restaurant</option>
                    <option value="bar">Bar</option>
                    <option value="spa">Spa</option>
                    <option value="laundry">Laundry</option>
                    <option value="mini_bar">Mini Bar</option>
                    <option value="other">Other</option>
                </select>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Quantity</label>
                        <input type="number" name="quantity" value="1" min="1">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Unit Price ($) *</label>
                        <input type="number" name="unit_price" step="0.01" required>
                    </div>
                </div>
            </div>
            
            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                <button type="button" class="btn" onclick="hideChargeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Charge</button>
            </div>
        </form>
    </div>
</div>

<!-- Payment Modal -->
<div id="paymentModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
    <div style="background: white; max-width: 400px; margin: 50px auto; padding: 30px; border-radius: 10px;">
        <h3 style="margin-bottom: 20px;">Record Payment</h3>
        
        <form method="POST" action="add-payment.php">
            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
            
            <div class="form-group">
                <label>Amount *</label>
                <input type="number" name="amount" step="0.01" value="<?php echo $balance; ?>" required>
            </div>
            
            <div class="form-group">
                <label>Payment Method *</label>
                <select name="payment_method" required>
                    <option value="cash">Cash</option>
                    <option value="card">Credit/Debit Card</option>
                    <option value="bank_transfer">Bank Transfer</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Notes</label>
                <input type="text" name="notes" placeholder="Optional">
            </div>
            
            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                <button type="button" class="btn" onclick="hidePaymentModal()">Cancel</button>
                <button type="submit" class="btn btn-success">Record Payment</button>
            </div>
        </form>
    </div>
</div>

<script>
function showAddChargeModal() {
    document.getElementById('chargeModal').style.display = 'block';
}

function hideChargeModal() {
    document.getElementById('chargeModal').style.display = 'none';
}

function showPaymentModal() {
    document.getElementById('paymentModal').style.display = 'block';
}

function hidePaymentModal() {
    document.getElementById('paymentModal').style.display = 'none';
}
</script>

<?php require_once 'includes/admin_footer.php'; ?>