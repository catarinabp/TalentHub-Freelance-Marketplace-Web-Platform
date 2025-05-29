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
        
        // Handle image upload - FIXED: use profile_image instead of profile_photo
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $fileTmpPath = $_FILES['profile_photo']['tmp_name'];
            $fileName = basename($_FILES['profile_photo']['name']);
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];

            if (in_array($fileExtension, $allowedExtensions)) {
                $newFileName = $uploadDir . 'user_' . $user_id . '.' . $fileExtension;
                if (move_uploaded_file($fileTmpPath, $newFileName)) {
                    // FIXED: Use profile_image column name
                    $stmt = $db->prepare("UPDATE users SET profile_image = ? WHERE user_id = ?");
                    $stmt->execute([$newFileName, $user_id]);
                    $message = "Profile image updated successfully!";
                }
            } else {
                $error = "Invalid file type. Please upload JPG, JPEG, PNG, or GIF files only.";
            }
        }

        // Handle other updates with a unified approach
        $updates = [
            'update_full_name' => ['field' => 'full_name', 'value' => $_POST['full_name'] ?? '', 'min' => 2, 'max' => 100],
            'update_username' => ['field' => 'username', 'value' => $_POST['username'] ?? '', 'min' => 3, 'max' => 30, 'pattern' => '/^[a-zA-Z0-9_-]+$/', 'unique' => true],
            'update_email' => ['field' => 'email', 'value' => $_POST['email'] ?? '', 'validate' => 'email', 'unique' => true]
        ];

        foreach ($updates as $update_key => $config) {
            if (isset($_POST[$update_key]) && !empty($config['value'])) {
                $value = trim($config['value']);
                
                // Validation
                if (isset($config['min']) && strlen($value) < $config['min']) {
                    $error = ucfirst($config['field']) . " must be at least {$config['min']} characters.";
                    break;
                }
                if (isset($config['max']) && strlen($value) > $config['max']) {
                    $error = ucfirst($config['field']) . " cannot exceed {$config['max']} characters.";
                    break;
                }
                if (isset($config['pattern']) && !preg_match($config['pattern'], $value)) {
                    $error = ucfirst($config['field']) . " contains invalid characters.";
                    break;
                }
                if (isset($config['validate']) && $config['validate'] === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $error = "Please enter a valid email address.";
                    break;
                }
                
                // Check uniqueness
                if (isset($config['unique']) && $config['unique']) {
                    $checkStmt = $db->prepare("SELECT user_id FROM users WHERE {$config['field']} = ? AND user_id != ?");
                    $checkStmt->execute([$value, $user_id]);
                    if ($checkStmt->rowCount() > 0) {
                        $error = "This " . $config['field'] . " is already taken.";
                        break;
                    }
                }
                
                // Update the field
                $stmt = $db->prepare("UPDATE users SET {$config['field']} = ? WHERE user_id = ?");
                $stmt->execute([$value, $user_id]);
                
                if ($config['field'] === 'username') {
                    $_SESSION['username'] = $value;
                    $current_username = $value;
                }
                
                $message = ucfirst($config['field']) . " updated successfully!";
                break;
            }
        }

        // Handle password update (simplified) - FIXED: use password_ column name
        if (isset($_POST['update_password'])) {
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            
            if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                $error = "All password fields are required.";
            } elseif ($new_password !== $confirm_password) {
                $error = "New passwords do not match.";
            } elseif (strlen($new_password) < 6) {
                $error = "New password must be at least 6 characters long.";
            } else {
                // Get current password - FIXED: use password_ column name
                $stmt = $db->prepare("SELECT password_ FROM users WHERE user_id = ?");
                $stmt->execute([$user_id]);
                $user_password = $stmt->fetchColumn();
                
                if (password_verify($current_password, $user_password)) {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    // FIXED: use password_ column name
                    $stmt = $db->prepare("UPDATE users SET password_ = ? WHERE user_id = ?");
                    $stmt->execute([$hashed_password, $user_id]);
                    $message = "Password updated successfully!";
                } else {
                    $error = "Current password is incorrect.";
                }
            }
        }
    }

    // Get user info - FIXED: use profile_image instead of profile_photo
    $userStmt = $db->prepare("SELECT username, full_name, email, profile_image FROM users WHERE user_id = ?");
    $userStmt->execute([$user_id]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo "User not found.";
        exit;
    }

    // Get user roles (simplified)
    $roleStmt = $db->prepare("SELECT role FROM user_roles WHERE user_id = ?");
    $roleStmt->execute([$user_id]);
    $roles = $roleStmt->fetchAll(PDO::FETCH_COLUMN);

    $hasClient = in_array('client', $roles);
    $hasFreelancer = in_array('freelancer', $roles);
    $hasAdmin = in_array('admin', $roles);

    // Determine primary role
    if ($hasAdmin) {
        $roleStr = 'Admin';
    } elseif ($hasFreelancer) {
        $roleStr = 'Freelancer';
    } elseif ($hasClient) {
        $roleStr = 'Client';
    } else {
        $roleStr = 'User';
    }

    // Get services created by user (for freelancers AND admins)
    $ownedServices = [];
    if ($hasFreelancer || $hasAdmin) {
        $servicesStmt = $db->prepare("
            SELECT s.service_id, s.title, s.description, s.price, s.delivery_time_days, 
                   s.service_image, c.name as category_name,
                   COUNT(DISTINCT o.order_id) AS total_orders,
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

    // Get purchased services
    $purchasedServices = [];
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
    $error = "Database error occurred. Please try again later.";
}

// Get orders received by freelancer (their services that were purchased)
$receivedOrders = [];
if ($hasFreelancer) {
    $receivedStmt = $db->prepare("
        SELECT o.order_id, o.status, o.created_at,
               s.service_id, s.title, s.price, s.delivery_time_days,
               u.full_name AS client_name
        FROM orders o
        JOIN services s ON o.service_id = s.service_id
        JOIN users u ON o.client_id = u.user_id
        WHERE s.freelancer_id = ?
        ORDER BY o.created_at DESC
    ");
    $receivedStmt->execute([$user_id]);
    $receivedOrders = $receivedStmt->fetchAll(PDO::FETCH_ASSOC);
}

if (isset($_SESSION['message'])) {
    echo '<div class="message success">'.htmlspecialchars($_SESSION['message']).'</div>';
    unset($_SESSION['message']);
}
if (isset($_SESSION['error'])) {
    echo '<div class="message error">'.htmlspecialchars($_SESSION['error']).'</div>';
    unset($_SESSION['error']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TalentHub - My Profile</title>
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,200..800;1,6..72,200..800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/myprofile.css">
    <link rel="stylesheet" href="css/header.css" />
</head>
<body>
    <!-- Header Section -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <a href="homepage.html" class="logo">TalentHub</a>
                <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">☰</button>
                <nav class="nav-links" id="navLinks">
                    <a href="searching.html" class="nav-link">Find Talent</a>
                    <a href="freelancer.php">Become a Seller</a>
                    <a href="myprofile.php" class="nav-link">My profile</a>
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
                <div class="text-wrapper-8"><?= htmlspecialchars($roleStr) ?> Profile</div>

               <div class="imagem" title="Profile Image">
      <?php if (!empty($user['profile_image']) && file_exists($user['profile_image'])): ?>
        <img src="<?= htmlspecialchars($user['profile_image']) ?>" alt="Profile Image" />
      <?php else: ?>
        <span style="color: #aaa; display: flex; align-items: center; justify-content: center; height: 100%;"></span>
      <?php endif; ?>
    </div>
    
    <!-- Hidden form for profile image upload -->
    <form id="profileImageForm" method="POST" enctype="multipart/form-data">
      <input type="file" name="profile_photo" id="imageUpload" accept="image/*" onchange="document.getElementById('profileImageForm').submit()" />
    </form>
  </div>
            <div class="profile-2">
                <div class="text-wrapper-10">Changed your mind?</div>

                <div class="edit-links">
                    <a href="#" onclick="showModal('fullNameModal')">Change my name</a>
                    <a href="#" onclick="showModal('usernameModal')">Change my username</a>
                    <a href="#" onclick="showModal('emailModal')">Change my email</a>
                    <a href="#" onclick="showModal('passwordModal')">Change my password</a>
                    <a href="#" onclick="document.getElementById('imageUpload').click()">Change my profile image</a>
                </div>

                <div class="button-container">
                    <a href="Convos.html" class="create-service-btn">My Messages</a>
                    <?php if ($hasFreelancer): ?>
                        <a href="CreateS.html" class="create-service-btn">Create a Service</a>
                    <?php endif; ?>
                    <?php if ($hasAdmin): ?>
                        <a href="admin.html" class="create-service-btn">Admin Panel</a>
                    <?php endif; ?>
                    <a href="logout.php" class="div-wrapper">
                        <div class="text-wrapper-18">Log out</div>
                    </a>
                </div>

                <div class="overlap-group">
                    <div class="text-wrapper-11">Something's not right?</div>
                    <div class="text-wrapper-12">Please, contact us support@talenthub.fake</div>
                </div>
            </div>
        </div>

        <!-- Services Sections -->
        <div class="services-container">
            <!-- My Services (for freelancers and admins) -->
            <?php if (($hasFreelancer || $hasAdmin) && !empty($ownedServices)): ?>
            <div class="services-section">
                <h2>My Services</h2>
                <div class="services-grid">
                <?php foreach ($ownedServices as $service): ?>
                    <div class="service-card">
                        <div class="service-header">
                            <h3 class="service-title"><?= htmlspecialchars($service['title']) ?></h3>
                            <?php if ($service['category_name']): ?>
                                <span class="service-category"><?= htmlspecialchars($service['category_name']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="service-content">
                            <p class="service-description"><?= htmlspecialchars(substr($service['description'], 0, 100)) ?>...</p>
                            <div class="service-details">
                                <div class="detail-item">
                                    <span class="detail-label">Price</span>
                                    <span class="detail-value">$<?= number_format($service['price'], 2) ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Delivery</span>
                                    <span class="detail-value"><?= (int)$service['delivery_time_days'] ?> days</span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Orders</span>
                                    <span class="detail-value"><?= (int)$service['total_orders'] ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Rating</span>
                                    <span class="detail-value"><?= $service['avg_rating'] ? number_format($service['avg_rating'], 1) . '/5' : 'No ratings' ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="service-actions">
                            <a href="service.php?id=<?= $service['service_id'] ?>" class="btn-view">View Service</a>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Purchased Services -->
            <?php if (!empty($purchasedServices)): ?>
            <div class="services-section">
                <h2>Purchased Services</h2>
                <div class="services-grid">
                <?php foreach ($purchasedServices as $service): ?>
                    <div class="service-card">
                        <div class="service-header">
                            <h3 class="service-title"><?= htmlspecialchars($service['title']) ?></h3>
                            <span class="service-status status-<?= strtolower(str_replace(' ', '-', $service['status'])) ?>">
                                <?= htmlspecialchars($service['status']) ?>
                            </span>
                        </div>
                        <div class="service-content">
                            <div class="service-details">
                                <div class="detail-item">
                                    <span class="detail-label">By</span>
                                    <span class="detail-value"><?= htmlspecialchars($service['freelancer_name']) ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Price</span>
                                    <span class="detail-value">$<?= number_format($service['price'], 2) ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Delivery</span>
                                    <span class="detail-value"><?= (int)$service['delivery_time_days'] ?> days</span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Ordered</span>
                                    <span class="detail-value"><?= htmlspecialchars($service['created_at']) ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="service-actions">
                            <a href="service.php?id=<?= $service['service_id'] ?>" class="btn-view">View Details</a>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Updated Orders Received Section -->
    <?php if ($hasFreelancer && count($receivedOrders) > 0): ?>
    <div class="received-orders-section">
        <h2>Orders Received</h2>
        <ul class="orders-list">
        <?php foreach ($receivedOrders as $order): ?>
            <li class="order-item" data-order-id="<?= $order['order_id'] ?>">
                <div class="order-header">
                    <strong><?= htmlspecialchars($order['title']) ?></strong>
                    <span class="order-status status-<?= strtolower(str_replace(' ', '_', $order['status'])) ?>">
                        <?= htmlspecialchars($order['status']) ?>
                    </span>
                </div>
                <div class="order-details">
                    <div>Client: <?= htmlspecialchars($order['client_name'] ?? 'Unknown Client') ?></div>
                    <div>Price: $<?= number_format($order['price'], 2) ?></div>
                    <div>Ordered on: <?= htmlspecialchars($order['created_at']) ?></div>
                </div>
                
                <?php if ($order['status'] === 'pending'): ?>
                    <button class="complete-order-btn" 
                            onclick="markAsCompleted(<?= $order['order_id'] ?>)"
                            data-order-id="<?= $order['order_id'] ?>">
                        Mark as Completed
                    </button>
                 <?php endif; ?>
            </li>
        <?php endforeach; ?>
        </ul>
    </div>
<?php elseif ($hasFreelancer): ?>
    <div class="received-orders-section">
        <h2>Orders Received</h2>
        <p>No orders received yet.</p>
    </div>
<?php endif; ?>

    <!-- Modals -->
    <div id="fullNameModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('fullNameModal')">&times;</span>
            <h2>Change Name</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="full_name">Full Name:</label>
                    <input type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" required>
                </div>
                <button type="submit" name="update_full_name" class="btn-submit">Update Name</button>
            </form>
        </div>
    </div>

    <div id="usernameModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('usernameModal')">&times;</span>
            <h2>Change Username</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="username">Username:</label>
                    <input type="text" id="username" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
                </div>
                <button type="submit" name="update_username" class="btn-submit">Update Username</button>
            </form>
        </div>
    </div>

    <div id="emailModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('emailModal')">&times;</span>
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

    <div id="passwordModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('passwordModal')">&times;</span>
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

    <script>
        // Modal functions
        function showModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
        }

        function hideModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
        
        // Close modal with escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const modals = document.querySelectorAll('.modal');
                modals.forEach(modal => {
                    modal.style.display = 'none';
                });
            }
        });
    </script>
</body>
<script src="scripts.js"></script>
</html>