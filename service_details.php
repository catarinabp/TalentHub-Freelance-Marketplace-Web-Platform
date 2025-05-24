<?php
$db = new SQLite3('database.db');

if (!isset($_GET['title'])) {
    die("Service title not specified.");
}

$serviceTitle = $_GET['title'];


$stmt = $db->prepare("
    SELECT s.*, u.username 
    FROM services s
    JOIN users u ON s.freelancer_id = u.user_id
    WHERE s.title = ?
");
$stmt->bindValue(1, $serviceTitle, SQLITE3_TEXT);
$result = $stmt->execute();

$firstService = $result->fetchArray();
if (!$firstService) {
    die("No services found with that title.");
}

$result->reset();
?>
<!DOCTYPE html>
<html>
<head>
    <title><?= htmlspecialchars($serviceTitle) ?> Services</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1><?= htmlspecialchars($serviceTitle) ?></h1>
    
    <section class="service-list">
        <?php while ($service = $result->fetchArray()): ?>
            <div class="service-card">
                <h2><?= htmlspecialchars($service['title']) ?></h2>
                <p class="description"><?= htmlspecialchars($service['description']) ?></p>
                
                <div class="service-meta">
                    <p>By: <?= htmlspecialchars($service['username']) ?></p>
                    <p>Price: $<?= number_format($service['price'], 2) ?></p>
                    <p>Delivery: <?= $service['delivery_time_days'] ?> days</p>
                </div>

                <div class="service-actions">
                    <a href="service.php?id=<?= $service['service_id'] ?>">
        <button>View Details</button>
      </a>  
                </div>
            </div>
        <?php endwhile; ?>
    </section>
</body>
</html>