// Description: Category Services Display Page

<?php
$db = new SQLite3('database.db');

// Input validation - it checks if category name parameter exists
if (!isset($_GET['name'])) {
    die("Category not specified.");
}

$categoryName = $_GET['name'];

// First query: Get category ID by name (prevents SQL injection with prepared statement)
$stmt = $db->prepare("SELECT category_id FROM categories WHERE name = ?");
$stmt->bindValue(1, $categoryName, SQLITE3_TEXT);
$result = $stmt->execute()->fetchArray();

if (!$result) {
    die("Category not found.");
}

$categoryId = $result['category_id'];

// Second query: Get all services in this category with freelancer info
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
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= htmlspecialchars($categoryName) ?> Services – TalentHub</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="category.css"/>
</head>
<body>
    <div class="page-wrapper">
        <div class="form-container">
            <!-- Escape the category name to prevent potential XSS attacks -->
            <h1><?= htmlspecialchars($categoryName) ?> Services</h1>
            
            <section class="service-grid">
                <!-- Loop through services and escape all user-generated content just to be safe -->
                <?php while ($service = $services->fetchArray()): ?>
                    <div class="service-card">
                        <h3><?= htmlspecialchars($service['title']) ?></h3>
                        <p class="description"><?= htmlspecialchars($service['description']) ?></p>
                        <p class="meta">By <strong><?= htmlspecialchars($service['username']) ?></strong></p>
                        
                        <p class="price">€<?= number_format($service['price'], 2) ?> – <?= intval($service['delivery_time_days']) ?> days</p>
                        
                        <!-- Cast ID to int to avoid issues with malicious input in the URL -->
                        <a href="service.php?id=<?= intval($service['service_id']) ?>">
                            <button>View Details</button>
                        </a>
                    </div>
                <?php endwhile; ?>
            </section>
        </div>
    </div>
</body>
</html>