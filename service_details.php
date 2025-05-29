<?php
declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

try {
    $pdo = new PDO('sqlite:database.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}

// Sanitize and validate input parameters
$serviceTitle = isset($_GET['title']) ? trim($_GET['title']) : '';
$ratingFilter = isset($_GET['rating']) ? $_GET['rating'] : '';
$priceFilter = isset($_GET['price']) ? $_GET['price'] : '';

// Validate rating is numeric and within valid range (0-5)
if ($ratingFilter !== '' && (!is_numeric($ratingFilter) || $ratingFilter < 0 || $ratingFilter > 5)) {
    $ratingFilter = '';
}

// Validate price is numeric and positive
if ($priceFilter !== '' && (!is_numeric($priceFilter) || $priceFilter < 0)) {
    $priceFilter = '';
}

// Build SQL query with proper parameter binding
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

if (!empty($serviceTitle)) {
    $sql .= " AND s.title = :title";
    $params['title'] = $serviceTitle;
}

if ($priceFilter !== '') {
    $sql .= " AND s.price <= :price";
    $params['price'] = $priceFilter;
}

$sql .= " GROUP BY s.service_id, s.title, s.description, s.price, s.delivery_time_days, s.freelancer_id, u.username";

if ($ratingFilter !== '') {
    $sql .= " HAVING avg_rating >= :rating";
    $params['rating'] = $ratingFilter;
}

$sql .= " ORDER BY avg_rating DESC, s.title ASC";

try {
    // Prepare and execute query
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $services = $stmt->fetchAll();
} catch (PDOException $e) {
    die('Query execution failed: ' . $e->getMessage());
}

// Determine page title and result status
$pageTitle = !empty($services) 
    ? htmlspecialchars($serviceTitle, ENT_QUOTES, 'UTF-8') . ' Services'
    : 'No Services Found';
$hasResults = !empty($services);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> – TalentHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/service_details.css">
</head>
<body>
    <div class="page-wrapper">
        <h1><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
        
        <?php if ($ratingFilter !== '' || $priceFilter !== ''): ?>
        <div class="filter-info">
            <strong>Active Filters:</strong>
            <?php if ($ratingFilter !== ''): ?>
                <span>Rating: <?= htmlspecialchars($ratingFilter, ENT_QUOTES, 'UTF-8') ?>+ Stars</span>
            <?php endif; ?>
            <?php if ($priceFilter !== ''): ?>
                <span><?= ($ratingFilter !== '' ? ' | ' : '') ?>Price: Under $<?= htmlspecialchars(number_format((float)$priceFilter, 2), ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <section class="service-list">
            <?php if (!$hasResults): ?>
                <div class="no-results">
                    <h3>No services found</h3>
                    <p>Try adjusting your search criteria or browse all services.</p>
                </div>
            <?php else: ?>
                <?php foreach ($services as $service): ?>
                    <article class="service-card">
                        <h2><?= htmlspecialchars($service['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="description"><?= htmlspecialchars($service['description'], ENT_QUOTES, 'UTF-8') ?></p>
                        <div class="service-meta">
                            <p><strong>By:</strong> <?= htmlspecialchars($service['username'], ENT_QUOTES, 'UTF-8') ?></p>
                            <p><strong>Price:</strong> $<?= htmlspecialchars(number_format((float)$service['price'], 2), ENT_QUOTES, 'UTF-8') ?></p>
                            <p><strong>Delivery:</strong> <?= htmlspecialchars((string)$service['delivery_time_days'], ENT_QUOTES, 'UTF-8') ?> days</p>
                            <p><strong>Rating:</strong> 
                                <?php 
                                $ratingCount = (int)$service['rating_count'];
                                $avgRating = (float)$service['avg_rating'];
                                ?>
                                <?php if ($ratingCount > 0): ?>
                                    <span class="rating-display" aria-label="Rating: <?= number_format($avgRating, 1) ?> out of 5 stars">
                                        <?= str_repeat('★', (int)floor($avgRating)) ?>
                                        <?= str_repeat('☆', 5 - (int)floor($avgRating)) ?>
                                        <span class="rating-number"><?= number_format($avgRating, 1) ?></span>
                                    </span>
                                    <span class="review-count">(<?= $ratingCount ?> review<?= $ratingCount !== 1 ? 's' : '' ?>)</span>
                                <?php else: ?>
                                    <span class="no-rating">No ratings yet</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="service-actions">
                            <a href="service.php?id=<?= htmlspecialchars((string)$service['service_id'], ENT_QUOTES, 'UTF-8') ?>" class="view-details-btn">
                                View Details
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </div>
</body>
</html>