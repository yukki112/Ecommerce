<?php
require_once 'config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember_me']);
    
    if (!empty($email) && !empty($password)) {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT id, user_id, fullname, username, email, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_uid'] = $user['user_id'];
                $_SESSION['fullname'] = $user['fullname'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                
                if ($remember) {
                    setcookie('remember_user', $user['id'], time() + (86400 * 30), "/");
                }
                
                $success = "Login successful! Redirecting...";
                
                // Redirect based on role
                if ($user['role'] === 'superadmin' || $user['role'] === 'admin' || $user['role'] === 'staff') {
                    header("refresh:2;url=admin/dashboard.php");
                } else {
                    header("refresh:2;url=customer/dashboard.php");
                }
            } else {
                $error = "Invalid email or password";
            }
        } else {
            $error = "Invalid email or password";
        }
        $conn->close();
    } else {
        $error = "Please fill in all fields";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Clair de lune | Login</title>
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
            
            <div class="auth-form-wrapper">
                <div class="form-header">
                    <h2>welcome back, dreamer</h2>
                    <div class="decor-line"></div>
                </div>
                
                <?php if ($error): ?>
                    <div class="error-message"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="success-message"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="input-group">
                        <label for="loginEmail">email address</label>
                        <div class="input-icon">
                            <i class="fas fa-envelope"></i>
                            <input type="email" id="loginEmail" name="email" placeholder="dreamer@clairdelune.com" required>
                        </div>
                    </div>
                    
                    <div class="input-group">
                        <label for="loginPassword">password</label>
                        <div class="input-icon">
                            <i class="fas fa-lock"></i>
                            <input type="password" id="loginPassword" name="password" placeholder="••••••••" required>
                            <i class="fas fa-eye-slash toggle-password" data-target="loginPassword"></i>
                        </div>
                    </div>
                    
                    <div class="form-options">
                        <label class="checkbox-label">
                            <input type="checkbox" name="remember_me"> 
                            <span>remember me</span>
                        </label>
                        <a href="#" id="forgotPasswordLink" class="forgot-link">forgot password?</a>
                    </div>
                    
                    <button type="submit" class="auth-btn">
                        <span>enter the moonlight</span>
                        <i class="fas fa-moon"></i>
                    </button>
                </form>
                
                <div class="auth-footer">
                    <p>new to Clair de lune? <a href="register.php">create account →</a></p>
                </div>
            </div>
            
            <div class="floral-border"></div>
        </div>
    </div>
    
    <div id="toastMessage" class="toast-notification"></div>
    
    <script src="script.js"></script>
</body>
</html>