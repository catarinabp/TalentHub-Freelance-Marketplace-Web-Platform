<?php
$db = new SQLite3('database.db');
if (!isset($_GET['name'])) {
    die("Category not specified.");
}
$categoryName = $_GET['name'];
$stmt = $db->prepare("SELECT category_id FROM categories WHERE name = ?");
$stmt->bindValue(1, $categoryName, SQLITE3_TEXT);
$result = $stmt->execute()->fetchArray();
if (!$result) {
    die("Category not found.");
}
$categoryId = $result['category_id'];
$stmt = $db->prepare("
  SELECT s.*, u.username 
  FROM services s 
  JOIN users u ON s.freelancer_id = u.user_id 
  WHERE s.category_id = ?
");
$stmt->bindValue(1, $categoryId, SQLITE3_INTEGER);
$services = $stmt->execute();
?>
<!DOCTYPE html>
<html>
<head>
  <title><?= htmlspecialchars($categoryName) ?> Services</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<h1><?= htmlspecialchars($categoryName) ?> Services</h1>
<section class="service-list-category">
  <?php while ($service = $services->fetchArray()): ?>
    <div class="service-card-category">
      <h3><strong><?= htmlspecialchars($service['title']) ?></h3>
      <p><strong><?= htmlspecialchars($service['description']) ?></p>
      <p><strong>By: <?= htmlspecialchars($service['username']) ?></p>
      <p><strong>Price: $<?= $service['price'] ?></p>
      <p><strong>Delivery: <?= $service['delivery_time_days'] ?> Days</p>
      <a href="service.php?id=<?= $service['service_id'] ?>">
        <button>View Details</button>
      </a>  
    </div>
  <?php endwhile; ?>
</section>
</body>
</html>