<?php
// public/booking/book.php - WITH DEPOSIT OPTION
$page_title = 'Complete Your Booking';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

// Start session for error messages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get parameters
$room_id = isset($_GET['room_id']) ? (int)$_GET['room_id'] : 0;
$check_in = $_GET['check_in'] ?? '';
$check_out = $_GET['check_out'] ?? '';
$guests = isset($_GET['guests']) ? (int)$_GET['guests'] : 2;

// Validate required parameters
if (!$room_id || !$check_in || !$check_out) {
    $_SESSION['booking_errors'] = ["Missing booking information. Please try again."];
    header('Location: availability.php');
    exit;
}

// Get room details
$stmt = $db->prepare("SELECT * FROM rooms WHERE id = ? AND is_available = 1");
$stmt->execute([$room_id]);
$room = $stmt->fetch();

if (!$room) {
    $_SESSION['booking_errors'] = ["Room not found or not available"];
    header('Location: ../rooms.php');
    exit;
}

// Validate dates
$today = date('Y-m-d');
if ($check_in < $today) {
    $_SESSION['booking_errors'] = ["Check-in date cannot be in the past"];
    header("Location: availability.php?check_in=$check_in&check_out=$check_out&guests=$guests");
    exit;
}

if ($check_out <= $check_in) {
    $_SESSION['booking_errors'] = ["Check-out date must be after check-in date"];
    header("Location: availability.php?check_in=$check_in&check_out=$check_out&guests=$guests");
    exit;
}

// Calculate nights and total
$nights = (strtotime($check_out) - strtotime($check_in)) / (60 * 60 * 24);
if ($nights <= 0) {
    $_SESSION['booking_errors'] = ["Invalid date range"];
    header("Location: availability.php?check_in=$check_in&check_out=$check_out&guests=$guests");
    exit;
}

$subtotal = $room['price_per_night'] * $nights;
$tax = $subtotal * 0.10; // 10% tax
$total = $subtotal + $tax;
$min_deposit = $total * 0.20; // 20% minimum deposit
$full_deposit = $total; // Full payment

// Get user data if logged in
$user = null;
if (isset($_SESSION['user_id'])) {
    $user_stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $user_stmt->execute([$_SESSION['user_id']]);
    $user = $user_stmt->fetch();
}

// Get any previous form data or errors
$form_data = $_SESSION['booking_data'] ?? [];
$errors = $_SESSION['booking_errors'] ?? [];
unset($_SESSION['booking_data']);
unset($_SESSION['booking_errors']);

include '../includes/header.php';
?>

