<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    die("You must be logged in to submit a review.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = $_POST['order_id'];
    $rating = $_POST['rating'];
    $review = trim($_POST['review']);

    try {
        $db = new PDO('sqlite:database.db');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Fetch freelancer_id for the order
        $stmt = $db->prepare("SELECT freelancer_id FROM orders WHERE order_id = ? AND status = 'completed'");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            die("Invalid or incomplete order.");
        }

        // Insert rating
        $stmt = $db->prepare("
            INSERT INTO ratings (order_id, client_id, freelancer_id, rating, review)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$orderId, $_SESSION['user_id'], $order['freelancer_id'], $rating, $review]);

        header("Location: service.php?id=" . $_POST['service_id']);
        exit();
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
}
?>
