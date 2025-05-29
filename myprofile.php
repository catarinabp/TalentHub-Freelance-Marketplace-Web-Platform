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

        // Handle full name update
        if (isset($_POST['update_full_name']) && !empty($_POST['full_name'])) {
            $full_name = trim($_POST['full_name']);
            if (strlen($full_name) >= 2 && strlen($full_name) <= 100) {
                $stmt = $db->prepare("UPDATE users SET full_name = ? WHERE user_id = ?");
                $stmt->execute([$full_name, $user_id]);
                $message = "Full name updated successfully!";
            } else {
                $error = "Full name must be between 2 and 100 characters.";
            }
        }

        // Handle username update
        if (isset($_POST['update_username']) && !empty($_POST['username'])) {
            $new_username = trim($_POST['username']);
            if (strlen($new_username) >= 3 && strlen($new_username) <= 30) {
                // Check if username already exists
                $checkStmt = $db->prepare("SELECT user_id FROM users WHERE username = ? AND user_id != ?");
                $checkStmt->execute([$new_username, $user_id]);
                
                if ($checkStmt->rowCount() == 0) {
                    // Check if username contains only allowed characters (letters, numbers, underscores, hyphens)
                    if (preg_match('/^[a-zA-Z0-9_-]+$/', $new_username)) {
                        $stmt = $db->prepare("UPDATE users SET username = ? WHERE user_id = ?");
                        $stmt->execute([$new_username, $user_id]);
                        $_SESSION['username'] = $new_username; // Update session
                        $current_username = $new_username;
                        $message = "Username updated successfully!";
                    } else {
                        $error = "Username can only contain letters, numbers, underscores, and hyphens.";
                    }
                } else {
                    $error = "This username is already taken.";
                }
            } else {
                $error = "Username must be between 3 and 30 characters.";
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

        // Handle password update - ENHANCED DEBUG VERSION
        if (isset($_POST['update_password'])) {
            $current_password = $_POST['current_password'];
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];
            
            // Debug: Log the attempt
            error_log("Password update attempt for user_id: " . $user_id);
            
            if (!empty($current_password) && !empty($new_password) && !empty($confirm_password)) {
                
                // First, let's check the database structure to find the correct password column
                try {
                    $stmt = $db->prepare("PRAGMA table_info(users)");
                    $stmt->execute();
                    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    $passwordColumn = null;
                    foreach ($columns as $column) {
                        if ($column['name'] === 'password') {
                            $passwordColumn = 'password';
                            break;
                        } elseif ($column['name'] === 'password_') {
                            $passwordColumn = 'password_';
                            break;
                        }
                    }
                    
                    if (!$passwordColumn) {
                        $error = "Password column not found in database structure.";
                        error_log("Available columns: " . print_r(array_column($columns, 'name'), true));
                    } else {
                        error_log("Using password column: " . $passwordColumn);
                        
                        // Get current password hash
                        $stmt = $db->prepare("SELECT {$passwordColumn} FROM users WHERE user_id = ?");
                        $stmt->execute([$user_id]);
                        $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if (!$user_data) {
                            $error = "User not found in database.";
                            error_log("User not found for user_id: " . $user_id);
                        } else {
                            error_log("User found, checking password...");
                            
                            // Verify current password
                            if (password_verify($current_password, $user_data[$passwordColumn])) {
                                error_log("Current password verified successfully");
                                
                                // Check if new passwords match
                                if ($new_password === $confirm_password) {
                                    error_log("New passwords match");
                                    
                                    // Check password length
                                    if (strlen($new_password) >= 6) {
                                        error_log("Password length validation passed");
                                        
                                        // Hash new password
                                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                                        error_log("New password hashed successfully");
                                        
                                        // Update password with transaction
                                        $db->beginTransaction();
                                        try {
                                            $stmt = $db->prepare("UPDATE users SET {$passwordColumn} = ? WHERE user_id = ?");
                                            $result = $stmt->execute([$hashed_password, $user_id]);
                                            
                                            if ($result) {
                                                $affectedRows = $stmt->rowCount();
                                                error_log("Update executed, affected rows: " . $affectedRows);
                                                
                                                if ($affectedRows > 0) {
                                                    $db->commit();
                                                    $message = "Password updated successfully!";
                                                    error_log("Password update completed successfully");
                                                } else {
                                                    $db->rollback();
                                                    $error = "No rows were updated. User ID might not exist.";
                                                    error_log("No rows affected during update");
                                                }
                                            } else {
                                                $db->rollback();
                                                $error = "Failed to execute update query.";
                                                error_log("Update query execution failed");
                                            }
                                        } catch (Exception $e) {
                                            $db->rollback();
                                            $error = "Database update failed: " . $e->getMessage();
                                            error_log("Database transaction failed: " . $e->getMessage());
                                        }
                                    } else {
                                        $error = "New password must be at least 6 characters long.";
                                        error_log("Password too short: " . strlen($new_password) . " characters");
                                    }
                                } else {
                                    $error = "New passwords do not match.";
                                    error_log("Password confirmation mismatch");
                                }
                            } else {
                                $error = "Current password is incorrect.";
                                error_log("Current password verification failed");
                                error_log("Hash in database: " . substr($user_data[$passwordColumn], 0, 20) . "...");
                            }
                        }
                    }
                } catch (Exception $e) {
                    $error = "Database structure check failed: " . $e->getMessage();
                    error_log("PRAGMA table_info failed: " . $e->getMessage());
                }
            } else {
                $error = "All password fields are required.";
                error_log("Missing required fields - Current: " . (!empty($current_password) ? "OK" : "EMPTY") . 
                          ", New: " . (!empty($new_password) ? "OK" : "EMPTY") . 
                          ", Confirm: " . (!empty($confirm_password) ? "OK" : "EMPTY"));
            }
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

    if ($hasAdmin) {
        $roleStr = 'Admin';
    } elseif ($hasFreelancer) {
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

    $ownedServices = [];
if ($hasFreelancer) {
    $servicesStmt = $db->prepare("
        SELECT s.service_id, s.title, s.description, s.price, s.delivery_time_days, 
               s.service_image, c.name as category_name,
               COUNT(o.order_id) AS total_orders,
               AVG(r.rating) AS avg_rating
        FROM services s
        LEFT JOIN categories c ON s.category_id = c.category_id
        LEFT JOIN orders o ON s.service_id = o.service_id
        LEFT JOIN ratings r ON o.order_id = r.order_id
        WHERE s.freelancer_id = ?
        GROUP BY s.service_id
        ORDER BY s.service_id DESC
    ");
    $servicesStmt->execute([$user_id]);
    $ownedServices = $servicesStmt->fetchAll(PDO::FETCH_ASSOC);
}


} catch (PDOException $e) {
    error_log('Database error: ' . $e->getMessage());
    echo "Database error occurred. Please try again later.";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TalentHub - Header Consistency</title>
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,200..800;1,6..72,200..800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/myprofile.css">
</head>
<body>
    <!-- Consistent Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <a href="homepage.html" class="logo">TalentHub</a>
                <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">☰</button>
                <nav class="nav-links" id="navLinks">
                    <a href="searching.html" class="nav-link">Find Talent</a>
                    <a href="freelancer.php">Become a Seller</a>
                    <a href="myprofile.php" class="nav-link">My profile</a>
                    <a href="login.html" class="nav-link login-btn">Log in</a>
                </nav>
            </div>
        </div>
    </header>

    
    <div class="my-profile">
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
    <div class="text-wrapper-9"><?= htmlspecialchars($user['email']) ?></div>
    <div class="text-wrapper-3">@<?= htmlspecialchars($user['username']) ?></div>
    <div class="text-wrapper-8" id="account-type"><?= htmlspecialchars(ucfirst($roleStr)) ?> Profile</div>

    <div class="imagem" title="Profile Image">
      <?php if (!empty($user['profile_image']) && file_exists($user['profile_image'])): ?>
        <img src="<?= htmlspecialchars($user['profile_image']) ?>" alt="Profile Image" />
      <?php else: ?>
        <span style="color: #aaa; display: flex; align-items: center; justify-content: center; height: 100%;"></span>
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
            <a href="#" class="editable-link" onclick="openModal('fullNameModal')">Change my name</a>
            <a href="#" class="editable-link" onclick="openModal('usernameModal')">Change my username</a>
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

    <!-- Full Name Modal -->
    <div id="fullNameModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('fullNameModal')">&times;</span>
            <h2>Change Name</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="full_name">Full Name:</label>
                    <input type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                </div>
                <button type="submit" name="update_full_name" class="btn-submit">Update Name</button>
            </form>
        </div>
    </div>

    <!-- Username Modal -->
    <div id="usernameModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('usernameModal')">&times;</span>
            <h2>Change Username</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="username">Username:</label>
                    <input type="text" id="username" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
                    <small style="color: #666; font-size: 12px;">Username can only contain letters, numbers, underscores, and hyphens (3-30 characters)</small>
                </div>
                <button type="submit" name="update_username" class="btn-submit">Update Username</button>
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

    <!-- Services Sections - REPLACE THE EXISTING PURCHASED SERVICES SECTION -->
    <div class="services-container">
        <!-- Freelancer's Own Services (only shown for freelancers) -->
        <?php if ($hasFreelancer): ?>
        <div class="owned-services-section">
            <h2>My Services</h2>
            <?php if (count($ownedServices) === 0): ?>
                <p>You haven't created any services yet.</p>
            <?php else: ?>
                <ul class="services-list">
                <?php foreach ($ownedServices as $service): ?>
                    <li class="service-item">
                        <div class="service-header">
                            <strong><?= htmlspecialchars($service['title']) ?></strong>
                            <?php if ($service['category_name']): ?>
                                <span class="service-category"><?= htmlspecialchars($service['category_name']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="service-description"><?= htmlspecialchars(substr($service['description'], 0, 100)) ?>...</div>
                        <div class="service-details">
                            <div>Price: $<?= number_format($service['price'], 2) ?></div>
                            <div>Delivery Time: <?= (int)$service['delivery_time_days'] ?> days</div>
                            <div>Total Orders: <?= (int)$service['total_orders'] ?></div>
                            <?php if ($service['avg_rating']): ?>
                                <div>Rating: <?= number_format($service['avg_rating'], 1) ?>/5</div>
                            <?php else: ?>
                                <div>Rating: No ratings yet</div>
                            <?php endif; ?>
                        </div>
                        <div class="service-actions">
                            <a href="service.php?id=<?= $service['service_id'] ?>">
                                <button class="btn-view">View Service</button>
                            </a>
                        </div>
                    </li>
                <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Purchased Services (shown for all users) -->
        <div class="purchased-services-section">
            <h2><?= $hasFreelancer ? 'Services I\'ve Purchased' : 'Purchased Services' ?></h2>
            <?php if (count($purchasedServices) === 0): ?>
                <p>You have not purchased any services yet.</p>
            <?php else: ?>
                <ul class="services-list">
                <?php foreach ($purchasedServices as $service): ?>
                    <li class="service-item">
                        <div class="service-header">
                            <strong><?= htmlspecialchars($service['title']) ?></strong>
                            <span class="order-status status-<?= strtolower(str_replace(' ', '_', $service['status'])) ?>">
                                <?= htmlspecialchars($service['status']) ?>
                            </span>
                        </div>
                        <div class="service-details">
                            <div>By: <?= htmlspecialchars($service['freelancer_name']) ?></div>
                            <div>Price: $<?= number_format($service['price'], 2) ?></div>
                            <div>Delivery Time: <?= (int)$service['delivery_time_days'] ?> days</div>
                            <div>Ordered on: <?= htmlspecialchars($service['created_at']) ?></div>
                        </div>
                        <div class="service-actions">
                            <a href="service.php?id=<?= $service['service_id'] ?>">
                                <button class="btn-view">View Details</button>
                            </a>
                        </div>
                    </li>
                <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

  </div>

  <script>

    //Mobile menu toggle function

    function toggleMobileMenu(){
        const navLinks = document.getElementById('navLinks'); // Fixed: getElementById instead of getElementbyId
        navLinks.classList.toggle('active');
    }
    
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
        const modals = ['fullNameModal', 'usernameModal', 'emailModal', 'passwordModal'];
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

    // Username validation
    document.getElementById('username').addEventListener('input', function() {
        const username = this.value;
        const regex = /^[a-zA-Z0-9_-]+$/;
        
        if (!regex.test(username) && username.length > 0) {
            this.setCustomValidity('Username can only contain letters, numbers, underscores, and hyphens');
        } else if (username.length < 3) {
            this.setCustomValidity('Username must be at least 3 characters long');
        } else if (username.length > 30) {
            this.setCustomValidity('Username cannot exceed 30 characters');
        } else {
            this.setCustomValidity('');
        }
    });

        /**
     * Handles marking an order as completed via AJAX
     * @param {number} orderId - The ID of the order to mark as completed
     */
    function markAsCompleted(orderId) {
        if (!confirm('Are you sure you want to mark this order as completed?')) {
            return; // User canceled the action
        }

        // Show loading state
        const button = document.querySelector(`button[data-order-id="${orderId}"]`);
        if (button) {
            button.disabled = true;
            button.textContent = 'Processing...';
        }

        fetch('complete_order.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ order_id: orderId })
        })
        .then(response => {
            if (!response.ok) {
                return response.json().then(err => { 
                    throw new Error(err.error || 'Failed to complete order');
                });
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                // Success: Show feedback and refresh the orders list
                showMessage('success', 'Order marked as completed!');
                
                // Option 1: Simple page reload (recommended for consistency)
                setTimeout(() => location.reload(), 1500);
                
                /* Option 2: Dynamic update without reload (more advanced)
                const orderElement = document.querySelector(`li[data-order-id="${orderId}"]`);
                if (orderElement) {
                    orderElement.remove();
                    showMessage('success', 'Order completed!');
                }*/
            }
        })
        .catch(error => {
            showMessage('error', error.message);
            console.error('Error:', error);
        })
        .finally(() => {
            if (button) {
                button.disabled = false;
                button.textContent = 'Mark as Completed';
            }
        });
    }

    /**
     * Shows a temporary status message to the user
     * @param {string} type - 'success' or 'error'
     * @param {string} text - Message to display
     */
    function showMessage(type, text) {
        // Remove existing messages
        const existing = document.querySelectorAll('.status-message');
        existing.forEach(msg => msg.remove());

        // Create message element
        const message = document.createElement('div');
        message.className = `status-message ${type}`;
        message.textContent = text;
        message.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px;
            background: ${type === 'success' ? '#4CAF50' : '#f44336'};
            color: white;
            border-radius: 4px;
            z-index: 1000;
            animation: fadeIn 0.3s;
        `;
        
        document.body.appendChild(message);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            message.style.animation = 'fadeOut 0.3s';
            setTimeout(() => message.remove(), 300);
        }, 5000);
    }

    // Add CSS animations (place in <style> tags or your CSS file)
    <style>
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes fadeOut {
        from { opacity: 1; transform: translateY(0); }
        to { opacity: 0; transform: translateY(20px); }
    }
</style>
  </script>

</body>
</html>