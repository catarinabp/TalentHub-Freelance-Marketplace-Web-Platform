<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$db = new SQLite3('database.db');

$serviceTitle = isset($_GET['title']) ? $_GET['title'] : '';
$ratingFilter = isset($_GET['rating']) ? $_GET['rating'] : '';
$priceFilter = isset($_GET['price']) ? $_GET['price'] : '';

// Base da query SQL (AVG + COUNT para rating)
$sql = "
    SELECT DISTINCT s.*, u.username, 
           COALESCE(AVG(r.rating), 0) as avg_rating,
           COUNT(r.rating) as rating_count
    FROM services s
    JOIN users u ON s.freelancer_id = u.user_id
    LEFT JOIN ratings r ON s.freelancer_id = r.freelancer_id
    WHERE 1=1
";

$params = [];

if ($serviceTitle !== '') {
    $sql .= " AND s.title = :title";
    $params[':title'] = $serviceTitle;
}

if ($priceFilter !== '') {
    $sql .= " AND s.price <= :price";
    $params[':price'] = $priceFilter;
}

$sql .= " GROUP BY s.service_id, s.title, s.description, s.price, s.delivery_time_days, s.freelancer_id, u.username";

if ($ratingFilter !== '') {
    $sql .= " HAVING avg_rating >= :rating";
    $params[':rating'] = $ratingFilter;
}

$sql .= " ORDER BY avg_rating DESC, s.title ASC";

// Prepara e associa os parâmetros de forma a evitar SQL injection
$stmt = $db->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

// Executa a consulta e busca os resultados
$result = $stmt->execute();
$services = [];
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $services[] = $row;
}

// Define título e flag de resultados com base no retorno da query
if (empty($services)) {
    $pageTitle = "No Services Found";
    $hasResults = false;
} else {
    $pageTitle = htmlspecialchars($serviceTitle) . " Services";
    $hasResults = true;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= $pageTitle ?> – TalentHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/service_details.css"/>
</head>
<body>
    <div class="page-wrapper">
        <h1><?= $pageTitle ?></h1>
        
        <?php if ($ratingFilter !== '' || $priceFilter !== ''): ?>
        <div class="filter-info">
            <strong>Active Filters:</strong>
            <?php if ($ratingFilter !== ''): ?>
                <span>Rating: <?= $ratingFilter ?>+ Stars</span>
            <?php endif; ?>
            <?php if ($priceFilter !== ''): ?>
                <span><?= ($ratingFilter !== '' ? ' | ' : '') ?>Price: Under $<?= $priceFilter ?></span>
            <?php endif; ?>
        <?php endif; ?>
        
        <section class="service-list">
            <?php if (!$hasResults): ?>
                <div style="text-align: center; padding: 40px; color: #6c757d;">
                    <h3>No services found</h3>
                </div>
            <?php else: ?>
                <?php foreach ($services as $service): ?>
                    <div class="service-card">
                        <h2><?= htmlspecialchars($service['title']) ?></h2>
                        <p class="description"><?= htmlspecialchars($service['description']) ?></p>
                        <div class="service-meta">
                            <p><strong>By:</strong> <?= htmlspecialchars($service['username']) ?></p>
                            <p><strong>Price:</strong> $<?= number_format($service['price'], 2) ?></p>
                            <p><strong>Delivery:</strong> <?= $service['delivery_time_days'] ?> days</p>
                            <p><strong>Rating:</strong> 
                                <?php if ($service['rating_count'] > 0): ?>
                                    <span class="rating-display">
                                        <?= str_repeat('★', floor($service['avg_rating'])) ?>
                                        <?= str_repeat('☆', 5 - floor($service['avg_rating'])) ?>
                                        <?= number_format($service['avg_rating'], 1) ?>
                                    </span>
                                    <span style="color: #6c757d;">(<?= $service['rating_count'] ?> reviews)</span>
                                <?php else: ?>
                                    <span class="no-rating">No ratings yet</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="service-actions">
                            <a href="service.php?id=<?= $service['service_id'] ?>">
                                <button>View Details</button>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </div>
</body>
</html>