<div class="back_re">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="title">
                    <h2>Complete Your Booking</h2>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 50px 0;">
    <div class="row">
        <!-- Booking Form Column -->
        <div class="col-md-8">
            <div style="background: white; border-radius: 10px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                
                <!-- Display errors if any -->
                <?php if (!empty($errors)): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                    <ul style="margin: 0; padding-left: 20px;">
                        <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <!-- Login Prompt for Guests -->
                <?php if (!isset($_SESSION['user_id'])): ?>
                <div style="background: #e7f3ff; border: 1px solid #b8daff; color: #004085; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                    <strong>⚠️ Already have an account?</strong> 
                    <a href="login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" style="color: #004085; font-weight: bold;">Login</a> 
                    to book faster and track your bookings in one place.
                </div>
                <?php endif; ?>
                
                <!-- Booking Form -->
                <form method="POST" action="process-booking.php" id="bookingForm">
                    
                    <!-- Hidden fields to pass data -->
                    <input type="hidden" name="room_id" value="<?php echo $room_id; ?>">
                    <input type="hidden" name="check_in" value="<?php echo $check_in; ?>">
                    <input type="hidden" name="check_out" value="<?php echo $check_out; ?>">
                    <input type="hidden" name="adults" value="<?php echo $guests; ?>">
                    <input type="hidden" name="children" value="0">
                    <input type="hidden" name="total_amount" id="total_amount" value="<?php echo $total; ?>">
                    
                    <h3 style="margin-bottom: 20px;">Guest Information</h3>
                    
                    <!-- Personal Details -->
                    <div class="row">
                        <div class="col-md-6" style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 500;">Full Name *</label>
                            <input type="text" name="guest_name" required 
                                   style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;"
                                   value="<?php echo htmlspecialchars($form_data['guest_name'] ?? ($user ? $user['first_name'] . ' ' . $user['last_name'] : '')); ?>">
                        </div>
                        
                        <div class="col-md-6" style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 500;">Email Address *</label>
                            <input type="email" name="guest_email" required 
                                   style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;"
                                   value="<?php echo htmlspecialchars($form_data['guest_email'] ?? ($user ? $user['email'] : '')); ?>">
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 500;">Phone Number</label>
                        <input type="tel" name="guest_phone" 
                               style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;"
                               value="<?php echo htmlspecialchars($form_data['guest_phone'] ?? ($user ? ($user['phone'] ?? '') : '')); ?>">
                    </div>
                    
                    <!-- PAYMENT SECTION -->
                    <h3 style="margin: 30px 0 20px;">Payment Options</h3>
                    
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                        <p style="margin-bottom: 15px;"><strong>Total Amount: $<?php echo number_format($total, 2); ?></strong></p>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: flex; align-items: center; margin-bottom: 15px; padding: 15px; border: 2px solid #ddd; border-radius: 8px; cursor: pointer; transition: all 0.3s;" 
                                   onmouseover="this.style.borderColor='#fe0000'" 
                                   onmouseout="this.style.borderColor=this.querySelector('input').checked ? '#fe0000' : '#ddd'"
                                   onclick="document.getElementById('deposit_full').checked = false; document.getElementById('deposit_custom_container').style.display = 'none'; document.getElementById('advance_paid').value = <?php echo $min_deposit; ?>; updatePaymentSummary();">
                                <input type="radio" name="payment_option" value="deposit" id="deposit_min" checked style="margin-right: 15px; width: 20px; height: 20px;" 
                                       onchange="document.getElementById('deposit_full').checked = false; document.getElementById('deposit_custom_container').style.display = 'none'; document.getElementById('advance_paid').value = <?php echo $min_deposit; ?>; updatePaymentSummary();">
                                <div>
                                    <strong>Pay Deposit (20%) - $<?php echo number_format($min_deposit, 2); ?></strong>
                                    <p style="margin: 5px 0 0; color: #666; font-size: 13px;">Pay only 20% now, remaining $<?php echo number_format($total - $min_deposit, 2); ?> at check-in</p>
                                </div>
                            </label>
                            
                            <label style="display: flex; align-items: center; margin-bottom: 15px; padding: 15px; border: 2px solid #ddd; border-radius: 8px; cursor: pointer; transition: all 0.3s;"
                                   onmouseover="this.style.borderColor='#fe0000'" 
                                   onmouseout="this.style.borderColor=this.querySelector('input').checked ? '#fe0000' : '#ddd'"
                                   onclick="document.getElementById('deposit_min').checked = false; document.getElementById('deposit_custom_container').style.display = 'none'; document.getElementById('advance_paid').value = <?php echo $full_deposit; ?>; updatePaymentSummary();">
                                <input type="radio" name="payment_option" value="full" id="deposit_full" style="margin-right: 15px; width: 20px; height: 20px;"
                                       onchange="document.getElementById('deposit_min').checked = false; document.getElementById('deposit_custom_container').style.display = 'none'; document.getElementById('advance_paid').value = <?php echo $full_deposit; ?>; updatePaymentSummary();">
                                <div>
                                    <strong>Pay in Full - $<?php echo number_format($full_deposit, 2); ?></strong>
                                    <p style="margin: 5px 0 0; color: #666; font-size: 13px;">Pay entire amount now and enjoy a 5% discount on your next stay</p>
                                </div>
                            </label>
                            
                            <label style="display: flex; align-items: center; margin-bottom: 15px; padding: 15px; border: 2px solid #ddd; border-radius: 8px; cursor: pointer; transition: all 0.3s;"
                                   onmouseover="this.style.borderColor='#fe0000'" 
                                   onmouseout="this.style.borderColor=this.querySelector('input').checked ? '#fe0000' : '#ddd'"
                                   onclick="document.getElementById('deposit_min').checked = false; document.getElementById('deposit_full').checked = false; document.getElementById('deposit_custom_container').style.display = 'block';">
                                <input type="radio" name="payment_option" value="custom" id="deposit_custom" style="margin-right: 15px; width: 20px; height: 20px;"
                                       onchange="document.getElementById('deposit_min').checked = false; document.getElementById('deposit_full').checked = false; document.getElementById('deposit_custom_container').style.display = 'block';">
                                <div>
                                    <strong>Custom Amount</strong>
                                    <p style="margin: 5px 0 0; color: #666; font-size: 13px;">Enter your own deposit amount</p>
                                </div>
                            </label>
                        </div>
                        
                        <!-- Custom deposit input -->
                        <div id="deposit_custom_container" style="display: none; margin-top: 15px; padding: 20px; background: white; border-radius: 8px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 500;">Enter Deposit Amount ($)</label>
                            <input type="number" id="custom_deposit" name="custom_deposit" min="<?php echo $min_deposit; ?>" max="<?php echo $total; ?>" step="0.01" 
                                   style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;"
                                   onchange="document.getElementById('advance_paid').value = this.value; updatePaymentSummary();">
                            <p style="margin: 5px 0 0; color: #666; font-size: 12px;">Minimum deposit: $<?php echo number_format($min_deposit, 2); ?>, Maximum: $<?php echo number_format($total, 2); ?></p>
                        </div>
                        
                        <!-- Hidden field for advance payment -->
                        <input type="hidden" name="advance_paid" id="advance_paid" value="<?php echo $min_deposit; ?>">
                        
                        <!-- Payment Method -->
                        <div style="margin-top: 30px;">
                            <h4 style="margin-bottom: 15px;">Payment Method</h4>
                            <select name="payment_method" id="payment_method" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; margin-bottom: 20px;">
                                <option value="">-- Select Payment Method --</option>
                                <option value="card">Credit / Debit Card</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="cash">Cash (Pay at Hotel)</option>
                            </select>
                        </div>
                        
                        <!-- Credit Card Details (shown only when card is selected) -->
                        <div id="card_details" style="display: none; margin-top: 20px; padding: 20px; background: white; border-radius: 8px;">
                            <h4 style="margin-bottom: 15px;">Card Details</h4>
                            <div style="margin-bottom: 15px;">
                                <label style="display: block; margin-bottom: 5px;">Card Number</label>
                                <input type="text" name="card_number" placeholder="1234 5678 9012 3456" maxlength="19" 
                                       style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;">
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6" style="margin-bottom: 15px;">
                                    <label style="display: block; margin-bottom: 5px;">Expiry Date</label>
                                    <input type="text" name="card_expiry" placeholder="MM/YY" maxlength="5"
                                           style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;">
                                </div>
                                <div class="col-md-6" style="margin-bottom: 15px;">
                                    <label style="display: block; margin-bottom: 5px;">CVV</label>
                                    <input type="text" name="card_cvv" placeholder="123" maxlength="4"
                                           style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;">
                                </div>
                            </div>
                            
                            <div style="margin-bottom: 15px;">
                                <label style="display: block; margin-bottom: 5px;">Cardholder Name</label>
                                <input type="text" name="card_name" placeholder="Name on card"
                                       style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;">
                            </div>
                        </div>
                        
                        <!-- Payment Summary -->
                        <div style="margin-top: 20px; padding: 15px; background: #e7f3ff; border-radius: 8px;">
                            <h4 style="margin-bottom: 10px;">Payment Summary</h4>
                            <table style="width: 100%;">
                                <tr>
                                    <td>Total Amount:</td>
                                    <td class="text-right">$<?php echo number_format($total, 2); ?></td>
                                </tr>
                                <tr>
                                    <td>Pay Now:</td>
                                    <td class="text-right"><strong style="color: #fe0000;" id="pay_now_display">$<?php echo number_format($min_deposit, 2); ?></strong></td>
                                </tr>
                                <tr>
                                    <td>Pay at Hotel:</td>
                                    <td class="text-right" id="pay_later_display">$<?php echo number_format($total - $min_deposit, 2); ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Special Requests -->
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 500;">Special Requests (Optional)</label>
                        <textarea name="special_requests" rows="4" 
                                  style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;"><?php echo htmlspecialchars($form_data['special_requests'] ?? ''); ?></textarea>
                    </div>
                    
                    <!-- Booking Summary -->
                    <h3 style="margin: 30px 0 20px;">Booking Summary</h3>
                    
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Room:</strong> <?php echo htmlspecialchars($room['name']); ?></p>
                                <p><strong>Check In:</strong> <?php echo date('F d, Y', strtotime($check_in)); ?></p>
                                <p><strong>Check Out:</strong> <?php echo date('F d, Y', strtotime($check_out)); ?></p>
                                <p><strong>Nights:</strong> <?php echo $nights; ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Room Rate:</strong> $<?php echo number_format($room['price_per_night'], 2); ?>/night</p>
                                <p><strong>Subtotal:</strong> $<?php echo number_format($subtotal, 2); ?></p>
                                <p><strong>Tax (10%):</strong> $<?php echo number_format($tax, 2); ?></p>
                                <p><strong style="color: #fe0000;">Total:</strong> <strong style="color: #fe0000; font-size: 20px;">$<?php echo number_format($total, 2); ?></strong></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Terms and Conditions -->
                    <div style="margin-bottom: 20px;">
                        <label style="display: flex; align-items: center;">
                            <input type="checkbox" name="terms" required style="margin-right: 10px;">
                            <span>I agree to the <a href="../terms.php" style="color: #fe0000;">Terms & Conditions</a> and cancellation policy</span>
                        </label>
                    </div>
                    
                    <!-- Submit Button -->
                    <button type="submit" 
                            style="background: #fe0000; color: white; padding: 15px 30px; border: none; border-radius: 5px; width: 100%; font-size: 18px; font-weight: bold; cursor: pointer;">
                        Confirm & Pay Now
                    </button>
                    
                </form>
            </div>
        </div>
        
        <!-- Room Summary Column -->
        <div class="col-md-4">
            <div style="background: white; border-radius: 10px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); position: sticky; top: 100px;">
                <h4 style="margin-bottom: 15px;">Your Room</h4>
                <img src="../assets/images/<?php echo $room['featured_image']; ?>" 
                     style="width: 100%; border-radius: 8px; margin-bottom: 15px;">
                <h5 style="margin-bottom: 10px;"><?php echo htmlspecialchars($room['name']); ?></h5>
                <p style="color: #666; font-size: 14px;"><?php echo $room['short_description']; ?></p>
                
                <hr style="margin: 20px 0;">
                
                <h4 style="margin-bottom: 15px;">Price Details</h4>
                <table style="width: 100%;">
                    <tr>
                        <td style="padding: 5px 0;">Room Rate:</td>
                        <td style="text-align: right;">$<?php echo number_format($room['price_per_night'], 2); ?> x <?php echo $nights; ?> nights</td>
                    </tr>
                    <tr>
                        <td style="padding: 5px 0;">Subtotal:</td>
                        <td style="text-align: right;">$<?php echo number_format($subtotal, 2); ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 5px 0;">Tax (10%):</td>
                        <td style="text-align: right;">$<?php echo number_format($tax, 2); ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 10px 0; font-weight: bold;">Total:</td>
                        <td style="text-align: right; font-weight: bold; color: #fe0000; font-size: 18px;">$<?php echo number_format($total, 2); ?></td>
                    </tr>
                </table>
                
                <hr style="margin: 20px 0;">
                
                <div style="font-size: 13px; color: #666;">
                    <p><i class="fa fa-check-circle" style="color: #28a745;"></i> Free cancellation up to 24 hours before check-in</p>
                    <p><i class="fa fa-check-circle" style="color: #28a745;"></i> Secure payment with SSL encryption</p>
                    <p><i class="fa fa-check-circle" style="color: #28a745;"></i> No hidden fees</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Show/hide card details based on payment method
