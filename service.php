<?php
session_start();

$db = new SQLite3('database.db');
if (!isset($_GET['id'])) {
    die("Service ID not specified.");
}
$serviceId = $_GET['id'];

// Query para obter os detalhes do serviço, freelancer e categoria
$stmt = $db->prepare("
  SELECT s.*, u.username, c.name as category_name
  FROM services s
  JOIN users u ON s.freelancer_id = u.user_id
  JOIN categories c ON s.category_id = c.category_id
  WHERE s.service_id = ?
");

$stmt->bindValue(1, $serviceId, SQLITE3_INTEGER);

// Executa a query
$service = $stmt->execute()->fetchArray();

if (!$service) {
    die("Service not found.");
}

$current_user_logged_in = isset($_SESSION['user_id']);
$is_own_service = $current_user_logged_in && $_SESSION['user_id'] == $service['freelancer_id'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($service['title']) ?> – TalentHub</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="css/service.css"/>
</head>
<body>
  <div class="page-wrapper">
    <div class="service-container">
      <h1><?= htmlspecialchars($service['title']) ?></h1>

      <?php if (!empty($service['service_image']) && file_exists($service['service_image'])): ?>
      <div class="service-section">
        <img src="<?= htmlspecialchars($service['service_image']) ?>" alt="Service Image" style="max-width: 100%; height: auto; border-radius: 8px; margin-bottom: 20px;">
      </div>
      <?php endif; ?>

      <div class="service-section">
        <strong>Service Description</strong>
        <p><?= nl2br(htmlspecialchars($service['description'])) ?></p>
      </div>

      <?php if (!empty($service['why_work_with_me'])): ?>
      <div class="service-section">
        <strong>Why Work with Me?</strong>
        <p><?= nl2br(htmlspecialchars($service['why_work_with_me'])) ?></p>
      </div>
      <?php endif; ?>

      <?php if (!empty($service['services'])): ?>
      <div class="service-section">
        <strong>My Services</strong>
        <p><?= nl2br(htmlspecialchars($service['services'])) ?></p>
      </div>
      <?php endif; ?>

      <?php if (!empty($service['features'])): ?>
      <div class="service-section">
        <strong>Features</strong>
        <p><?= nl2br(htmlspecialchars($service['features'])) ?></p>
      </div>
      <?php endif; ?>

      <div class="service-section">
        <strong>Category</strong>
        <p><?= htmlspecialchars($service['category_name']) ?></p>
      </div>

      <div class="service-section">
        <strong>Price</strong>
        <p>€<?= number_format($service['price'], 2) ?></p>
      </div>

      <div class="service-section">
        <strong>Delivery</strong>
        <p><?= $service['delivery_time_days'] ?> days</p>
      </div>

      <div class="contact-box">
        <h3>Contact <?= htmlspecialchars($service['username']) ?></h3>
        <?php if (!$current_user_logged_in): ?>
          <p>Please <a href="login.php" style="color:rgb(255, 255, 255); text-decoration: underline;">log in</a> to contact this freelancer.</p>
        <?php elseif ($is_own_service): ?>
          <p>This is your own service listing.</p>
          <form method="POST" action="delete_service.php" onsubmit="return confirm('Are you sure you want to delete this service? This action cannot be undone.');">
            <input type="hidden" name="service_id" value="<?= $service['service_id'] ?>">
            <button type="submit" style="background-color: red; color: white; padding: 10px; border: none; border-radius: 5px; cursor: pointer;">
              🗑️ Delete Service
            </button>
          </form>
        <?php else: ?>
          <a href="Message.html?user_id=<?= $service['freelancer_id'] ?>&service_id=<?= $service['service_id'] ?>">💬 Start Conversation</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</body>
</html>