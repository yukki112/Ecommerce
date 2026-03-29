<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in'])) {
    header("Location: ../login.php");
    exit();
}

$conn = getConnection();
$user_id = $_SESSION['user_id'];

// Get user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$message = '';
$messageType = '';

// Handle profile update
if (isset($_POST['update_profile'])) {
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $birthdate = $_POST['birthdate'];
    $gender = $_POST['gender'];
    
    // Check if username already exists (excluding current user)
    $check = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $check->bind_param("si", $username, $user_id);
    $check->execute();
    $check->store_result();
    
    if ($check->num_rows > 0) {
        $message = "Username already taken!";
        $messageType = "error";
    } else {
        // Check if email already exists
        $check_email = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check_email->bind_param("si", $email, $user_id);
        $check_email->execute();
        $check_email->store_result();
        
        if ($check_email->num_rows > 0) {
            $message = "Email already registered!";
            $messageType = "error";
        } else {
            $update = $conn->prepare("UPDATE users SET fullname = ?, username = ?, email = ?, birthdate = ?, gender = ? WHERE id = ?");
            $update->bind_param("sssssi", $fullname, $username, $email, $birthdate, $gender, $user_id);
            
            if ($update->execute()) {
                $_SESSION['fullname'] = $fullname;
                $_SESSION['username'] = $username;
                $message = "Profile updated successfully!";
                $messageType = "success";
                
                // Refresh user data
                $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                $stmt->close();
            } else {
                $message = "Failed to update profile: " . $conn->error;
                $messageType = "error";
            }
            $update->close();
        }
        $check_email->close();
    }
    $check->close();
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Verify current password
    if (password_verify($current_password, $user['password'])) {
        if ($new_password === $confirm_password) {
            if (strlen($new_password) >= 6) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update->bind_param("si", $hashed_password, $user_id);
                
                if ($update->execute()) {
                    $message = "Password changed successfully!";
                    $messageType = "success";
                } else {
                    $message = "Failed to change password.";
                    $messageType = "error";
                }
                $update->close();
            } else {
                $message = "New password must be at least 6 characters long!";
                $messageType = "error";
            }
        } else {
            $message = "New passwords do not match!";
            $messageType = "error";
        }
    } else {
        $message = "Current password is incorrect!";
        $messageType = "error";
    }
}

// Handle profile picture upload
if (isset($_POST['upload_picture'])) {
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        $file_type = $_FILES['profile_image']['type'];
        $file_size = $_FILES['profile_image']['size'];
        
        if (in_array($file_type, $allowed_types)) {
            if ($file_size <= 5 * 1024 * 1024) { // 5MB limit
                $target_dir = "../uploads/profiles/";
                if (!file_exists($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                
                $extension = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
                $filename = $user['user_id'] . '_' . uniqid() . '.' . $extension;
                $filepath = $target_dir . $filename;
                
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $filepath)) {
                    $db_path = str_replace('../', '', $filepath);
                    
                    // Delete old profile image if exists
                    if ($user['profile_image'] && file_exists('../' . $user['profile_image'])) {
                        unlink('../' . $user['profile_image']);
                    }
                    
                    $update = $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                    $update->bind_param("si", $db_path, $user_id);
                    
                    if ($update->execute()) {
                        $message = "Profile picture updated successfully!";
                        $messageType = "success";
                        
                        // Refresh user data
                        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $user = $stmt->get_result()->fetch_assoc();
                        $stmt->close();
                    } else {
                        $message = "Failed to update profile picture.";
                        $messageType = "error";
                    }
                    $update->close();
                } else {
                    $message = "Failed to upload image.";
                    $messageType = "error";
                }
            } else {
                $message = "File size must be less than 5MB!";
                $messageType = "error";
            }
        } else {
            $message = "Only JPG, PNG, and WEBP images are allowed!";
            $messageType = "error";
        }
    } else {
        $message = "Please select an image to upload.";
        $messageType = "error";
    }
}

// Remove profile picture
if (isset($_POST['remove_picture'])) {
    if ($user['profile_image'] && file_exists('../' . $user['profile_image'])) {
        unlink('../' . $user['profile_image']);
    }
    
    $update = $conn->prepare("UPDATE users SET profile_image = NULL WHERE id = ?");
    $update->bind_param("i", $user_id);
    
    if ($update->execute()) {
        $message = "Profile picture removed successfully!";
        $messageType = "success";
        
        // Refresh user data
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    } else {
        $message = "Failed to remove profile picture.";
        $messageType = "error";
    }
    $update->close();
}

