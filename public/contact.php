<?php
// public/contact.php
$page_title = 'Contact Us';
$meta_description = 'Get in touch with Grand Hotel. We\'re here to help with any questions or booking inquiries.';
$body_class = 'inner_page';

require_once 'includes/db_connect.php';

// Include validation class
require_once dirname(__DIR__) . '/includes/classes/Validation.php';

$message_sent = false;
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $message = $_POST['message'] ?? '';
    
    // Validate input
    $validation = new Validation();
    $data = [
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'message' => $message
    ];
    
    $rules = [
        'name' => 'required|min:2|max:100',
        'email' => 'required|email',
        'message' => 'required|min:10|max:1000'
    ];
    
    if ($validation->validate($data, $rules)) {
        // Save to database
        $query = "INSERT INTO contact_messages (name, email, phone, message, ip_address, user_agent) 
                  VALUES (:name, :email, :phone, :message, :ip, :ua)";
        
        $stmt = $db->prepare($query);
        $result = $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':phone' => $phone,
            ':message' => $message,
            ':ip' => $_SERVER['REMOTE_ADDR'],
            ':ua' => $_SERVER['HTTP_USER_AGENT']
        ]);
        
        if ($result) {
            $message_sent = true;
            
            // Optional: Send email notification
            // mail($hotel_email, "New Contact Message from $name", $message, "From: $email");
        } else {
            $error_message = 'Failed to send message. Please try again.';
        }
    } else {
        $errors = $validation->allErrors();
        $error_message = implode(' ', $errors);
    }
}

include 'includes/header.php';
?>

<div class="back_re">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="title">
                    <h2>Contact Us</h2>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- contact -->
<div class="contact">
    <div class="container">
        <?php if ($message_sent): ?>
        <div class="alert alert-success" style="background:#d4edda; color:#155724; padding:15px; border-radius:5px; margin-bottom:20px;">
            <strong>Thank you for contacting us!</strong> We'll get back to you within 24 hours.
        </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
        <div class="alert alert-danger" style="background:#f8d7da; color:#721c24; padding:15px; border-radius:5px; margin-bottom:20px;">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-6">
                <form id="request" class="main_form" method="POST" action="">
                    <div class="row">
                        <div class="col-md-12">
                            <input class="contactus" placeholder="Name" type="text" name="name" required 
                                   value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"> 
                        </div>
                        <div class="col-md-12">
                            <input class="contactus" placeholder="Email" type="email" name="email" required 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"> 
                        </div>
                        <div class="col-md-12">
                            <input class="contactus" placeholder="Phone Number" type="tel" name="phone" 
                                   value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">                          
                        </div>
                        <div class="col-md-12">
                            <textarea class="textarea" placeholder="Message" name="message" required><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                        </div>
                        <div class="col-md-12">
                            <button class="send_btn" type="submit">Send Message</button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="col-md-6">
                <div class="map_main">
                    <div class="map-responsive">
                        <iframe src="https://www.google.com/maps/embed/v1/place?key=AIzaSyA0s1a7phLN0iaD6-UE7m4qP-z21pH0eSc&amp;q=Eiffel+Tower+Paris+France" width="600" height="400" frameborder="0" style="border:0; width: 100%;" allowfullscreen=""></iframe>
                    </div>
                </div>
                
                <div class="contact-info" style="margin-top:30px; padding:20px; background:#f8f9fa; border-radius:10px;">
                    <h3 style="margin-bottom:20px;">Get in Touch</h3>
                    <p style="margin-bottom:10px;"><i class="fa fa-map-marker" style="color:#fe0000; width:25px;"></i> <?php echo $hotel_address; ?></p>
                    <p style="margin-bottom:10px;"><i class="fa fa-phone" style="color:#fe0000; width:25px;"></i> <?php echo $hotel_phone; ?></p>
                    <p style="margin-bottom:10px;"><i class="fa fa-envelope" style="color:#fe0000; width:25px;"></i> <?php echo $hotel_email; ?></p>
                    <p style="margin-bottom:10px;"><i class="fa fa-globe" style="color:#fe0000; width:25px;"></i> www.grandhotel.com</p>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- end contact -->

<?php include 'includes/footer.php'; ?>