<?php
session_start();

$db = new SQLite3('database.db');
if (!isset($_GET['id'])) {
    die("Service ID not specified.");
}
$serviceId = $_GET['id'];
$stmt = $db->prepare("
  SELECT s.*, u.username, c.name as category_name
  FROM services s
  JOIN users u ON s.freelancer_id = u.user_id
  JOIN categories c ON s.category_id = c.category_id
  WHERE s.service_id = ?
");
$stmt->bindValue(1, $serviceId, SQLITE3_INTEGER);
$service = $stmt->execute()->fetchArray();
if (!$service) {
    die("Service not found.");
}
$current_user_logged_in = isset($_SESSION['user_id']);
$is_own_service = $current_user_logged_in && $_SESSION['user_id'] == $service['freelancer_id'];
?>
<!DOCTYPE html>
<html>
<head>
  <title><?= htmlspecialchars($service['title']) ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <h1><?= htmlspecialchars($service['title']) ?></h1>
  <p><strong>About the gig</p>
  <p><?= htmlspecialchars($service['about_freelancer']) ?></p>
  <p><strong>Why Work with Me?</strong> </p>
  <p><?= htmlspecialchars($service['why_work_with_me']) ?></p>
  <p><strong>My Services</strong> </p>
  <p><?= htmlspecialchars($service['services']) ?></p>
  <p><strong>Features</strong> </p>
  <p><?= htmlspecialchars($service['features']) ?></p>
  <p><strong>Price:</strong> $<?= $service['price'] ?></p>
  <p><strong>Delivery:</strong> <?= $service['delivery_time_days'] ?> Days</p>
  
  <div style="margin-top: 30px; padding: 20px; border: 1px solid #ddd; background: #f9f9f9;">
    <h3>Contact <?= htmlspecialchars($service['username']) ?></h3>
    <?php if (!$current_user_logged_in): ?>
      <p>Please <a href="login.php">log in</a> to contact this freelancer.</p>
    <?php elseif ($is_own_service): ?>
      <p>This is your own service listing.</p>
    <?php else: ?>
      <a href="message.html?user_id=<?= $service['freelancer_id'] ?>&service_id=<?= $service['service_id'] ?>" 
         style="display: inline-block; background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">
        💬 Start Conversation
      </a>
    <?php endif; ?>
  </div>
</body>
</html>