document.getElementById('payment_method').addEventListener('change', function() {
    const cardDetails = document.getElementById('card_details');
    if (this.value === 'card') {
        cardDetails.style.display = 'block';
    } else {
        cardDetails.style.display = 'none';
    }
});

// Update payment summary
function updatePaymentSummary() {
    const advancePaid = document.getElementById('advance_paid').value;
    const total = <?php echo $total; ?>;
    const payNowDisplay = document.getElementById('pay_now_display');
    const payLaterDisplay = document.getElementById('pay_later_display');
    
    payNowDisplay.textContent = '$' + parseFloat(advancePaid).toFixed(2);
    payLaterDisplay.textContent = '$' + (total - parseFloat(advancePaid)).toFixed(2);
}

// Handle custom deposit
document.getElementById('deposit_custom').addEventListener('change', function() {
    if (this.checked) {
        document.getElementById('deposit_custom_container').style.display = 'block';
    }
});

document.getElementById('custom_deposit').addEventListener('input', function() {
    document.getElementById('advance_paid').value = this.value;
    updatePaymentSummary();
});

// Format card number with spaces
document.querySelector('input[name="card_number"]').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\s/g, '').replace(/\D/g, '').substring(0, 16);
    let parts = [];
    for (let i = 0; i < value.length; i += 4) {
        parts.push(value.substring(i, i + 4));
    }
    e.target.value = parts.join(' ');
});

