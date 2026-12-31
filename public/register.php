<?php
// public/register.php
$page_title = 'Register';
require_once 'includes/db_connect.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: profile.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($first_name)) $errors[] = 'First name is required';
    if (empty($last_name)) $errors[] = 'Last name is required';
    if (empty($email)) $errors[] = 'Email is required';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format';
    if (empty($password)) $errors[] = 'Password is required';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters';
    if ($password !== $confirm_password) $errors[] = 'Passwords do not match';
    
    // Check if email exists
    if (empty($errors)) {
        $check = $db->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'Email already registered';
        }
    }
    
    // Register user
    if (empty($errors)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $username = strtolower($first_name . '.' . $last_name) . rand(100, 999);
        
        $stmt = $db->prepare("INSERT INTO users (username, email, password_hash, first_name, last_name, phone, role_id, branch_id) VALUES (?, ?, ?, ?, ?, ?, 15, 1)");
        
        if ($stmt->execute([$username, $email, $password_hash, $first_name, $last_name, $phone])) {
            // Auto login
            $_SESSION['user_id'] = $db->lastInsertId();
            $_SESSION['user_name'] = $first_name . ' ' . $last_name;
            $_SESSION['user_email'] = $email;
            
            header('Location: profile.php');
            exit;
        } else {
            $errors[] = 'Registration failed. Please try again.';
        }
    }
}

include 'includes/header.php';
?>

<div class="back_re">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="title">
                    <h2>Create an Account</h2>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 50px 0;">
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div style="background: #f8f9fa; padding: 40px; border-radius: 10px;">
                <?php if (!empty($errors)): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                    <ul style="margin: 0; padding-left: 20px;">
                        <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6" style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 500;">First Name *</label>
                            <input type="text" name="first_name" required 
                                   style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;"
                                   value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>">
                        </div>
                        
                        <div class="col-md-6" style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 500;">Last Name *</label>
                            <input type="text" name="last_name" required 
                                   style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;"
                                   value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 500;">Email Address *</label>
                        <input type="email" name="email" required 
                               style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;"
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 500;">Phone Number</label>
                        <input type="tel" name="phone" 
                               style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;"
                               value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6" style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 500;">Password *</label>
                            <input type="password" name="password" required 
                                   style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;">
                            <small style="color: #666;">Minimum 6 characters</small>
                        </div>
                        
                        <div class="col-md-6" style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 500;">Confirm Password *</label>
                            <input type="password" name="confirm_password" required 
                                   style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>
                    </div>
                    
                    <button type="submit" 
                            style="background: #fe0000; color: white; padding: 14px 30px; border: none; border-radius: 5px; width: 100%; font-size: 16px; font-weight: bold; cursor: pointer;">
                        Register
                    </button>
                </form>
                
                <div style="margin-top: 30px; text-align: center;">
                    Already have an account? <a href="login.php" style="color: #fe0000; text-decoration: none;">Login here</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>