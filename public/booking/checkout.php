<?php
// public/booking/checkout.php
$page_title = 'Checkout';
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

// Get cart items
$stmt = $db->prepare("SELECT * FROM booking_cart WHERE session_id = ? ORDER BY added_at DESC");
$stmt->execute([$cart_id]);
$cart_items = $stmt->fetchAll();

if (empty($cart_items)) {
    header("Location: cart.php");
    exit;
}

// Calculate cart totals
$cart_total = 0;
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
$min_deposit = $grand_total * 0.20;

// Get user data if logged in
$user = null;
if (isset($_SESSION['user_id'])) {
    $user_stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $user_stmt->execute([$_SESSION['user_id']]);
    $user = $user_stmt->fetch();
}

// Get any previous form data or errors
$form_data = $_SESSION['checkout_data'] ?? [];
$errors = $_SESSION['checkout_errors'] ?? [];
unset($_SESSION['checkout_data']);
unset($_SESSION['checkout_errors']);

include '../includes/header.php';
?>

<div class="back_re">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="title">
                    <h2>Checkout</h2>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 50px 0;">
    <?php if (!empty($errors)): ?>
    <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
        <ul style="margin: 0; padding-left: 20px;">
            <?php foreach ($errors as $error): ?>
            <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>
    
    <div class="row">
        <!-- Checkout Form -->
        <div class="col-md-8">
            <div style="background: white; border-radius: 10px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                
                <!-- Login Prompt -->
                <?php if (!isset($_SESSION['user_id'])): ?>
                <div style="background: #e7f3ff; border: 1px solid #b8daff; color: #004085; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                    <strong>⚠️ Already have an account?</strong> 
                    <a href="login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" style="color: #004085; font-weight: bold;">Login</a> 
                    for faster checkout.
                </div>
                <?php endif; ?>
                
                <form method="POST" action="process-payment.php" id="paymentForm">
                    
                    <h3 style="margin-bottom: 20px;">Guest Information</h3>
                    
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
                        <label style="display: block; margin-bottom: 8px; font-weight: 500;">Phone Number *</label>
                        <input type="tel" name="guest_phone" required 
                               style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;"
                               value="<?php echo htmlspecialchars($form_data['guest_phone'] ?? ($user ? ($user['phone'] ?? '') : '')); ?>">
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 500;">Address (Optional)</label>
                        <input type="text" name="address" 
                               style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;"
                               value="<?php echo htmlspecialchars($form_data['address'] ?? ''); ?>">
                    </div>
                    
                    <h3 style="margin: 30px 0 20px;">Payment Options</h3>
                    
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                        
                        <!-- Payment Amount Selection -->
                        <div style="margin-bottom: 25px;">
                            <p style="margin-bottom: 15px;"><strong>Total Amount: $<?php echo number_format($grand_total, 2); ?></strong></p>
                            
                            <label style="display: flex; align-items: center; margin-bottom: 15px; padding: 15px; border: 2px solid #ddd; border-radius: 8px; cursor: pointer; transition: all 0.3s;" 
                                   onmouseover="this.style.borderColor='#fe0000'" 
                                   onmouseout="this.style.borderColor=this.querySelector('input').checked ? '#fe0000' : '#ddd'">
                                <input type="radio" name="payment_option" value="deposit" id="deposit_min" checked style="margin-right: 15px; width: 20px; height: 20px;">
                                <div>
                                    <strong>Pay Deposit (20%) - $<?php echo number_format($min_deposit, 2); ?></strong>
                                    <p style="margin: 5px 0 0; color: #666; font-size: 13px;">Balance of $<?php echo number_format($grand_total - $min_deposit, 2); ?> due at check-in</p>
                                </div>
                            </label>
                            
                            <label style="display: flex; align-items: center; margin-bottom: 15px; padding: 15px; border: 2px solid #ddd; border-radius: 8px; cursor: pointer; transition: all 0.3s;"
                                   onmouseover="this.style.borderColor='#fe0000'" 
                                   onmouseout="this.style.borderColor=this.querySelector('input').checked ? '#fe0000' : '#ddd'">
                                <input type="radio" name="payment_option" value="full" id="deposit_full" style="margin-right: 15px; width: 20px; height: 20px;">
                                <div>
                                    <strong>Pay in Full - $<?php echo number_format($grand_total, 2); ?></strong>
                                    <p style="margin: 5px 0 0; color: #666; font-size: 13px;">Pay entire amount now and get 5% off your next stay</p>
                                </div>
                            </label>
                        </div>
                        
                        <!-- Hidden field for payment amount -->
                        <input type="hidden" name="payment_amount" id="payment_amount" value="<?php echo $min_deposit; ?>">
                        
                        <!-- Payment Method -->
                        <div style="margin-top: 25px;">
                            <h4 style="margin-bottom: 15px;">Payment Method</h4>
                            
                            <label style="display: flex; align-items: center; margin-bottom: 15px; padding: 15px; border: 2px solid #ddd; border-radius: 8px; cursor: pointer;">
                                <input type="radio" name="payment_method" value="card" id="method_card" checked style="margin-right: 15px; width: 20px; height: 20px;">
                                <div>
                                    <strong>Credit / Debit Card</strong>
                                    <p style="margin: 5px 0 0; color: #666; font-size: 13px;">Pay securely with Visa, Mastercard, Amex</p>
                                </div>
                            </label>
                            
                            <label style="display: flex; align-items: center; margin-bottom: 15px; padding: 15px; border: 2px solid #ddd; border-radius: 8px; cursor: pointer;">
                                <input type="radio" name="payment_method" value="bank_transfer" id="method_bank" style="margin-right: 15px; width: 20px; height: 20px;">
                                <div>
                                    <strong>Bank Transfer</strong>
                                    <p style="margin: 5px 0 0; color: #666; font-size: 13px;">Bank details will be provided after booking</p>
                                </div>
                            </label>
                            
                            <label style="display: flex; align-items: center; margin-bottom: 15px; padding: 15px; border: 2px solid #ddd; border-radius: 8px; cursor: pointer;">
                                <input type="radio" name="payment_method" value="cash" id="method_cash" style="margin-right: 15px; width: 20px; height: 20px;">
                                <div>
                                    <strong>Cash at Hotel</strong>
                                    <p style="margin: 5px 0 0; color: #666; font-size: 13px;">Pay upon arrival (booking held for 24 hours)</p>
                                </div>
                            </label>
                        </div>
                        
                        <!-- Credit Card Details -->
                        <div id="card_details" style="margin-top: 25px; padding: 20px; background: white; border-radius: 8px;">
                            <h4 style="margin-bottom: 15px;">Card Details</h4>
                            
                            <div style="margin-bottom: 15px;">
                                <label style="display: block; margin-bottom: 5px;">Card Number</label>
                                <input type="text" name="card_number" id="card_number" placeholder="1234 5678 9012 3456" maxlength="19"
                                       style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;">
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6" style="margin-bottom: 15px;">
                                    <label style="display: block; margin-bottom: 5px;">Expiry Date</label>
                                    <input type="text" name="card_expiry" id="card_expiry" placeholder="MM/YY" maxlength="5"
                                           style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;">
                                </div>
                                <div class="col-md-6" style="margin-bottom: 15px;">
                                    <label style="display: block; margin-bottom: 5px;">CVV</label>
                                    <input type="text" name="card_cvv" id="card_cvv" placeholder="123" maxlength="4"
                                           style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;">
                                </div>
                            </div>
                            
                            <div style="margin-bottom: 15px;">
                                <label style="display: block; margin-bottom: 5px;">Cardholder Name</label>
                                <input type="text" name="card_name" id="card_name" placeholder="Name on card"
                                       style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;">
                            </div>
                        </div>
                        
                        <!-- Special Requests -->
                        <div style="margin-top: 25px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 500;">Special Requests (Optional)</label>
                            <textarea name="special_requests" rows="4" 
                                      style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;"><?php echo htmlspecialchars($form_data['special_requests'] ?? ''); ?></textarea>
                        </div>
                        
                        <!-- Terms -->
                        <div style="margin-top: 20px;">
                            <label style="display: flex; align-items: center;">
                                <input type="checkbox" name="terms" required style="margin-right: 10px;">
                                <span>I agree to the <a href="../terms.php" style="color: #fe0000;">Terms & Conditions</a> and understand that booking is confirmed only after payment is processed</span>
                            </label>
                        </div>
                        
                        <!-- Submit Button -->
                        <button type="submit" id="submitBtn" style="background: #fe0000; color: white; padding: 15px 30px; border: none; border-radius: 5px; width: 100%; font-size: 18px; font-weight: bold; cursor: pointer; margin-top: 30px;">
                            Pay & Confirm Booking
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Order Summary -->
        <div class="col-md-4">
            <div style="background: white; border-radius: 10px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); position: sticky; top: 100px;">
                <h4 style="margin-bottom: 20px;">Your Order</h4>
                
                <?php foreach ($cart_items as $item): ?>
                <div style="padding: 10px 0; border-bottom: 1px solid #eee;">
                    <div style="display: flex; justify-content: space-between;">
                        <div>
                            <strong><?php echo $item['room_name']; ?></strong>
                            <span style="color: #666; font-size: 12px;"> x<?php echo $item['quantity']; ?></span>
                        </div>
                        <div>$<?php echo number_format($item['subtotal'], 2); ?></div>
                    </div>
                    <div style="color: #666; font-size: 12px;">
                        <?php echo date('M d', strtotime($item['check_in_date'])); ?> - 
                        <?php echo date('M d, Y', strtotime($item['check_out_date'])); ?>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <div style="padding: 15px 0;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                        <span>Subtotal:</span>
                        <span>$<?php echo number_format($cart_total, 2); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                        <span>Tax (10%):</span>
                        <span>$<?php echo number_format($tax, 2); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-top: 10px; padding-top: 10px; border-top: 2px solid #ddd; font-size: 20px; font-weight: bold;">
                        <span>Total:</span>
                        <span style="color: #fe0000;">$<?php echo number_format($grand_total, 2); ?></span>
                    </div>
                </div>
                
                <div style="background: #e7f3ff; padding: 15px; border-radius: 5px; font-size: 13px;">
                    <p style="margin: 0 0 5px;"><strong>Important:</strong></p>
                    <ul style="margin: 0; padding-left: 20px;">
                        <li>Booking confirmed only after payment</li>
                        <li>Free cancellation up to 24 hours before check-in</li>
                        <li>Secure payment with SSL encryption</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Handle payment option change