// Get user stats
$stats = [];
$stats['watchlist_count'] = $conn->query("SELECT COUNT(*) as total FROM watchlist WHERE user_id = $user_id")->fetch_assoc()['total'] ?? 0;

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<main class="main-content">
    <!-- Header -->
    <div class="admin-header">
        <div class="header-title">
            <h1>My Profile</h1>
            <p>
                <i class="fas fa-user-circle"></i> 
                Manage your account information and preferences
                <i class="fas fa-moon"></i>
            </p>
        </div>
        <div class="header-actions">
            <button class="notification-btn" id="notificationBtn">
                <i class="fas fa-bell"></i>
                <span class="notification-badge">3</span>
            </button>
            <div class="user-profile" id="userProfileBtn">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['fullname'] ?? 'A', 0, 1)); ?>
                </div>
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($_SESSION['fullname'] ?? 'Administrator'); ?></div>
                    <div class="user-role">
                        <i class="fas fa-crown"></i>
                        <span><?php echo ucfirst($_SESSION['role'] ?? 'admin'); ?></span>
                    </div>
                </div>
                <i class="fas fa-chevron-down dropdown-icon"></i>
                <div class="profile-dropdown">
                    <a href="profile.php" class="dropdown-item active"><i class="fas fa-user-circle"></i> My Profile</a>
                    <a href="settings.php" class="dropdown-item"><i class="fas fa-cog"></i> Settings</a>
                    <div class="dropdown-divider"></div>
                    <a href="../logout.php" class="dropdown-item logout-item"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Message Display -->
    <?php if ($message): ?>
    <div class="message-popup <?php echo $messageType; ?>">
        <i class="fas <?php echo $messageType == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
        <?php echo $message; ?>
        <button class="close-msg">&times;</button>
    </div>
    <?php endif; ?>

    <!-- Profile Content -->
    <div class="profile-container">
        <!-- Profile Card -->
        <div class="profile-card">
            <div class="profile-cover">
                <div class="profile-avatar-large">
                    <?php if ($user['profile_image']): ?>
                        <img src="../<?php echo $user['profile_image']; ?>" alt="Profile Picture" id="profileImagePreview">
                    <?php else: ?>
                        <div class="avatar-placeholder">
                            <?php echo strtoupper(substr($user['fullname'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                    <div class="avatar-upload-btn" onclick="document.getElementById('profileImageUpload').click()">
                        <i class="fas fa-camera"></i>
                    </div>
                    <form method="POST" action="" enctype="multipart/form-data" id="uploadForm" style="display: none;">
                        <input type="file" name="profile_image" id="profileImageUpload" accept="image/*" onchange="this.form.submit()">
                    </form>
                    <?php if ($user['profile_image']): ?>
                        <form method="POST" action="" id="removeForm" style="display: inline;">
                            <button type="submit" name="remove_picture" class="avatar-remove-btn" onclick="return confirm('Remove profile picture?')">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                <div class="profile-info-header">
                    <h2><?php echo htmlspecialchars($user['fullname']); ?></h2>
                    <p class="profile-username">@<?php echo htmlspecialchars($user['username']); ?></p>
                    <div class="profile-badge">
                        <i class="fas fa-<?php 
                            echo $user['role'] == 'superadmin' ? 'crown' : 
                                ($user['role'] == 'admin' ? 'user-shield' : 
                                ($user['role'] == 'staff' ? 'user-edit' : 'user')); 
                        ?>"></i>
                        <?php echo ucfirst($user['role']); ?>
                    </div>
                </div>
            </div>
            
            
        </div>

        <!-- Profile Settings Tabs -->
        <div class="profile-tabs">
            <button class="tab-btn active" data-tab="edit-profile"><i class="fas fa-user-edit"></i> Edit Profile</button>
            <button class="tab-btn" data-tab="change-password"><i class="fas fa-key"></i> Change Password</button>
            <button class="tab-btn" data-tab="account-info"><i class="fas fa-info-circle"></i> Account Info</button>
        </div>

        <!-- Edit Profile Tab -->
        <div id="tab-edit-profile" class="tab-content active">
            <div class="form-card">
                <h3><i class="fas fa-user-edit"></i> Personal Information</h3>
                <form method="POST" action="" class="profile-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Full Name *</label>
                            <input type="text" name="fullname" value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-at"></i> Username *</label>
                            <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Email Address *</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> Birth Date</label>
                            <input type="date" name="birthdate" value="<?php echo $user['birthdate']; ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-venus-mars"></i> Gender</label>
                            <select name="gender">
                                <option value="prefer_not_to_say" <?php echo $user['gender'] == 'prefer_not_to_say' ? 'selected' : ''; ?>>Prefer not to say</option>
                                <option value="male" <?php echo $user['gender'] == 'male' ? 'selected' : ''; ?>>Male</option>
                                <option value="female" <?php echo $user['gender'] == 'female' ? 'selected' : ''; ?>>Female</option>
                                <option value="other" <?php echo $user['gender'] == 'other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-calendar"></i> Member Since</label>
                            <input type="text" value="<?php echo date('F d, Y', strtotime($user['created_at'])); ?>" disabled>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" name="update_profile" class="btn-submit"><i class="fas fa-save"></i> Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Change Password Tab -->
        <div id="tab-change-password" class="tab-content">
            <div class="form-card">
                <h3><i class="fas fa-key"></i> Change Password</h3>
                <form method="POST" action="" class="profile-form">
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Current Password *</label>
                        <input type="password" name="current_password" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> New Password *</label>
                            <input type="password" name="new_password" required>
                            <small>Minimum 6 characters</small>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> Confirm New Password *</label>
                            <input type="password" name="confirm_password" required>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" name="change_password" class="btn-submit"><i class="fas fa-key"></i> Update Password</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Account Info Tab -->
        <div id="tab-account-info" class="tab-content">
            <div class="info-grid">
                <div class="info-card">
                    <div class="info-icon">
                        <i class="fas fa-id-card"></i>
                    </div>
                    <div class="info-content">
                        <h4>Account Details</h4>
                        <p><strong>User ID:</strong> <?php echo htmlspecialchars($user['user_id']); ?></p>
                        <p><strong>Role:</strong> <?php echo ucfirst($user['role']); ?></p>
                        <p><strong>Status:</strong> 
                            <span class="status-badge <?php echo $user['status']; ?>">
                                <?php echo ucfirst($user['status']); ?>
                            </span>
                        </p>
                    </div>
                </div>
                <div class="info-card">
                    <div class="info-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="info-content">
                        <h4>Account Timeline</h4>
                        <p><strong>Joined:</strong> <?php echo date('F d, Y', strtotime($user['created_at'])); ?></p>
                        <p><strong>Last Login:</strong> <?php echo $user['last_login'] ? date('F d, Y H:i', strtotime($user['last_login'])) : 'Never'; ?></p>
                        <p><strong>Last IP:</strong> <?php echo $user['last_ip'] ?: 'N/A'; ?></p>
                    </div>
                </div>
                <?php if ($user['banned_until'] && $user['status'] == 'banned'): ?>
                <div class="info-card warning">
                    <div class="info-icon">
                        <i class="fas fa-ban"></i>
                    </div>
                    <div class="info-content">
                        <h4>Ban Information</h4>
                        <p><strong>Banned Until:</strong> <?php echo date('F d, Y', strtotime($user['banned_until'])); ?></p>
                        <p><strong>Reason:</strong> <?php echo htmlspecialchars($user['ban_reason']); ?></p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<style>
/* ============================================
   PROFILE PAGE STYLES
   ============================================ */

/* Profile Container */
.profile-container {
    max-width: 1000px;
    margin: 0 auto;
}

/* Profile Card */
.profile-card {
    background: linear-gradient(135deg, rgba(18, 21, 30, 0.9), rgba(10, 12, 18, 0.85));
    backdrop-filter: blur(12px);
    border-radius: 32px;
    border: 1px solid rgba(192, 185, 255, 0.2);
    overflow: hidden;
    margin-bottom: 2rem;
}

.profile-cover {
    background: linear-gradient(135deg, rgba(192, 185, 255, 0.2), rgba(168, 158, 255, 0.1));
    padding: 2rem;
    text-align: center;
    position: relative;
}

.profile-avatar-large {
    width: 120px;
    height: 120px;
    margin: 0 auto 1rem;
    position: relative;
}

.profile-avatar-large img {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #c0b9ff;
    box-shadow: 0 8px 25px rgba(192, 185, 255, 0.3);
}

.avatar-placeholder {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background: linear-gradient(135deg, #c0b9ff, #a89eff);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 3rem;
    font-weight: bold;
    color: #0a0c12;
    border: 4px solid #c0b9ff;
}

.avatar-upload-btn {
    position: absolute;
    bottom: 5px;
    right: 5px;
    width: 36px;
    height: 36px;
    background: linear-gradient(135deg, #c0b9ff, #a89eff);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s;
    border: 2px solid var(--bg-dark);
}

.avatar-upload-btn:hover {
    transform: scale(1.1);
}

.avatar-upload-btn i {
    color: #0a0c12;
    font-size: 0.9rem;
}

.avatar-remove-btn {
    position: absolute;
    bottom: 5px;
    left: 5px;
    width: 36px;
    height: 36px;
    background: rgba(255, 107, 107, 0.9);
    border: none;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s;
    border: 2px solid var(--bg-dark);
}

.avatar-remove-btn:hover {
    transform: scale(1.1);
    background: #ff6b6b;
}

.avatar-remove-btn i {
    color: white;
    font-size: 0.9rem;
}

.profile-info-header h2 {
    font-family: 'Playfair Display', serif;
    font-size: 1.8rem;
    margin-bottom: 0.25rem;
}

.profile-username {
    color: #c0b9ff;
    margin-bottom: 0.5rem;
}

.profile-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 5px 15px;
    background: rgba(192, 185, 255, 0.15);
    border-radius: 30px;
    font-size: 0.8rem;
}

.profile-stats-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1rem;
    padding: 1.5rem;
    border-top: 1px solid rgba(192, 185, 255, 0.1);
    justify-items: center;
}

.profile-stat {
    text-align: center;
}

.profile-stat .stat-number {
    font-size: 1.3rem;
    font-weight: 700;
    color: #c0b9ff;
    margin-bottom: 0.25rem;
}

.profile-stat .stat-label {
    font-size: 0.7rem;
    color: #9ca3af;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Profile Tabs */
.profile-tabs {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 1.5rem;
    background: rgba(18, 21, 30, 0.6);
    backdrop-filter: blur(12px);
    border-radius: 60px;
    padding: 0.5rem;
    border: 1px solid rgba(192, 185, 255, 0.15);
    flex-wrap: wrap;
}

.tab-btn {
    padding: 0.75rem 1.5rem;
    border-radius: 40px;
    background: transparent;
    border: none;
    color: #9ca3af;
    font-size: 0.9rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.tab-btn i {
    font-size: 1rem;
}

.tab-btn:hover {
    background: rgba(192, 185, 255, 0.1);
    color: #c0b9ff;
}

.tab-btn.active {
    background: linear-gradient(135deg, #c0b9ff, #a89eff);
    color: #0a0c12;
}

.tab-content {
    display: none;
    animation: fadeIn 0.3s ease;
}

.tab-content.active {
    display: block;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Form Card */
.form-card {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 24px;
    padding: 1.8rem;
    border: 1px solid rgba(192, 185, 255, 0.15);
}

.form-card h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1.2rem;
    margin-bottom: 1.5rem;
    color: #c0b9ff;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* Form Styles */
.profile-form {
    max-width: 100%;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 1rem;
}

.form-group {
    margin-bottom: 1rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    color: #c0b9ff;
    font-size: 0.85rem;
    font-weight: 500;
}

.form-group label i {
    margin-right: 6px;
}

.form-group input, .form-group select {
    width: 100%;
    padding: 0.75rem 1rem;
    background: rgba(26, 31, 42, 0.8);
    border: 1px solid rgba(192, 185, 255, 0.25);
    border-radius: 12px;
    color: #edeef2;
    font-size: 0.9rem;
    transition: all 0.2s;
}

.form-group input:focus, .form-group select:focus {
    outline: none;
    border-color: #c0b9ff;
    box-shadow: 0 0 0 3px rgba(192, 185, 255, 0.1);
}

.form-group input:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.form-group small {
    display: block;
    margin-top: 0.3rem;
    color: #9ca3af;
    font-size: 0.7rem;
}

.form-actions {
    margin-top: 1.5rem;
    text-align: right;
}

.btn-submit {
    background: linear-gradient(135deg, #c0b9ff, #a89eff);
    border: none;
    color: #0a0c12;
    padding: 0.75rem 2rem;
    border-radius: 40px;
    font-size: 0.9rem;
    font-weight: 500;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
}

.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(192, 185, 255, 0.3);
}

/* Info Grid */
.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1rem;
}

.info-card {
    background: rgba(18, 21, 30, 0.8);
    backdrop-filter: blur(12px);
    border-radius: 20px;
    padding: 1.5rem;
    display: flex;
    gap: 1rem;
    border: 1px solid rgba(192, 185, 255, 0.15);
    transition: all 0.3s;
}

.info-card:hover {
    transform: translateY(-3px);
    border-color: rgba(192, 185, 255, 0.3);
}

.info-card.warning {
    border-left: 3px solid #ff6b6b;
}

.info-icon {
    width: 50px;
    height: 50px;
    background: rgba(192, 185, 255, 0.1);
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.info-icon i {
    font-size: 1.5rem;
    color: #c0b9ff;
}

.info-content {
    flex: 1;
}

.info-content h4 {
    margin-bottom: 0.8rem;
    color: #c0b9ff;
}

.info-content p {
    margin-bottom: 0.5rem;
    font-size: 0.85rem;
    color: #edeef2;
}

.info-content p strong {
    color: #9ca3af;
    min-width: 100px;
    display: inline-block;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 10px;
    border-radius: 30px;
    font-size: 0.7rem;
    font-weight: 600;
}

.status-badge.active {
    background: rgba(76, 175, 80, 0.2);
    color: #4caf50;
}

.status-badge.banned {
    background: rgba(255, 107, 107, 0.2);
    color: #ff6b6b;
}

/* Message Popup */
.message-popup {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 1rem 1.5rem;
    border-radius: 16px;
    background: rgba(18, 21, 30, 0.95);
    backdrop-filter: blur(12px);
    border-left: 4px solid;
    z-index: 10001;
    animation: slideIn 0.3s ease;
    display: flex;
    align-items: center;
    gap: 12px;
}

.message-popup.success {
    border-left-color: #4caf50;
}

.message-popup.error {
    border-left-color: #ff6b6b;
}

.close-msg {
    background: none;
    border: none;
    color: #9ca3af;
    cursor: pointer;
    font-size: 1.2rem;
}

@keyframes slideIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
    .profile-tabs {
        flex-direction: column;
        border-radius: 20px;
    }
    .info-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
// User Profile Dropdown
const userProfileBtn = document.getElementById('userProfileBtn');
if (userProfileBtn) {
    userProfileBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        this.classList.toggle('active');
    });
    document.addEventListener('click', function() {
        userProfileBtn?.classList.remove('active');
    });
}

// Notification
document.getElementById('notificationBtn')?.addEventListener('click', () => {
    alert('🔔 You have 3 new notifications!');
});

// Close message popup
document.querySelectorAll('.close-msg').forEach(btn => {
    btn.addEventListener('click', () => {
        btn.parentElement.remove();
    });
});

// Auto hide message after 5 seconds
setTimeout(() => {
    document.querySelectorAll('.message-popup').forEach(msg => msg.remove());
}, 5000);

// Tab Switching
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const tabId = this.dataset.tab;
        
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        
        document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
        document.getElementById(`tab-${tabId}`).classList.add('active');
    });
});

// Profile image preview on upload
document.getElementById('profileImageUpload')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(event) {
            const img = document.querySelector('.profile-avatar-large img');
            const placeholder = document.querySelector('.avatar-placeholder');
            if (img) {
                img.src = event.target.result;
            } else if (placeholder) {
                const newImg = document.createElement('img');
                newImg.src = event.target.result;
                newImg.alt = 'Profile Picture';
                placeholder.parentNode.replaceChild(newImg, placeholder);
                newImg.id = 'profileImagePreview';
            }
        };
        reader.readAsDataURL(file);
    }
});
</script>

<?php $conn->close(); ?>
</body>
</html>