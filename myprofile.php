<?php
session_start();


if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

$user_id = $_SESSION['user_id'];
$current_username = $_SESSION['username'];

try {
    // Use PDO to match your login.php database connection
    $db = new PDO('sqlite:database.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Get user information
    $userStmt = $db->prepare("SELECT username, full_name, email FROM users WHERE user_id = ?");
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
    
    $hasClient = in_array('client', $roles);
    $hasFreelancer = in_array('freelancer', $roles);
    
    if ($hasFreelancer) {
        $roleStr = 'Freelancer';
    } elseif ($hasClient) {
        $roleStr = 'Client';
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
</head>
<body>
  <div class="my-profile">
    <header class="header">
      <a href="homepage.html"><div class="text-wrapper-2">TalentHub</div></a>
      <a href="searching.html"><div class="text-wrapper-3">Find Talent</div></a>
      <a href="freelancer.php"><div class="text-wrapper-4">Become a Seller</div></a>
      <div class="text-wrapper-5">My profile</div>
      <a href="logout.php"><div class="cart-button"><div class="text-wrapper-6">Log out</div></div></a>
    </header>

    <div class="page-heading">
      <div class="text-wrapper">My profile</div>
    </div>

    <div class="profile-container">
      <div class="profile">
        <div class="text-wrapper-7"><?= htmlspecialchars($user['full_name'] ?? 'No name set') ?></div>
        <div class="text-wrapper-8" id="account-type"><?= htmlspecialchars(ucfirst($roleStr)) ?> Profile</div>
        <div class="text-wrapper-9"><?= htmlspecialchars($user['email']) ?></div>
        <div class="imagem"></div>
      </div>

      <div class="profile-2">
        <div class="text-wrapper-10">Changed your mind?</div>
        
        <div class="edit-links">
            <a href="#" class="editable-link">Edit my first name</a>
            <a href="#" class="editable-link">Edit my last name</a>
            <a href="#" class="editable-link">Change my email</a>
            <a href="#" class="editable-link">Change my password</a>
            <a href="#" class="editable-link">Change my profile image</a>
        </div>
        
        <div class="button-container">
          <a href="Convos.html" class="create-service-btn">
            My Messages
            <?php if ($messageCount['conversation_count'] > 0): ?>
              <span class="message-count"><?= $messageCount['conversation_count'] ?></span>
            <?php endif; ?>
          </a>
          <a href="CreateS.html" class="create-service-btn">Create a Service</a>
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
</body>
</html>