// Format expiry date
document.querySelector('input[name="card_expiry"]').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '').substring(0, 4);
    if (value.length > 2) {
        e.target.value = value.substring(0, 2) + '/' + value.substring(2);
    }
});

// Form validation
document.getElementById('bookingForm').addEventListener('submit', function(e) {
    const paymentMethod = document.getElementById('payment_method').value;
    const advancePaid = parseFloat(document.getElementById('advance_paid').value);
    const minDeposit = <?php echo $min_deposit; ?>;
    const total = <?php echo $total; ?>;
    
    if (!paymentMethod) {
        e.preventDefault();
        alert('Please select a payment method');
        return;
    }
    
    if (advancePaid < minDeposit || advancePaid > total) {
        e.preventDefault();
        alert('Please enter a valid deposit amount between $' + minDeposit.toFixed(2) + ' and $' + total.toFixed(2));
        return;
    }
    
    if (paymentMethod === 'card') {
        const cardNumber = document.querySelector('input[name="card_number"]').value.replace(/\s/g, '');
        const cardExpiry = document.querySelector('input[name="card_expiry"]').value;
        const cardCvv = document.querySelector('input[name="card_cvv"]').value;
        const cardName = document.querySelector('input[name="card_name"]').value;
        
        if (cardNumber.length < 16) {
            e.preventDefault();
            alert('Please enter a valid card number');
            return;
        }
        
        if (!cardExpiry.match(/^\d{2}\/\d{2}$/)) {
            e.preventDefault();
            alert('Please enter a valid expiry date (MM/YY)');
            return;
        }
        
        if (cardCvv.length < 3) {
            e.preventDefault();
            alert('Please enter a valid CVV');
            return;
        }
        
        if (!cardName) {
            e.preventDefault();
            alert('Please enter the cardholder name');
            return;
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>