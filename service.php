<?php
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
</body>
</html>