document.querySelectorAll('input[name="payment_option"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const total = <?php echo $grand_total; ?>;
        const minDeposit = <?php echo $min_deposit; ?>;
        
        if (this.value === 'deposit') {
            document.getElementById('payment_amount').value = minDeposit;
        } else if (this.value === 'full') {
            document.getElementById('payment_amount').value = total;
        }
    });
});

// Show/hide card details based on payment method
document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const cardDetails = document.getElementById('card_details');
        if (this.value === 'card') {
            cardDetails.style.display = 'block';
        } else {
            cardDetails.style.display = 'none';
        }
    });
});

// Format card number
document.getElementById('card_number').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\s/g, '').replace(/\D/g, '').substring(0, 16);
    let parts = [];
    for (let i = 0; i < value.length; i += 4) {
        parts.push(value.substring(i, i + 4));
    }
    e.target.value = parts.join(' ');
});

// Format expiry date
document.getElementById('card_expiry').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '').substring(0, 4);
    if (value.length > 2) {
        e.target.value = value.substring(0, 2) + '/' + value.substring(2);
    }
});

// Form validation
document.getElementById('paymentForm').addEventListener('submit', function(e) {
    const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
    const paymentAmount = parseFloat(document.getElementById('payment_amount').value);
    
    if (paymentMethod === 'card') {
        const cardNumber = document.getElementById('card_number').value.replace(/\s/g, '');
        const cardExpiry = document.getElementById('card_expiry').value;
        const cardCvv = document.getElementById('card_cvv').value;
        const cardName = document.getElementById('card_name').value;
        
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
    
    // Disable submit button to prevent double submission
    document.getElementById('submitBtn').disabled = true;
    document.getElementById('submitBtn').innerHTML = 'Processing Payment...';
});
</script>

<?php include '../includes/footer.php'; ?>