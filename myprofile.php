<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

$user_id = $_SESSION['user_id'];
$current_username = $_SESSION['username'];

try {
    $db = new PDO('sqlite:database.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Handle image upload
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_image'])) {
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
            <a href="#" class="editable-link">Edit my first name</a>
            <a href="#" class="editable-link">Edit my last name</a>
            <a href="#" class="editable-link">Change my email</a>
            <a href="#" class="editable-link">Change my password</a>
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
    // When clicking "Change my profile image", open file picker
    document.getElementById('changeProfileImageLink').addEventListener('click', function(e) {
      e.preventDefault();
      document.getElementById('imageUpload').click();
    });
  </script>

</body>
</html>
