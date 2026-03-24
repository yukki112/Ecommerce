<?php
require_once 'config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Personal Information
    $fullname = trim($_POST['fullname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $birthdate = $_POST['birthdate'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $promo_code = trim($_POST['promo_code'] ?? '');
    
    // Payment Methods (multiple)
    $payment_methods = $_POST['payment_methods'] ?? [];
    
    // Payment Details
    $gcash_number = trim($_POST['gcash_number'] ?? '');
    $maya_number = trim($_POST['maya_number'] ?? '');
    $card_number = trim($_POST['card_number'] ?? '');
    $card_expiry = trim($_POST['card_expiry'] ?? '');
    $card_cvv = trim($_POST['card_cvv'] ?? '');
    $card_name = trim($_POST['card_name'] ?? '');
    
    // Address fields
    $region_code = $_POST['region'] ?? '';
    $region_name = $_POST['region_name'] ?? '';
    $province_code = $_POST['province'] ?? '';
    $province_name = $_POST['province_name'] ?? '';
    $city_code = $_POST['city'] ?? '';
    $city_name = $_POST['city_name'] ?? '';
    $barangay = $_POST['barangay'] ?? '';
    $zip_code = trim($_POST['zip_code'] ?? '');
    $street_address = trim($_POST['street_address'] ?? '');
    
    // Validation array
    $errors = [];
    
    // ========== PERSONAL INFORMATION VALIDATION ==========
    if (empty($fullname)) $errors[] = 'Full name is required';
    if (empty($username)) $errors[] = 'Username is required';
    if (empty($email)) $errors[] = 'Email is required';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format';
    if (empty($phone)) $errors[] = 'Phone number is required';
    if (empty($birthdate)) $errors[] = 'Date of birth is required';
    if (empty($password)) $errors[] = 'Password is required';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters';
    if ($password !== $confirm_password) $errors[] = 'Passwords do not match';
    
    // ========== ADDRESS VALIDATION ==========
    if (empty($region_code)) $errors[] = 'Please select a region';
    if (empty($province_code)) $errors[] = 'Please select a province';
    if (empty($city_code)) $errors[] = 'Please select a city/municipality';
    if (empty($barangay)) $errors[] = 'Please select a barangay';
    if (empty($zip_code)) $errors[] = 'Please enter your zip code';
    if (!empty($zip_code) && !preg_match('/^\d{4}$/', $zip_code)) $errors[] = 'Zip code must be 4 digits';
    
    // ========== PAYMENT VALIDATION ==========
    if (empty($payment_methods)) {
        $errors[] = 'Please select at least one payment method';
    }
    
    // Validate GCash if selected
    if (in_array('gcash', $payment_methods)) {
        if (empty($gcash_number)) {
            $errors[] = 'GCash number is required';
        } else {
            $gcash_digits = preg_replace('/\D/', '', $gcash_number);
            if (strlen($gcash_digits) !== 11) {
                $errors[] = 'GCash number must be 11 digits';
            }
        }
    }
    
    // Validate Maya if selected
    if (in_array('maya', $payment_methods)) {
        if (empty($maya_number)) {
            $errors[] = 'Maya number is required';
        } else {
            $maya_digits = preg_replace('/\D/', '', $maya_number);
            if (strlen($maya_digits) !== 11) {
                $errors[] = 'Maya number must be 11 digits';
            }
        }
    }
    
    // Validate Credit Card if selected
    if (in_array('credit_card', $payment_methods)) {
        if (empty($card_number)) {
            $errors[] = 'Credit card number is required';
        } else {
            $card_digits = preg_replace('/\D/', '', $card_number);
            if (strlen($card_digits) !== 16) {
                $errors[] = 'Credit card number must be 16 digits';
            }
        }
        if (empty($card_expiry)) {
            $errors[] = 'Credit card expiry date is required';
        } elseif (!preg_match('/^\d{2}\/\d{2}$/', $card_expiry)) {
            $errors[] = 'Expiry date must be in MM/YY format';
        }
        if (empty($card_cvv)) {
            $errors[] = 'Credit card CVV is required';
        } elseif (!preg_match('/^\d{3,4}$/', $card_cvv)) {
            $errors[] = 'CVV must be 3 or 4 digits';
        }
        if (empty($card_name)) {
            $errors[] = 'Cardholder name is required';
        }
    }
    
    // ========== IMAGE UPLOAD ==========
    $profile_image = null;
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['profile_image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $upload_dir = 'uploads/profiles/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $profile_image = $upload_dir . uniqid() . '_' . basename($filename);
            move_uploaded_file($_FILES['profile_image']['tmp_name'], $profile_image);
        } else {
            $errors[] = 'Invalid image format. Allowed: JPG, JPEG, PNG, GIF';
        }
    }
    
    // ========== DATABASE CHECKS ==========
    if (empty($errors)) {
        $conn = getConnection();
        
        // Check if username exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Username already taken';
        }
        
        // Check if email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Email already registered';
        }
        
        $conn->close();
    }
    
    // ========== INSERT USER ==========
    if (empty($errors)) {
        $conn = getConnection();
        
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $user_id = 'CDL-' . strtoupper(uniqid());
        $role = 'customer'; // Auto-assign customer role
        
        // Insert user
        $stmt = $conn->prepare("INSERT INTO users (user_id, fullname, username, email, phone, birthdate, password, profile_image, promo_code, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssssss", $user_id, $fullname, $username, $email, $phone, $birthdate, $hashed_password, $profile_image, $promo_code, $role);
        
        if ($stmt->execute()) {
            $user_db_id = $stmt->insert_id;
            
            // Insert address
            $stmt2 = $conn->prepare("INSERT INTO addresses (user_id, address_type, region_code, region_name, province_code, province_name, city_code, city_name, barangay, zip_code, street_address) VALUES (?, 'billing', ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt2->bind_param("isssssssss", $user_db_id, $region_code, $region_name, $province_code, $province_name, $city_code, $city_name, $barangay, $zip_code, $street_address);
            $stmt2->execute();
            
            // Insert payment methods (multiple)
            $stmt3 = $conn->prepare("INSERT INTO payment_methods (user_id, payment_type, account_details, is_default) VALUES (?, ?, ?, ?)");
            
            $is_default = 1;
            foreach ($payment_methods as $method) {
                $account_details = '';
                
                if ($method === 'gcash') {
                    $account_details = $gcash_number;
                } elseif ($method === 'maya') {
                    $account_details = $maya_number;
                } elseif ($method === 'credit_card') {
                    $account_details = json_encode([
                        'card_number' => substr(preg_replace('/\D/', '', $card_number), -4),
                        'card_expiry' => $card_expiry,
                        'card_name' => $card_name
                    ]);
                } elseif ($method === 'cod') {
                    $account_details = 'Cash on Delivery';
                }
                
                $stmt3->bind_param("issi", $user_db_id, $method, $account_details, $is_default);
                $stmt3->execute();
                $is_default = 0; // Only first is default
            }
            
            // Set session
            $_SESSION['user_id'] = $user_db_id;
            $_SESSION['username'] = $username;
            $_SESSION['fullname'] = $fullname;
            $_SESSION['email'] = $email;
            $_SESSION['role'] = $role;
            
            $success = "Registration successful! Welcome to Clair de lune, " . htmlspecialchars($fullname) . "! You are now registered as a customer. Redirecting...";
            
            // Close statements
            $stmt3->close();
            $stmt2->close();
            $stmt->close();
            $conn->close();
            
            header("refresh:2;url=login.php");
        } else {
            $errors[] = 'Registration failed. Please try again.';
            $conn->close();
        }
    }
    
    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Clair de lune | Register</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700;800&family=Quicksand:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="auth-page dream-light">
    <div class="theme-toggle-container">
        <button class="theme-toggle-btn" id="themeToggle">
            <div class="toggle-track">
                <div class="toggle-thumb">
                    <i class="fas fa-sun dream-icon-light"></i>
                    <i class="fas fa-moon dream-icon-dark"></i>
                </div>
            </div>
            <span class="theme-text">Dream Light</span>
        </button>
    </div>
    
    <div class="auth-container">
        <div class="auth-card">
            <div class="brand-header">
                <div class="company-logo">
                    <img src="assets/images/logo.png" alt="Clair de lune" class="logo-image">
                </div>
                <div class="logo-mark">
                    <i class="fas fa-moon"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-feather-alt"></i>
                </div>
                <h1>Clair de lune</h1>
                <p class="tagline">light of the moon</p>
            </div>
            
            <div class="auth-form-wrapper scrollable-form">
                <div class="form-header">
                    <h2>begin your journey</h2>
                    <div class="decor-line"></div>
                </div>
                
                <?php if ($error): ?>
                    <div class="error-message"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="success-message"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <div class="step-indicators">
                    <div class="step active" data-step="1">
                        <div class="step-number">1</div>
                        <div class="step-label">Personal Info</div>
                    </div>
                    <div class="step" data-step="2">
                        <div class="step-number">2</div>
                        <div class="step-label">Address</div>
                    </div>
                    <div class="step" data-step="3">
                        <div class="step-number">3</div>
                        <div class="step-label">Payment</div>
                    </div>
                </div>
                
                <form id="registerForm" method="POST" enctype="multipart/form-data">
                    <!-- STEP 1: Personal Information -->
                    <div class="form-step" id="step1">
                        <div class="input-group">
                            <label for="regFullname">full name</label>
                            <div class="input-icon">
                                <i class="fas fa-user"></i>
                                <input type="text" id="regFullname" name="fullname" placeholder="Luna Belle" required>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label for="regUsername">username</label>
                            <div class="input-icon">
                                <i class="fas fa-at"></i>
                                <input type="text" id="regUsername" name="username" placeholder="lunabelle" required>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label for="regEmail">email address</label>
                            <div class="input-icon">
                                <i class="fas fa-envelope"></i>
                                <input type="email" id="regEmail" name="email" placeholder="luna@clairdelune.com" required>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label for="regPhone">phone number</label>
                            <div class="input-icon">
                                <i class="fas fa-phone"></i>
                                <input type="tel" id="regPhone" name="phone" placeholder="+63 912 345 6789" required>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label for="regBirthdate">date of birth</label>
                            <div class="input-icon">
                                <i class="fas fa-calendar-alt"></i>
                                <input type="date" id="regBirthdate" name="birthdate" required>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label for="regPassword">password</label>
                            <div class="input-icon">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="regPassword" name="password" placeholder="create your dream key" required>
                                <i class="fas fa-eye-slash toggle-password" data-target="regPassword"></i>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label for="regConfirmPassword">confirm password</label>
                            <div class="input-icon">
                                <i class="fas fa-check-circle"></i>
                                <input type="password" id="regConfirmPassword" name="confirm_password" placeholder="confirm your dream key" required>
                                <i class="fas fa-eye-slash toggle-password" data-target="regConfirmPassword"></i>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label for="profileImage">profile image</label>
                            <div class="input-icon">
                                <i class="fas fa-camera"></i>
                                <input type="file" id="profileImage" name="profile_image" accept="image/*">
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label for="regPromoCode">promo / referral code</label>
                            <div class="input-icon">
                                <i class="fas fa-tag"></i>
                                <input type="text" id="regPromoCode" name="promo_code" placeholder="Optional">
                            </div>
                        </div>
                    </div>
                    
                    <!-- STEP 2: Address Information -->
                    <div class="form-step" id="step2" style="display: none;">
                        <div class="input-group">
                            <label for="region">region</label>
                            <div class="input-icon">
                                <i class="fas fa-map-marker-alt"></i>
                                <select id="region" name="region" required>
                                    <option value="">Select Region</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label for="province">province</label>
                            <div class="input-icon">
                                <i class="fas fa-map"></i>
                                <select id="province" name="province" required disabled>
                                    <option value="">Select Province</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label for="city">city / municipality</label>
                            <div class="input-icon">
                                <i class="fas fa-city"></i>
                                <select id="city" name="city" required disabled>
                                    <option value="">Select City</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label for="barangay">barangay</label>
                            <div class="input-icon">
                                <i class="fas fa-home"></i>
                                <select id="barangay" name="barangay" required disabled>
                                    <option value="">Select Barangay</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label for="zipCode">zip code</label>
                            <div class="input-icon">
                                <i class="fas fa-mail-bulk"></i>
                                <input type="text" id="zipCode" name="zip_code" placeholder="Enter 4-digit zip code" maxlength="4" required>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label for="streetAddress">street address / building / house number</label>
                            <div class="input-icon">
                                <i class="fas fa-building"></i>
                                <input type="text" id="streetAddress" name="street_address" placeholder="123 Dream Avenue, Building 5">
                            </div>
                        </div>
                    </div>
                    
<!-- In register.php - Replace the payment section in STEP 3 -->
<!-- STEP 3: Payment Information -->
<div class="form-step" id="step3" style="display: none;">
    <div class="input-group">
        <label>payment methods</label>
        <div class="payment-options-grid">
            <label class="payment-option-card">
                <input type="checkbox" name="payment_methods[]" value="gcash" class="payment-checkbox">
                <div class="payment-card-content">
                    <img src="assets/images/gcash-logo.png" alt="GCash" class="payment-logo">
                    <span class="payment-name">GCash</span>
                </div>
            </label>
            
            <label class="payment-option-card">
                <input type="checkbox" name="payment_methods[]" value="maya" class="payment-checkbox">
                <div class="payment-card-content">
                    <img src="assets/images/maya-logo.png" alt="Maya" class="payment-logo">
                    <span class="payment-name">Maya</span>
                </div>
            </label>
            
            <label class="payment-option-card">
                <input type="checkbox" name="payment_methods[]" value="credit_card" class="payment-checkbox">
                <div class="payment-card-content">
                    <img src="assets/images/credit-card-logo.png" alt="Credit Card" class="payment-logo">
                    <span class="payment-name">Credit Card</span>
                </div>
            </label>
            
            <label class="payment-option-card">
                <input type="checkbox" name="payment_methods[]" value="cod" class="payment-checkbox">
                <div class="payment-card-content">
                    <img src="assets/images/cod-logo.png" alt="Cash on Delivery" class="payment-logo">
                    <span class="payment-name">Cash on Delivery</span>
                </div>
            </label>
        </div>
    </div>
    
    <!-- Account Details Section (only for selected non-COD methods) -->
    <div id="accountDetailsContainer" style="display: none;">
        <div class="input-group" id="gcashDetails" style="display: none;">
            <label for="gcashNumber">GCash Number</label>
            <div class="input-icon">
                <i class="fas fa-mobile-alt"></i>
                <input type="text" id="gcashNumber" name="gcash_number" placeholder="0917 123 4567">
            </div>
        </div>
        
        <div class="input-group" id="mayaDetails" style="display: none;">
            <label for="mayaNumber">Maya Number</label>
            <div class="input-icon">
                <i class="fas fa-mobile-alt"></i>
                <input type="text" id="mayaNumber" name="maya_number" placeholder="0917 123 4567">
            </div>
        </div>
        
        <div class="input-group" id="creditCardDetails" style="display: none;">
            <label>Credit Card Details</label>
            <div class="credit-card-form">
                <div class="input-icon">
                    <i class="fas fa-credit-card"></i>
                    <input type="text" id="cardNumber" name="card_number" placeholder="Card Number">
                </div>
                <div class="card-row">
                    <div class="input-icon half">
                        <i class="fas fa-calendar-alt"></i>
                        <input type="text" id="cardExpiry" name="card_expiry" placeholder="MM/YY">
                    </div>
                    <div class="input-icon half">
                        <i class="fas fa-lock"></i>
                        <input type="text" id="cardCvv" name="card_cvv" placeholder="CVV">
                    </div>
                </div>
                <div class="input-icon">
                    <i class="fas fa-user"></i>
                    <input type="text" id="cardName" name="card_name" placeholder="Cardholder Name">
                </div>
            </div>
        </div>
    </div>
    
    <div class="terms-group">
        <label class="checkbox-label">
            <input type="checkbox" id="acceptTerms" required> 
            <span>I agree to the <a href="#" id="termsModalTrigger">terms & conditions</a> and wish to receive moonlight treasures</span>
        </label>
    </div>
</div>
                    
                    <div class="step-navigation">
                        <button type="button" class="step-nav-btn prev-btn" id="prevStep" style="display: none;">
                            <i class="fas fa-arrow-left"></i> Previous
                        </button>
                        <button type="button" class="step-nav-btn next-btn" id="nextStep">
                            Next <i class="fas fa-arrow-right"></i>
                        </button>
                        <button type="submit" class="auth-btn" id="registerSubmitBtn" style="display: none;">
                            <span>create account</span>
                            <i class="fas fa-star"></i>
                        </button>
                    </div>
                </form>
                
                <div class="auth-footer">
                    <p>already have an account? <a href="login.php">sign in →</a></p>
                </div>
            </div>
            <div class="floral-border"></div>
        </div>
    </div>
    
    <div id="toastMessage" class="toast-notification"></div>
    
    <script src="script.js"></script>
</body>
</html>