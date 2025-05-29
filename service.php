<?php
session_start();

// Connect to the SQLite database using PDO
try {
    $db = new PDO('sqlite:database.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Ensure service ID is provided in the URL
if (!isset($_GET['id'])) {
    die("Service ID not specified.");
}
$serviceId = $_GET['id'];

// Retrieve service details (with freelancer username and category name)
$stmt = $db->prepare("
  SELECT s.*, u.username, c.name AS category_name
  FROM services s
  JOIN users u ON s.freelancer_id = u.user_id
  JOIN categories c ON s.category_id = c.category_id
  WHERE s.service_id = ?
");
$stmt->execute([$serviceId]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

// Show error if no service was found
if (!$service) {
    die("Service not found.");
}

// Determine if a user is logged in and if they are the service owner
$current_user_logged_in = isset($_SESSION['user_id']);
$is_own_service = $current_user_logged_in && $_SESSION['user_id'] == $service['freelancer_id'];

// Get average rating and total reviews for the service
$ratingStmt = $db->prepare("
  SELECT AVG(rating) AS avg_rating, COUNT(*) AS total_reviews
  FROM ratings
  JOIN orders ON ratings.order_id = orders.order_id
  WHERE orders.service_id = ?
");
$ratingStmt->execute([$serviceId]);
$ratingData = $ratingStmt->fetch(PDO::FETCH_ASSOC);

// Retrieve all user reviews for this service
$reviewStmt = $db->prepare("
  SELECT ratings.rating, ratings.review, users.username
  FROM ratings
  JOIN orders ON ratings.order_id = orders.order_id
  JOIN users ON orders.client_id = users.user_id
  WHERE orders.service_id = ?
  ORDER BY ratings.rating_id DESC
");
$reviewStmt->execute([$serviceId]);
$reviews = $reviewStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title><?= htmlspecialchars($service['title']) ?> – TalentHub</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="css/service.css"/>
</head>
<body>
  <div class="page-wrapper">
    <div class="service-container">
      <h1><?= htmlspecialchars($service['title']) ?></h1>

      <?php if (!empty($service['service_image']) && file_exists($service['service_image'])): ?>
        <img src="<?= htmlspecialchars($service['service_image']) ?>" alt="Service Image" style="max-width:100%; border-radius:8px; margin-bottom:20px;">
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

      <div class="service-section">
        <strong>Rating</strong>
        <?php if ($ratingData['total_reviews'] > 0): ?>
          <p>⭐ <?= number_format($ratingData['avg_rating'], 1) ?> / 5 (<?= $ratingData['total_reviews'] ?> reviews)</p>
        <?php else: ?>
          <p>This service has not been rated yet.</p>
        <?php endif; ?>
      </div>

      <?php if (!empty($reviews)): ?>
        <div class="service-section">
          <h3>User Reviews</h3>
          <?php foreach ($reviews as $review): ?>
            <div style="border:1px solid #ccc; padding:10px; margin-bottom:10px; border-radius:6px;">
              <strong><?= htmlspecialchars($review['username']) ?>:</strong>
              <p>Rating: ⭐ <?= $review['rating'] ?>/5</p>
              <p><?= nl2br(htmlspecialchars($review['review'])) ?></p>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="contact-box">
        <h3>Contact <?= htmlspecialchars($service['username']) ?></h3>
        <?php if (!$current_user_logged_in): ?>
          <p>Please <a href="login.php">log in</a> to contact this freelancer.</p>
        <?php elseif ($is_own_service): ?>
          <p>This is your own service listing.</p>
          <form method="POST" action="delete_service.php" onsubmit="return confirm('Are you sure you want to delete this service?');">
            <input type="hidden" name="service_id" value="<?= $service['service_id'] ?>">
            <button type="submit" style="background:red;color:white;padding:10px;border:none;border-radius:5px;">🗑️ Delete Service</button>
          </form>
        <?php else: ?>
          <a href="Message.html?user_id=<?= $service['freelancer_id'] ?>&service_id=<?= $service['service_id'] ?>">💬 Start Conversation</a>
        <?php endif; ?>
      </div>

       <?php
      if ($current_user_logged_in && !$is_own_service) {
          // Check if user has a completed order they haven't reviewed yet
          $checkOrder = $db->prepare("
              SELECT o.order_id 
              FROM orders o 
              LEFT JOIN ratings r ON o.order_id = r.order_id
              WHERE o.client_id = ? 
                AND o.service_id = ? 
                AND o.status = 'completed'
                AND r.order_id IS NULL
              LIMIT 1
          ");
          $checkOrder->execute([$_SESSION['user_id'], $serviceId]);
          $eligibleOrder = $checkOrder->fetch(PDO::FETCH_ASSOC);

          // Show review form if eligible
          if ($eligibleOrder): ?>
              <div class="service-section">
                  <h3>Leave a Review</h3>
                  <form action="submit_review.php" method="POST">
                      <input type="hidden" name="order_id" value="<?= $eligibleOrder['order_id'] ?>">
                      <input type="hidden" name="service_id" value="<?= $serviceId ?>">
                      <label for="rating">Rating (1–5):</label>
                      <select name="rating" id="rating" required>
                          <?php for ($i = 1; $i <= 5; $i++): ?>
                              <option value="<?= $i ?>"><?= $i ?></option>
                          <?php endfor; ?>
                      </select><br><br>
                      <label for="review">Review:</label><br>
                      <textarea name="review" id="review" rows="4" cols="50" required></textarea><br><br>
                      <button type="submit">Submit Review</button>
                  </form>
              </div>
          <?php else:
              // Determine why review can't be submitted
              $checkAnyOrder = $db->prepare("SELECT * FROM orders WHERE client_id = ? AND service_id = ? ORDER BY order_id DESC LIMIT 1");
              $checkAnyOrder->execute([$_SESSION['user_id'], $serviceId]);
              $lastOrder = $checkAnyOrder->fetch(PDO::FETCH_ASSOC);

              // Show appropriate message
              if ($lastOrder) {
                  if ($lastOrder['status'] !== 'completed') {
                      echo '<div class="service-section"><p>Your order is still in progress. You can review the service after it\'s completed.</p></div>';
                  } else {
                      echo '<div class="service-section"><p>You have already submitted a review for this order.</p></div>';
                  }
              } else {
                  echo '<div class="service-section"><p>You can review this service after completing an order.</p></div>';
              }
          endif;
      }
      ?>
    </div>
  </div>
</body>
</html>
