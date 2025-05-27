<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

$user_id = $_SESSION['user_id'];
$current_username = $_SESSION['username'];
$message = '';
$error = '';

try {
    $db = new PDO('sqlite:database.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Handle profile updates
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        
        // Handle image upload
        if (isset($_FILES['profile_image'])) {
            $uploadDir = 'uploads/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $fileTmpPath = $_FILES['profile_image']['tmp_name'];
            $fileName = basename($_FILES['profile_image']['name']);
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];

            if (in_array($fileExtension, $allowedExtensions)) {
                $newFileName = $uploadDir . 'user_' . $user_id . '.' . $fileExtension;

                if (move_uploaded_file($fileTmpPath, $newFileName)) {
                    $stmt = $db->prepare("UPDATE users SET profile_image = ? WHERE user_id = ?");
                    $stmt->execute([$newFileName, $user_id]);
                    $message = "Profile image updated successfully!";
                }
            } else {
                $error = "Invalid file type. Please upload JPG, JPEG, PNG, or GIF files only.";
            }
        }

        // Handle first name update
        if (isset($_POST['update_first_name']) && !empty($_POST['first_name'])) {
            $first_name = trim($_POST['first_name']);
            if (strlen($first_name) >= 2 && strlen($first_name) <= 50) {
                // Get current full name and split it
                $userStmt = $db->prepare("SELECT full_name FROM users WHERE user_id = ?");
                $userStmt->execute([$user_id]);
                $currentUser = $userStmt->fetch(PDO::FETCH_ASSOC);
                
                $nameParts = explode(' ', $currentUser['full_name'], 2);
                $last_name = isset($nameParts[1]) ? $nameParts[1] : '';
                $new_full_name = $first_name . ($last_name ? ' ' . $last_name : '');
                
                $stmt = $db->prepare("UPDATE users SET full_name = ? WHERE user_id = ?");
                $stmt->execute([$new_full_name, $user_id]);
                $message = "First name updated successfully!";
            } else {
                $error = "First name must be between 2 and 50 characters.";
            }
        }

        // Handle last name update
        if (isset($_POST['update_last_name'])) {
            $last_name = trim($_POST['last_name']);
            if (strlen($last_name) >= 2 && strlen($last_name) <= 50) {
                // Get current full name and split it
                $userStmt = $db->prepare("SELECT full_name FROM users WHERE user_id = ?");
                $userStmt->execute([$user_id]);
                $currentUser = $userStmt->fetch(PDO::FETCH_ASSOC);
                
                $nameParts = explode(' ', $currentUser['full_name'], 2);
                $first_name = $nameParts[0];
                $new_full_name = $first_name . ' ' . $last_name;
                
                $stmt = $db->prepare("UPDATE users SET full_name = ? WHERE user_id = ?");
                $stmt->execute([$new_full_name, $user_id]);
                $message = "Last name updated successfully!";
            } else {
                $error = "Last name must be between 2 and 50 characters.";
            }
        }

        // Handle email update
        if (isset($_POST['update_email']) && !empty($_POST['email'])) {
            $new_email = trim($_POST['email']);
            if (filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
                // Check if email already exists
                $checkStmt = $db->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
                $checkStmt->execute([$new_email, $user_id]);
                
                if ($checkStmt->rowCount() == 0) {
                    $stmt = $db->prepare("UPDATE users SET email = ? WHERE user_id = ?");
                    $stmt->execute([$new_email, $user_id]);
                    $message = "Email updated successfully!";
                } else {
                    $error = "This email address is already in use.";
                }
            } else {
                $error = "Please enter a valid email address.";
            }
        }

        // Handle password update
        if (isset($_POST['update_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Debug: Log the attempt
    error_log("Password update attempt for user_id: " . $user_id);
    
    if (!empty($current_password) && !empty($new_password) && !empty($confirm_password)) {
        // Verify current password - CHANGED to password_
        $stmt = $db->prepare("SELECT password_ FROM users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user_data) {
            error_log("User found in database");
            
            // CHANGED to use password_ column
            if (password_verify($current_password, $user_data['password_'])) {
                error_log("Current password verified successfully");
                
                if ($new_password === $confirm_password) {
                    error_log("New passwords match");
                    
                    if (strlen($new_password) >= 6) {
                        error_log("Password length validation passed");
                        
                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        
                        // Add transaction for safety
                        $db->beginTransaction();
                        try {
                            // CHANGED to update password_ column
                            $stmt = $db->prepare("UPDATE users SET password_ = ? WHERE user_id = ?");
                            $result = $stmt->execute([$hashed_password, $user_id]);
                            
                            if ($result && $stmt->rowCount() > 0) {
                                $db->commit();
                                $message = "Password updated successfully!";
                                error_log("Password updated successfully for user_id: " . $user_id);
                            } else {
                                $db->rollback();
                                $error = "Failed to update password in database.";
                                error_log("Database update failed - no rows affected");
                            }
                        } catch (Exception $e) {
                            $db->rollback();
                            $error = "Database error occurred.";
                            error_log("Database transaction failed: " . $e->getMessage());
                        }
                    } else {
                        $error = "New password must be at least 6 characters long.";
                        error_log("Password too short");
                    }
                } else {
                    $error = "New passwords do not match.";
                    error_log("New passwords don't match");
                }
            } else {
                $error = "Current password is incorrect.";
                error_log("Current password verification failed");
                // Debug: Check if password hash looks valid
                error_log("Stored hash length: " . strlen($user_data['password_']));
            }
        } else {
            $error = "User not found.";
            error_log("User not found in database for user_id: " . $user_id);
        }
    } else {
        $error = "All password fields are required.";
        error_log("Empty password fields detected");
    }
}
    }
    // Add this debugging version to your password update section
// Replace the existing password update block with this enhanced version

if (isset($_POST['update_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Debug: Log the attempt
    error_log("Password update attempt for user_id: " . $user_id);
    
    if (!empty($current_password) && !empty($new_password) && !empty($confirm_password)) {
        // Verify current password
        $stmt = $db->prepare("SELECT password FROM users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user_data) {
            error_log("User found in database");
            
            if (password_verify($current_password, $user_data['password'])) {
                error_log("Current password verified successfully");
                
                if ($new_password === $confirm_password) {
                    error_log("New passwords match");
                    
                    if (strlen($new_password) >= 6) {
                        error_log("Password length validation passed");
                        
                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        
                        // Add transaction for safety
                        $db->beginTransaction();
                        try {
                            $stmt = $db->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                            $result = $stmt->execute([$hashed_password, $user_id]);
                            
                            if ($result && $stmt->rowCount() > 0) {
                                $db->commit();
                                $message = "Password updated successfully!";
                                error_log("Password updated successfully for user_id: " . $user_id);
                            } else {
                                $db->rollback();
                                $error = "Failed to update password in database.";
                                error_log("Database update failed - no rows affected");
                            }
                        } catch (Exception $e) {
                            $db->rollback();
                            $error = "Database error occurred.";
                            error_log("Database transaction failed: " . $e->getMessage());
                        }
                    } else {
                        $error = "New password must be at least 6 characters long.";
                        error_log("Password too short");
                    }
                } else {
                    $error = "New passwords do not match.";
                    error_log("New passwords don't match");
                }
            } else {
                $error = "Current password is incorrect.";
                error_log("Current password verification failed");
                // Debug: Check if password hash looks valid
                error_log("Stored hash length: " . strlen($user_data['password']));
            }
        } else {
            $error = "User not found.";
            error_log("User not found in database for user_id: " . $user_id);
        }
    } else {
        $error = "All password fields are required.";
        error_log("Empty password fields detected");
    }
}

    // Get user info
    $userStmt = $db->prepare("SELECT username, full_name, email, profile_image FROM users WHERE user_id = ?");
    $userStmt->execute([$user_id]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo "User not found.";
        exit;
    }

    // Split full name for editing
    $nameParts = explode(' ', $user['full_name'], 2);
    $first_name = $nameParts[0];
    $last_name = isset($nameParts[1]) ? $nameParts[1] : '';

    // Get user roles
    $roleStmt = $db->prepare("SELECT role FROM user_roles WHERE user_id = ?");
    $roleStmt->execute([$user_id]);
    $roleResult = $roleStmt->fetchAll(PDO::FETCH_ASSOC);

    $roles = [];
    foreach ($roleResult as $row) {
        $roles[] = $row['role'];
    }

    // Verify the user's role
    $hasClient = in_array('client', $roles);
    $hasFreelancer = in_array('freelancer', $roles);
    $hasAdmin = in_array('admin', $roles);

    if ($hasFreelancer) {
        $roleStr = 'Freelancer';
    } elseif ($hasClient) {
        $roleStr = 'Client';
    } else {
        $roleStr = 'User';
    }

    // Get purchased services/orders
    $ordersStmt = $db->prepare("
        SELECT o.order_id, o.status, o.created_at,
               s.service_id, s.title, s.price, s.delivery_time_days,
               u.full_name AS freelancer_name
        FROM orders o
        JOIN services s ON o.service_id = s.service_id
        JOIN users u ON s.freelancer_id = u.user_id
        WHERE o.client_id = ?
        ORDER BY o.created_at DESC
    ");
    $ordersStmt->execute([$user_id]);
    $purchasedServices = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Database error: ' . $e->getMessage());
    echo "Database error occurred. Please try again later.";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>My Profile - TalentHub</title>
    <link rel="stylesheet" href="css/myprofile.css" />
    <style>
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: #fefefe;
            margin: 10% auto;
            padding: 20px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            position: relative;
        }
        
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            position: absolute;
            right: 15px;
            top: 10px;
        }
        
        .close:hover {
            color: #000;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        
        .btn-submit {
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            width: 100%;
        }
        
        .btn-submit:hover {
            background-color: #0056b3;
        }
        
        .message {
            padding: 10px;
            margin: 10px 0;
            border-radius: 4px;
        }
        
        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .password-group {
            margin-bottom: 15px;
        }
    </style>
    <link rel="stylesheet" href="css/header.css" />
</head>
<body>
  <div class="my-profile">
    <!-- Header Section -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <a href="homepage.html" class="logo">TalentHub</a>
                <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">☰</button>
                <nav class="nav-links" id="navLinks">
                    <a href="searching.html" class="nav-link">Find Talent</a>
                    <a href="" class="nav-link">Become a Seller</a>
                    <a href="myprofile.php" class="nav-link">My profile</a>
                    <a href="login.html" class="nav-link login-btn">Log in</a>
                </nav>
            </div>
        </div>
    </header>

    <div class="page-heading">
      <div class="text-wrapper">My profile</div>
    </div>

    <?php if ($message): ?>
        <div class="message success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="message error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="profile-container">
      <div class="profile">
        <div class="text-wrapper-7"><?= htmlspecialchars($user['full_name'] ?? 'No name set') ?></div>
        <div class="text-wrapper-8" id="account-type"><?= htmlspecialchars(ucfirst($roleStr)) ?> Profile</div>
        <div class="text-wrapper-9"><?= htmlspecialchars($user['email']) ?></div>

        <div class="imagem" title="Profile Image">
          <?php if (!empty($user['profile_image']) && file_exists($user['profile_image'])): ?>
            <img src="<?= htmlspecialchars($user['profile_image']) ?>" alt="Profile Image" />
          <?php else: ?>
            <span style="color: #aaa; display: flex; align-items: center; justify-content: center; height: 100%;">No image</span>
          <?php endif; ?>
        </div>

        <!-- Hidden form for profile image upload -->
        <form id="profileImageForm" method="POST" enctype="multipart/form-data">
          <input type="file" name="profile_image" id="imageUpload" accept="image/*" onchange="document.getElementById('profileImageForm').submit()" />
        </form>
      </div>

      <div class="profile-2">
        <div class="text-wrapper-10">Changed your mind?</div>

        <div class="edit-links">
            <a href="#" class="editable-link" onclick="openModal('firstNameModal')">Edit my first name</a>
            <a href="#" class="editable-link" onclick="openModal('lastNameModal')">Edit my last name</a>
            <a href="#" class="editable-link" onclick="openModal('emailModal')">Change my email</a>
            <a href="#" class="editable-link" onclick="openModal('passwordModal')">Change my password</a>
            <a href="#" class="editable-link" id="changeProfileImageLink">Change my profile image</a>
        </div>

        <div class="button-container">
          <a href="Convos.html" class="create-service-btn">
            My Messages
            <?php if (isset($messageCount) && $messageCount['conversation_count'] > 0): ?>
              <span class="message-count"><?= $messageCount['conversation_count'] ?></span>
            <?php endif; ?>
          </a>
          <a href="CreateS.html" class="create-service-btn">Create a Service</a>

          <!-- Condição de admin -->
          <?php if ($hasAdmin): ?>
            <a href="admin.html" class="create-service-btn">Admin Panel</a>
          <?php endif; ?>
          
          <a href="logout.php" class="div-wrapper"><div class="text-wrapper-18">Log out</div></a>
        </div>

        <div class="overlap-group">
          <div class="text-wrapper-11">Something's not right?</div>
          <div class="text-wrapper-12">Please, contact us support@talenthub.fake</div>
        </div>
      </div>
    </div>

    <!-- First Name Modal -->
    <div id="firstNameModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('firstNameModal')">&times;</span>
            <h2>Edit First Name</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="first_name">First Name:</label>
                    <input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($first_name) ?>" required>
                </div>
                <button type="submit" name="update_first_name" class="btn-submit">Update First Name</button>
            </form>
        </div>
    </div>

    <!-- Last Name Modal -->
    <div id="lastNameModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('lastNameModal')">&times;</span>
            <h2>Edit Last Name</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="last_name">Last Name:</label>
                    <input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($last_name) ?>" required>
                </div>
                <button type="submit" name="update_last_name" class="btn-submit">Update Last Name</button>
            </form>
        </div>
    </div>

    <!-- Email Modal -->
    <div id="emailModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('emailModal')">&times;</span>
            <h2>Change Email</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="email">New Email:</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>
                <button type="submit" name="update_email" class="btn-submit">Update Email</button>
            </form>
        </div>
    </div>

    <!-- Password Modal -->
    <div id="passwordModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('passwordModal')">&times;</span>
            <h2>Change Password</h2>
            <form method="POST">
                <div class="password-group">
                    <label for="current_password">Current Password:</label>
                    <input type="password" id="current_password" name="current_password" required>
                </div>
                <div class="password-group">
                    <label for="new_password">New Password:</label>
                    <input type="password" id="new_password" name="new_password" required>
                </div>
                <div class="password-group">
                    <label for="confirm_password">Confirm New Password:</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                <button type="submit" name="update_password" class="btn-submit">Update Password</button>
            </form>
        </div>
    </div>

    <div class="purchased-services-section">
      <h2>Purchased Services</h2>
      <?php if (count($purchasedServices) === 0): ?>
        <p>You have not purchased any services yet.</p>
      <?php else: ?>
        <ul class="purchased-services-list">
        <?php foreach ($purchasedServices as $service): ?>
          <li>
            <strong><?= htmlspecialchars($service['title']) ?></strong>
            <div>By: <?= htmlspecialchars($service['freelancer_name']) ?></div>
            <div>Price: $<?= number_format($service['price'], 2) ?></div>
            <div>Delivery Time: <?= (int)$service['delivery_time_days'] ?> days</div>
            <div>Order Status: <?= htmlspecialchars($service['status']) ?></div>
            <div>Ordered on: <?= htmlspecialchars($service['created_at']) ?></div>
            <div><a href="service.php?id=<?= $service['service_id'] ?>">
              <button>View Details</button>
            </a></div>
          </li>
        <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>

  </div>

  <script>

    document.getElementById('changeProfileImageLink').addEventListener('click', function(e) {
      e.preventDefault();
      document.getElementById('imageUpload').click();
    });

    function openModal(modalId) {
        document.getElementById(modalId).style.display = 'block';
    }

    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }

    window.onclick = function(event) {
        const modals = ['firstNameModal', 'lastNameModal', 'emailModal', 'passwordModal'];
        modals.forEach(function(modalId) {
            const modal = document.getElementById(modalId);
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        });
    }

    document.getElementById('confirm_password').addEventListener('input', function() {
        const newPassword = document.getElementById('new_password').value;
        const confirmPassword = this.value;
        
        if (newPassword !== confirmPassword) {
            this.setCustomValidity('Passwords do not match');
        } else {
            this.setCustomValidity('');
        }
    });
  </script>

</body>
</html>